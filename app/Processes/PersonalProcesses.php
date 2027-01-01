<?php

declare(strict_types=1);

namespace App\Processes;

use App\Auth\RoleSimulation;
use App\Commands\FieldRuleException;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Support\Translations;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Persönliche Läufe (B-142 P1b.1, ARCHITECTURE Nr. 51, PROCESSES.md §5.4): anlegen, speichern und kopieren. Ein
 * persönlicher Lauf braucht keine Freigabe: Jede gespeicherte Version, die die Regeln für persönliche Läufe erfüllt
 * (ProcessValidator mit personal), wird sofort die gültige; eine ungültige bleibt Entwurf, die bisherige gilt weiter.
 * Aus einem Lauf des Assistenten entsteht so ein persönlicher Lauf („für mich speichern“, B-051 P6a.1b, Nr. 65).
 */
final readonly class PersonalProcesses
{
    public function __construct(private ProcessValidator $validator) {}

    /**
     * @param  array<string, string>  $name
     * @param  array<string, string>|null  $description
     * @param  array<string, mixed>  $document
     *
     * @throws AuthorizationException ohne *Eigene Automatisierungen* in der App
     */
    public function create(User $owner, int $appId, array $name, ?array $description, array $document): ProcessDefinition
    {
        if (! ProcessPermissions::canOwn($owner, $appId)) {
            throw new AuthorizationException(__('processes.errors.own'));
        }

        return DB::transaction(function () use ($owner, $appId, $name, $description, $document): ProcessDefinition {
            $definition = ProcessDefinition::query()->create([
                'app_id' => $appId,
                'key' => self::freeKey(Translations::pick($name, 'lauf')),
                'kind' => ProcessFormat::RUN,
                'name' => $name,
                'description' => $description,
                'is_active' => false,
                'owner_id' => $owner->id,
                'is_shared' => false,
            ]);
            $this->save($definition, $document, $owner);

            return $definition->refresh();
        });
    }

    /**
     * JSON speichern (neue Version bei Änderung) und, wenn gültig, zur geltenden Version machen.
     *
     * @param  array<string, mixed>  $document
     * @return bool gilt die neueste Version (gültig)?
     */
    public function save(ProcessDefinition $definition, array $document, User $user): bool
    {
        $definition->revise($document, (int) $user->id);
        $latest = $definition->latestVersion();

        if ($latest === null) {
            return false;
        }

        $validation = $this->validator->validate($latest->document(), $definition->app_id, personal: true, actor: $user);

        if (! $validation->ok()) {
            return false;
        }

        if ($definition->current_version !== $latest->version) {
            $latest->update(['validation' => $validation->toArray()]);
            $definition->update(['current_version' => $latest->version]);
        }

        return true;
    }

    /** Kennung des Vorschau-Blocks, den „für mich speichern“ einfügt. */
    public const string PREVIEW_ID = 'vorschau';

    /**
     * „Für mich speichern“ (B-051 P6a.1b, Nr. 51, 65, 117): aus der Definition eines einmaligen Laufs wird ein persönlicher
     * Lauf der Person, der die Instanz gehört. Die Grenze `max_records` ist Pflicht (Vorgabe: die freigegebene bzw.
     * vorgeschlagene); mit $preview steht vor den Schritten eine Vorschau, damit ein späterer Start die Treffer erst zeigt.
     * Parameter „Datensatz“ aus einer Auswahlkarte bleiben Parameter ohne Vorgabe: Der Startdialog fragt danach. Feste Werte,
     * die die Person in $params wählt, werden Parameter mit Bezeichnung und Vorgabe (B-228, ParamSuggestions). Die Herkunft
     * steht in `source_instance_id` und im Änderungsprotokoll (`saved_from`, mit den Namen der übernommenen Parameter).
     *
     * @param  array<string, string>  $name
     * @param  array<string, string>|null  $description
     * @param  array<string, array{label?: string|null, default?: string|null}>  $params  gewählte Vorschläge je Name
     *
     * @throws AuthorizationException ohne *Eigene Automatisierungen* oder für einen fremden Lauf
     * @throws BusinessRuleException ersetzter Vorschlag, ungültige Grenze
     */
    public function fromInstance(ProcessInstance $instance, User $user, array $name, ?array $description, int $maxRecords, bool $preview, array $params = []): ProcessDefinition
    {
        if (! $instance->isAdHoc() || $instance->user_id !== $user->id || ! $user->is_active || app(RoleSimulation::class)->isActive()) {
            throw new AuthorizationException(__('processes.errors.save_foreign'));
        }

        if ($instance->status === ProcessInstance::REPLACED) {
            throw new BusinessRuleException(__('processes.errors.save_replaced'), 'processes.save_replaced');
        }

        if ($maxRecords < 1) {
            throw new FieldRuleException(__('processes.errors.limit_invalid'), 'processes.limit_invalid', 'max_records');
        }

        $document = $instance->document();

        if ($params !== []) {
            $document = app(ParamSuggestions::class)->apply($document, $params, self::reference($instance), app()->getLocale());
        }

        $document = self::fromProposal($document, $name, $description, $maxRecords, $preview);

        return DB::transaction(function () use ($instance, $user, $name, $description, $document, $params): ProcessDefinition {
            $definition = $this->create($user, $instance->app_id, $name, $description, $document);
            $definition->forceFill(['source_instance_id' => $instance->id])->saveQuietly();

            activity($definition->getActivitylogOptions()->logName)->performedOn($definition)->causedBy($user)->event('saved_from')->withProperties([
                'saved_from' => ['instance' => $instance->uuid, 'assistant_session_id' => $instance->assistant_session_id, 'status' => $instance->status,
                    'params' => array_keys($params)],
            ])->log('saved_from');

            return $definition->refresh();
        });
    }

    /** Bezugszeitpunkt für feste Datumswerte eines Laufs des Assistenten: sein Start (Nr. 48), daran misst er today(). */
    public static function reference(ProcessInstance $instance): CarbonImmutable
    {
        return CarbonImmutable::parse($instance->started_at ?? $instance->created_at ?? now());
    }

    /**
     * Definition eines Vorschlags als persönlicher Lauf: Name, Beschreibung, Grenze, Parameter „Datensatz“ als Pflicht, auf Wunsch die
     * Vorschau nach der Auswahl.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, string>  $name
     * @param  array<string, string>|null  $description
     * @return array<string, mixed>
     */
    public static function fromProposal(array $document, array $name, ?array $description, int $maxRecords, bool $preview): array
    {
        $document['name'] = $name;
        unset($document['description']);

        if ($description !== null && $description !== []) {
            $document['description'] = $description;
        }

        $document['limits'] = [...(array) ($document['limits'] ?? []), 'max_records' => $maxRecords];

        if (isset($document['params'])) {
            $document['params'] = array_map(static fn (array $param): array => ($param['type'] ?? null) === ProcessFormat::RECORD_PARAM ? [...$param, 'required' => true] : $param,
                array_values(array_filter((array) $document['params'], 'is_array')));
        }

        $steps = array_values((array) ($document['steps'] ?? []));
        $hasPreview = in_array(ProcessFormat::PREVIEW, array_column(array_filter($steps, 'is_array'), 'block'), true);
        $select = (array) ($steps[0] ?? []);

        if ($preview && ! $hasPreview && ($select['block'] ?? null) === ProcessFormat::SELECT && isset($select['as'])) {
            array_splice($steps, 1, 0, [['id' => self::PREVIEW_ID, 'block' => ProcessFormat::PREVIEW, 'of' => '@'.$select['as']]]);
            $document['steps'] = $steps;
        }

        return $document;
    }

    /**
     * Kopie für Analyse oder Verbesserung (Entscheid zu P1b.1): als Entwurf für alle (braucht Wirkung und Freigabe) oder
     * als persönlicher Lauf der kopierenden Person. Die Kopie nimmt die aktuelle (sonst neueste) Version mit, ohne
     * Zeitplan und Instanzen, und ist inaktiv; das Änderungsprotokoll nennt die Herkunft. Mit $version eine bestimmte
     * Version (die eines Antrags, Nr. 66).
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function copy(ProcessDefinition $source, User $user, bool $personal, ?int $version = null): ProcessDefinition
    {
        if (! $user->can('copy', $source) || ($personal ? ! ProcessPermissions::canOwn($user, $source->app_id) : ! ProcessPermissions::canManage($user, $source->app_id))) {
            throw new AuthorizationException(__('processes.errors.copy'));
        }

        $version = ($version === null ? null : $source->versions()->where('version', $version)->first())
            ?? $source->currentVersion() ?? $source->latestVersion()
            ?? throw new BusinessRuleException(__('processes.errors.version_missing'), 'processes.version_missing');
        $name = array_map(static fn (string $text): string => (string) __('processes.ui.copy.name', ['name' => $text]), array_filter((array) $source->getTranslations('name'), 'is_string'));

        return DB::transaction(function () use ($source, $user, $personal, $version, $name): ProcessDefinition {
            $copy = ProcessDefinition::query()->create([
                'app_id' => $source->app_id,
                'key' => self::freeKey($source->key),
                'kind' => $source->kind,
                'name' => $name,
                'description' => $source->description,
                'is_active' => false,
                'owner_id' => $personal ? $user->id : null,
                'is_shared' => false,
            ]);
            $document = $version->document();

            // Ein persönlicher Lauf deklariert keine Wirkung (Nr. 51): Die Kopie für alle bekommt sie aus den Schritten
            // abgeleitet wie im Formular (Nr. 49, 84), sonst stünde sie mit Prüffehlern da; die Freigabe bestätigt sie.
            if (! $personal && ($document['effect'] ?? []) === []) {
                $derived = $this->validator->validate([...$document, 'effect' => []], $source->app_id)->derivedEffect()->toArray();
                $document['effect'] = array_map(static fn (array $entry): array => array_filter($entry, static fn (mixed $v): bool => $v !== null), $derived);
            }

            $copy->revise($document, (int) $user->id);

            if ($personal) {
                $latest = $copy->latestVersion();

                if ($latest instanceof ProcessVersion && $this->validator->validate($latest->document(), $copy->app_id, personal: true, actor: $user)->ok()) {
                    $copy->update(['current_version' => $latest->version]);
                }
            }

            activity($copy->getActivitylogOptions()->logName)->performedOn($copy)->causedBy($user)->event('copied')->withProperties([
                'copied_from' => ['uuid' => $source->uuid, 'key' => $source->key, 'version' => $version->version, 'owner_id' => $source->owner_id],
            ])->log('copied');

            return $copy->refresh();
        });
    }

    /** Freier Schlüssel aus einem Namen: Kleinbuchstaben, Ziffern und _, eindeutig in der Installation. */
    public static function freeKey(string $base): string
    {
        $base = Str::of(Str::ascii($base))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(48, '')->toString();
        $base = preg_match('/^[a-z]/', $base) === 1 ? $base : 'lauf_'.$base;
        $base = rtrim($base, '_');

        for ($key = $base, $i = 2; ProcessDefinition::query()->where('key', $key)->exists(); $i++) {
            $key = $base.'_'.$i;
        }

        return $key;
    }
}
