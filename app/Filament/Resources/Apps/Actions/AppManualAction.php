<?php

declare(strict_types=1);

namespace App\Filament\Resources\Apps\Actions;

use App\Filament\Pages\DocumentationPage;
use App\Models\App;
use App\Models\AppManual;
use App\Support\AppLocale;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Handbuch einer App hochladen (B-107, Etappe 2): eine Markdown-Datei je Sprache, ersetzen oder entfernen. Es erscheint
 * unter „Dokumentation“ und im Hilfe-Assistenten, solange die App die aktuelle ist; fehlt eine Sprache, gilt die
 * Vorgabesprache. Ein vorhandenes Handbuch zeigt Grösse und letzte Änderung, lässt sich ansehen (Reiter der App unter
 * „Dokumentation“, auch wenn sie nicht die aktuelle ist) und herunterladen (B-192).
 */
final class AppManualAction
{
    /** Höchstgrösse je Datei in KB. */
    private const int MAX_KB = 2048;

    public static function make(): Action
    {
        return Action::make('manual')
            ->label(__('apps.manual.action'))
            ->icon('heroicon-o-book-open')
            ->authorize(static fn (): bool => auth()->user()?->can('apps.manage') ?? false)
            ->modalHeading(fn (App $record): string => __('apps.manual.heading', ['app' => (string) $record->name]))
            ->modalDescription(__('apps.manual.description'))
            ->modalSubmitActionLabel(__('apps.manual.submit'))
            ->schema(static function (App $record): array {
                $existing = $record->manuals()->get()->keyBy('locale');
                $fields = [];

                foreach (AppLocale::activeLabels() as $locale => $language) {
                    $manual = $existing->get($locale);
                    $upload = FileUpload::make("files.{$locale}")
                        ->label($language)
                        ->helperText($manual === null ? __('apps.manual.missing') : self::present($manual))
                        ->acceptedFileTypes(['text/markdown', 'text/plain', 'text/x-markdown'])
                        ->maxSize(self::MAX_KB)
                        ->storeFiles(false);

                    if ($manual !== null) {
                        $upload->hintActions([
                            Action::make("view_{$locale}")
                                ->label(__('apps.manual.view'))
                                ->icon('heroicon-o-eye')
                                ->link()
                                ->url(DocumentationPage::getUrl(['app' => $record->id, 'lang' => $locale]))
                                ->openUrlInNewTab(),
                            Action::make("download_{$locale}")
                                ->label(__('apps.manual.download'))
                                ->icon('heroicon-o-arrow-down-tray')
                                ->link()
                                ->action(static fn (): StreamedResponse => self::download($record, $locale)),
                        ]);
                    }

                    $fields[] = Grid::make(2)->schema([
                        $upload,
                        Toggle::make("remove.{$locale}")
                            ->label(__('apps.manual.remove'))
                            ->inline(false)
                            ->visible($manual !== null),
                    ]);
                }

                return [Text::make(__('apps.manual.hint')), ...$fields];
            })
            ->action(static function (App $record, array $data): void {
                $changed = [];

                foreach (AppLocale::activeLabels() as $locale => $language) {
                    // Ein einzelnes Upload-Objekt nicht mit (array) umwandeln – das ergäbe seine Eigenschaften.
                    $file = collect(Arr::wrap($data['files'][$locale] ?? null))->first(static fn (mixed $f): bool => $f instanceof UploadedFile);

                    if ($file instanceof UploadedFile) {
                        $content = (string) file_get_contents((string) $file->getRealPath());

                        if (! mb_check_encoding($content, 'UTF-8')) {
                            Notification::make()->danger()->title(__('apps.manual.not_utf8', ['language' => $language]))->send();

                            continue;
                        }

                        AppManual::query()->updateOrCreate(['app_id' => $record->id, 'locale' => $locale], ['content' => $content]);
                        $changed[] = $locale.': '.$file->getClientOriginalName();
                    } elseif ((bool) ($data['remove'][$locale] ?? false)) {
                        AppManual::query()->where('app_id', $record->id)->where('locale', $locale)->delete();
                        $changed[] = $locale.': –';
                    }
                }

                if ($changed === []) {
                    return;
                }

                activity('apps')->performedOn($record)->causedBy(auth()->user())->event('manual_changed')
                    ->withChanges(['attributes' => ['handbuch' => $changed]])->log('manual_changed');

                Notification::make()->success()->title(__('apps.manual.saved'))
                    ->body(__('apps.manual.saved_body', ['url' => DocumentationPage::getUrl()]))->send();
            });
    }

    /** Hinweis zu einem vorhandenen Handbuch: Grösse und letzte Änderung. */
    public static function present(AppManual $manual): string
    {
        $bytes = strlen($manual->content);

        return __('apps.manual.present', [
            'size' => Number::fileSize($bytes, precision: $bytes < 1024 ? 0 : 1),
            'date' => $manual->updated_at?->timezone((string) config('app.timezone'))->format('d.m.Y H:i') ?? '–',
        ]);
    }

    /** Dateiname zum Herunterladen: „<präfix>-<sprache>.md“, ohne Präfix aus dem Namen der App. */
    public static function fileName(App $app, string $locale): string
    {
        $base = Str::slug(rtrim((string) $app->prefix, '_')) ?: Str::slug($app->displayName()) ?: 'app';

        return $base.'-'.$locale.'.md';
    }

    private static function download(App $app, string $locale): StreamedResponse
    {
        $content = (string) AppManual::query()->where('app_id', $app->id)->where('locale', $locale)->value('content');

        activity('apps')->performedOn($app)->causedBy(auth()->user())->event('manual_downloaded')
            ->withProperties(['locale' => $locale])
            ->log(__('apps.manual.log_downloaded', ['locale' => $locale, 'name' => $app->displayName()]));

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, self::fileName($app, $locale), ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }
}
