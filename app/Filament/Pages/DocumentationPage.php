<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Documentation\Documentation;
use App\Help\HelpAssistant;
use App\Models\User;
use Composer\InstalledVersions;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

/**
 * Online-Hilfe „Dokumentation“: Anwenderhandbuch, Häufige Fragen, für Admins das Administratorhandbuch,
 * dazu „Über SAFT“ (Version, Lizenz). Inhaltsverzeichnis je Handbuch, Suche über alle sichtbaren Handbücher.
 * Mit „?app=<id>&lang=<sprache>“ zeigt sie Personen mit „apps.manage“ das Handbuch einer App zuerst und in dieser
 * Sprache, auch wenn die App nicht die aktuelle ist (Ansehen aus dem Dialog „Handbuch“, B-192).
 */
class DocumentationPage extends Page
{
    protected static ?string $slug = 'documentation';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.documentation';

    #[Url(as: 'app')]
    public ?int $previewApp = null;

    #[Url(as: 'lang')]
    public ?string $previewLanguage = null;

    public static function canAccess(): bool
    {
        return auth()->user() instanceof User;
    }

    public function getTitle(): string|Htmlable
    {
        return __('documentation.title');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $visible = Documentation::visibleFor($user instanceof User ? $user : null);
        $preview = $this->previewDoc($user instanceof User ? $user : null);

        if ($preview !== null) {
            $visible = [$preview, ...array_values(array_diff($visible, [$preview]))];
        }

        $docs = collect($visible)->mapWithKeys(fn (string $doc): array => [$doc => [
            'label' => Documentation::label($doc),
            'language' => Documentation::language($doc),
            'note' => Documentation::languageNote(Documentation::language($doc)),
            'sections' => Documentation::sections($doc, $visible),
        ]])->all();

        if ($preview !== null && filled($this->previewLanguage)) {
            $docs[$preview] = Documentation::withLanguage($preview, (string) $this->previewLanguage, static fn (): array => [
                'label' => Documentation::label($preview),
                'language' => Documentation::language($preview),
                // Die Sprache ist hier gewählt (Dialog „Handbuch“), kein Rückfall.
                'note' => null,
                'sections' => Documentation::sections($preview, $visible),
            ]);
        }

        return [
            'docs' => $docs,
            'version' => (string) config('saft.version'),
            'releaseStatus' => (string) config('saft.release_status'),
            'versions' => [
                'Laravel' => app()->version(),
                'Filament' => InstalledVersions::getPrettyVersion('filament/filament') ?? '–',
                'PHP' => PHP_VERSION,
            ],
            'license' => (string) @file_get_contents(base_path('LICENSE')),
            'notices' => Documentation::thirdPartyNotices(),
            'assistant' => app(HelpAssistant::class)->availableFor($user instanceof User ? $user : null),
        ];
    }

    /** Handbuch einer App zum Ansehen aus „Apps“: nur mit „apps.manage“ und wenn die App eines hat. */
    private function previewDoc(?User $user): ?string
    {
        if ($this->previewApp === null || $user === null || ! $user->can('apps.manage')) {
            return null;
        }

        $doc = Documentation::APP_PREFIX.$this->previewApp;

        return isset(Documentation::appManuals()[$doc]) ? $doc : null;
    }
}
