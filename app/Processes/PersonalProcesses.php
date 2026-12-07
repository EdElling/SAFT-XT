<?php

declare(strict_types=1);

namespace App\Processes;

use App\Exceptions\BusinessRuleException;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Support\Translations;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Persönliche Läufe (B-142 P1b.1, ARCHITECTURE Nr. 51, PROCESSES.md §5.4): anlegen, speichern und kopieren. Ein
 * persönlicher Lauf braucht keine Freigabe: Jede gespeicherte Version, die die Regeln für persönliche Läufe erfüllt
 * (ProcessValidator mit personal), wird sofort die gültige; eine ungültige bleibt Entwurf, die bisherige gilt weiter.
 * Den Speicherweg nutzt später auch der Assistent („für mich speichern“, P6a.1).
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

        $validation = $this->validator->validate($latest->document(), $definition->app_id, personal: true);

        if (! $validation->ok()) {
            return false;
        }

        if ($definition->current_version !== $latest->version) {
            $latest->update(['validation' => $validation->toArray()]);
            $definition->update(['current_version' => $latest->version]);
        }

        return true;
    }

    /**
     * Kopie für Analyse oder Verbesserung (Entscheid zu P1b.1): als Entwurf für alle (braucht Wirkung und Freigabe) oder
     * als persönlicher Lauf der kopierenden Person. Die Kopie nimmt die aktuelle (sonst neueste) Version mit, ohne
     * Zeitplan und Instanzen, und ist inaktiv; das Änderungsprotokoll nennt die Herkunft.
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function copy(ProcessDefinition $source, User $user, bool $personal): ProcessDefinition
    {
        if (! $user->can('copy', $source) || ($personal ? ! ProcessPermissions::canOwn($user, $source->app_id) : ! ProcessPermissions::canManage($user, $source->app_id))) {
            throw new AuthorizationException(__('processes.errors.copy'));
        }

        $version = $source->currentVersion() ?? $source->latestVersion()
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
            $copy->revise($version->document(), (int) $user->id);

            if ($personal) {
                $latest = $copy->latestVersion();

                if ($latest instanceof ProcessVersion && $this->validator->validate($latest->document(), $copy->app_id, personal: true)->ok()) {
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
