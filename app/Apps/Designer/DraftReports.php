<?php

declare(strict_types=1);

namespace App\Apps\Designer;

use App\Apps\CurrentApp;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\AppDraft;
use App\Models\Menu;
use App\Models\Report;
use App\Models\User;
use App\Navigation\SystemMenus;
use App\Reports\Assistant\AssistantResult;
use App\Reports\Assistant\ReportAssistant;
use App\Reports\Editor\DesignerState;
use App\Reports\InvalidReportException;
use App\Reports\ReportRunner;
use App\Support\AppLocale;
use Throwable;

/**
 * Auswertungen des App-Designers (B-107, Etappe 7c): Nach dem Erzeugen der App legt der Auswertungsassistent je Wunsch
 * aus dem Entwurf eine Auswertung an – gegen die echten Tabellen, eine nach der anderen (je Aufruf eine, damit keine
 * Anfrage zu lange dauert). Geteilt, im Untermenü „Auswertungen“ der App; Rückfragen oder Fehler halten den Wunsch als
 * „nicht möglich“ mit Grund fest.
 */
final readonly class DraftReports
{
    public const string PENDING = 'pending';

    public const string CREATED = 'created';

    public const string FAILED = 'failed';

    public function __construct(
        private ReportAssistant $assistant,
        private ReportRunner $runner,
    ) {}

    /**
     * Wünsche aus dem Vorschlag als Liste mit Status (beim Erzeugen der App), auf Wunsch nur die gewählten.
     *
     * @param  array<string, mixed>  $proposal
     * @param  bool|list<int>  $selected  true = alle, false = keine, sonst die Indizes der gewählten Wünsche
     * @param  array<string, array<string, string>>  $labels  Titel => Sprache => Text für den Menüeintrag (B-130)
     * @return list<array{title: string, description: string, status: string, report_id: int|null, message: string|null, labels?: array<string, string>}>
     */
    public static function fromProposal(array $proposal, bool|array $selected = true, array $labels = []): array
    {
        $wishes = array_values(array_filter((array) ($proposal['reports'] ?? []), static fn (mixed $r): bool => is_array($r) && filled($r['title'] ?? null)));

        if ($selected !== true) {
            $keep = $selected === false ? [] : array_map('intval', $selected);
            $wishes = array_values(array_filter($wishes, static fn (int $i): bool => in_array($i, $keep, true), ARRAY_FILTER_USE_KEY));
        }

        return array_map(static function (array $r) use ($labels): array {
            $title = trim((string) ($r['title'] ?? ''));
            $wish = ['title' => $title, 'description' => trim((string) ($r['description'] ?? '')), 'status' => self::PENDING, 'report_id' => null, 'message' => null];

            return isset($labels[$title]) ? [...$wish, 'labels' => array_map('strval', (array) $labels[$title])] : $wish;
        }, $wishes);
    }

    /** Gibt es noch wartende Auswertungen? */
    public static function pending(AppDraft $draft): bool
    {
        return in_array(self::PENDING, array_column((array) ($draft->reports ?? []), 'status'), true);
    }

    /**
     * Die nächste wartende Auswertung anlegen. Gibt ihren Index zurück, null wenn keine mehr wartet.
     */
    public function next(User $user, AppDraft $draft): ?int
    {
        abort_unless($draft->user_id === $user->id && $user->can('apps.design'), 403);
        $reports = (array) ($draft->reports ?? []);
        $index = array_search(self::PENDING, array_column($reports, 'status'), true);

        if ($index === false || $draft->status !== AppDraft::CREATED || $draft->app === null) {
            return null;
        }

        // In der neuen App: Der Assistent kennt nur ihre Tabellen.
        app(CurrentApp::class)->switch($user, $draft->app);
        $reports[$index] = [...$reports[$index], ...$this->create($user, $draft, $reports[$index])];
        $draft->forceFill(['reports' => $reports])->save();

        return (int) $index;
    }

    /** Eine nicht mögliche Auswertung noch einmal versuchen. */
    public function retry(User $user, AppDraft $draft, int $index): void
    {
        abort_unless($draft->user_id === $user->id, 403);
        $reports = (array) ($draft->reports ?? []);

        if (($reports[$index]['status'] ?? null) === self::FAILED) {
            $reports[$index] = [...$reports[$index], 'status' => self::PENDING, 'message' => null];
            $draft->forceFill(['reports' => $reports])->save();
        }
    }

    /**
     * @param  array{title: string, description: string, labels?: array<string, string>}  $wish
     * @return array{status: string, report_id: int|null, message: string|null}
     */
    private function create(User $user, AppDraft $draft, array $wish): array
    {
        try {
            $result = $this->assistant->propose($user, 'Title: '.$wish['title']."\nDescription: ".$wish['description'], [], checkPermission: false);
        } catch (BusinessRuleException $e) {
            return ['status' => self::FAILED, 'report_id' => null, 'message' => $e->getMessage()];
        }

        if ($result->status !== AssistantResult::REPORT || $result->state === null) {
            return ['status' => self::FAILED, 'report_id' => null, 'message' => (string) ($result->message ?? __('app_designer.reports.failed'))];
        }

        [$definition] = DesignerState::fromArray($result->state)->toDefinition();

        try {
            $this->runner->resolve($definition, $user);
        } catch (InvalidReportException $e) {
            return ['status' => self::FAILED, 'report_id' => null, 'message' => implode(' ', $e->errors)];
        }

        try {
            $report = Report::query()->create([
                'name' => $this->uniqueName($wish['title']),
                'description' => $wish['description'] !== '' ? $wish['description'] : null,
                'is_shared' => true,
                'definition' => $definition->toArray(),
                'owner_id' => $user->id,
            ]);
            $this->menuEntry($draft, $report, (array) ($wish['labels'] ?? []));
        } catch (Throwable $e) {
            report($e);

            return ['status' => self::FAILED, 'report_id' => null, 'message' => $e->getMessage()];
        }

        return ['status' => self::CREATED, 'report_id' => (int) $report->id, 'message' => null];
    }

    private function uniqueName(string $title): string
    {
        $name = $title;

        for ($i = 2; Report::query()->where('name', $name)->exists(); $i++) {
            $name = $title.' ('.$i.')';
        }

        return $name;
    }

    /**
     * Eintrag im Untermenü „Auswertungen“ der App (angelegt, wenn es fehlt). Text je Sprache aus der Übersetzung beim
     * Erzeugen (B-130), sonst der Name der Auswertung.
     *
     * @param  array<string, string>  $labels
     */
    private function menuEntry(AppDraft $draft, Report $report, array $labels = []): void
    {
        $root = Menu::query()->where('app_id', $draft->app_id)->whereNull('parent_id')->orderBy('sort_order')->first();

        if ($root === null) {
            return;
        }

        // Untergruppe „Auswertungen“ der App: Systemmenü mit Kennung, Text aus lang/.
        $group = Menu::query()->where('parent_id', $root->id)->whereNull('route')->whereNull('url')->where('system_key', SystemMenus::REPORTS)->first()
            ?? Menu::create(['app_id' => $draft->app_id, 'parent_id' => $root->id, 'system_key' => SystemMenus::REPORTS, 'icon' => 'heroicon-o-presentation-chart-bar',
                'sort_order' => ((int) Menu::query()->where('parent_id', $root->id)->max('sort_order')) + 10, 'is_active' => true]);

        Menu::create([
            'app_id' => $draft->app_id,
            'parent_id' => $group->id,
            'label' => [...array_fill_keys(AppLocale::available(), (string) $report->name), ...array_filter(array_intersect_key($labels, array_flip(AppLocale::available())), static fn (string $text): bool => filled($text))],
            'route' => ReportResource::VIEW_ROUTE,
            'route_parameters' => ['record' => (string) $report->id],
            'icon' => 'heroicon-o-chart-bar',
            'permission_name' => 'reports.view',
            'sort_order' => ((int) Menu::query()->where('parent_id', $group->id)->max('sort_order')) + 10,
            'is_active' => true,
        ]);
    }
}
