<?php

declare(strict_types=1);

namespace App\DynamicData\Files;

use App\DynamicData\DataAccess;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\RecordFile;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Dateien in Feldern vom Typ „Datei“ (B-021): ablegen (mit zufälligem Namen), Datensätzen zuordnen, ersetzte und
 * entfernte löschen, Vorschaubilder erzeugen. Im Datensatz steht je Datei {id, name}; Pfad und Angaben in record_files.
 */
final class RecordFiles
{
    public function disk(): Filesystem
    {
        return Storage::disk((string) config('dynamic_data.files.disk', 'local'));
    }

    public function diskName(): string
    {
        return (string) config('dynamic_data.files.disk', 'local');
    }

    /** Hochgeladene Datei ablegen und erfassen (noch ohne Datensatz); liefert den Pfad für das Formular. */
    public function store(CustomTable $table, CustomField $field, UploadedFile $upload): RecordFile
    {
        $directory = trim((string) config('dynamic_data.files.directory', 'files'), '/').'/'.$table->name.'/'.$field->name;
        $extension = strtolower((string) ($upload->guessExtension() ?: $upload->getClientOriginalExtension()));
        $path = $this->disk()->putFileAs($directory, $upload, Str::uuid()->toString().($extension !== '' ? '.'.$extension : ''), ['visibility' => 'private']);
        $dimensions = str_starts_with((string) $upload->getMimeType(), 'image/') ? @getimagesize($upload->getRealPath()) : false;

        return RecordFile::query()->create([
            'id' => (string) Str::uuid(),
            'custom_table_id' => $table->id,
            'field' => $field->name,
            'record_id' => null,
            'disk' => $this->diskName(),
            'path' => (string) $path,
            'name' => self::cleanName($upload->getClientOriginalName()),
            'mime' => (string) ($upload->getMimeType() ?: 'application/octet-stream'),
            'size' => (int) $upload->getSize(),
            'width' => is_array($dimensions) ? $dimensions[0] : null,
            'height' => is_array($dimensions) ? $dimensions[1] : null,
            'uploaded_by' => auth()->id(),
        ]);
    }

    /**
     * Pfade aus dem Formular → Wert im Datensatz (Kennung und Name, in dieser Reihenfolge); unbekannte Pfade entfallen.
     *
     * @param  array<array-key, string>|string|null  $paths
     * @return list<array{id: string, name: string}>|null
     */
    public function referencesFor(CustomTable $table, CustomField $field, array|string|null $paths): ?array
    {
        $paths = array_values(array_filter(is_array($paths) ? $paths : [$paths], static fn (mixed $p): bool => is_string($p) && $p !== ''));

        if ($paths === []) {
            return null;
        }

        $files = RecordFile::query()->where('custom_table_id', $table->id)->where('field', $field->name)->whereIn('path', $paths)->get()->keyBy('path');
        $references = array_values(array_filter(array_map(static fn (string $p): ?array => $files->get($p)?->toReference(), $paths)));

        return $references === [] ? null : $references;
    }

    /**
     * Datensatz kopieren (B-120): Verweise auf Dateien, die schon einem Datensatz gehören, durch echte Kopien ersetzen
     * (noch ohne Datensatz; sync() ordnet sie beim Speichern der Kopie zu). Neu hochgeladene Dateien bleiben, wie sie sind.
     *
     * @param  array<string, mixed>  $data  Werte des neuen Datensatzes
     * @return array<string, mixed>
     */
    public function copyOwned(CustomTable $table, array $data): array
    {
        foreach (self::fileFields($table) as $field) {
            $references = (array) ($data[$field->name] ?? []);

            if ($references === []) {
                continue;
            }

            $files = RecordFile::query()->whereIn('id', self::ids($references))->whereNotNull('record_id')->get()->keyBy('id');
            // Erzeugte Dokumente (B-124) gehören zum Original – eine Rechnung kommt nicht mit.
            $references = array_filter($references, static fn (mixed $reference): bool => is_array($reference)
                && ! (isset($reference['id'], $files[$reference['id']]) && $files[$reference['id']]->isGeneratedDocument()));
            $data[$field->name] = array_map(fn (array $reference): array => isset($reference['id'], $files[$reference['id']])
                ? $this->copy($files[$reference['id']])->toReference()
                : $reference, array_values($references));
        }

        return $data;
    }

    /** Eine Datei samt Inhalt kopieren: neuer Pfad im selben Verzeichnis, noch ohne Datensatz. */
    public function copy(RecordFile $file): RecordFile
    {
        $extension = pathinfo($file->path, PATHINFO_EXTENSION);
        $path = dirname($file->path).'/'.Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $this->disk()->copy($file->path, $path);

        return RecordFile::query()->create([
            ...$file->only(['custom_table_id', 'field', 'disk', 'name', 'mime', 'size', 'width', 'height']),
            'id' => (string) Str::uuid(),
            'record_id' => null,
            'path' => $path,
            'uploaded_by' => auth()->id(),
        ]);
    }

    /**
     * Eine Datei in ein anderes Dateifeld kopieren (B-142 P4.2, `file.attach` mit `from`): neuer Pfad im Verzeichnis des
     * Ziels, noch ohne Datensatz; eine Kopie eines erzeugten Dokuments ist eine gewöhnliche Datei (ohne Vorlage und
     * Prüfwert, wie beim Kopieren eines Datensatzes).
     */
    public function copyTo(RecordFile $file, CustomTable $table, CustomField $field): RecordFile
    {
        $extension = pathinfo($file->path, PATHINFO_EXTENSION);
        $path = self::directory($table, $field).'/'.Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $this->disk()->writeStream($path, Storage::disk($file->disk)->readStream($file->path), ['visibility' => 'private']);

        return RecordFile::query()->create([
            ...$file->only(['name', 'mime', 'size', 'width', 'height']),
            'id' => (string) Str::uuid(),
            'custom_table_id' => $table->id,
            'field' => $field->name,
            'record_id' => null,
            'disk' => $this->diskName(),
            'path' => $path,
            'uploaded_by' => auth()->id(),
        ]);
    }

    /**
     * Eine Datei von einer anderen Platte ablegen (B-142 P4.2, Ergebnis einer Auswertung aus dem Ordner der Instanz),
     * noch ohne Datensatz.
     */
    public function storeFrom(CustomTable $table, CustomField $field, Filesystem $source, string $sourcePath, string $name, string $mime): RecordFile
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $path = self::directory($table, $field).'/'.Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $this->disk()->writeStream($path, $source->readStream($sourcePath), ['visibility' => 'private']);

        return RecordFile::query()->create([
            'id' => (string) Str::uuid(),
            'custom_table_id' => $table->id,
            'field' => $field->name,
            'record_id' => null,
            'disk' => $this->diskName(),
            'path' => $path,
            'name' => self::cleanName($name),
            'mime' => $mime,
            'size' => (int) $source->size($sourcePath),
            'uploaded_by' => auth()->id(),
        ]);
    }

    private static function directory(CustomTable $table, CustomField $field): string
    {
        return trim((string) config('dynamic_data.files.directory', 'files'), '/').'/'.$table->name.'/'.$field->name;
    }

    /**
     * Wert im Datensatz → Pfade für das Formular.
     *
     * @return list<string>
     */
    public function pathsFor(mixed $value): array
    {
        $ids = self::ids($value);

        if ($ids === []) {
            return [];
        }

        $files = RecordFile::query()->whereIn('id', $ids)->pluck('path', 'id');

        return array_values(array_filter(array_map(static fn (string $id): ?string => $files[$id] ?? null, $ids)));
    }

    /**
     * Vor dem Speichern (B-124): Erzeugte Dokumente sind schreibgeschützt – aus dem Dateifeld entfernen darf sie nur, wer
     * Datensätze der Tabelle löschen darf. Ohne angemeldete Person (Konsole, Seeder) gilt die Sperre nicht, ebenso nicht
     * für die Rücknahme eines Laufs (Kennung `undo:…`, B-142 P1b.2): Sie stellt den Stand vor dem Lauf her und löst
     * damit nur Dokumente, die dieser Lauf abgelegt hat (ARCHITECTURE Nr. 50).
     *
     * @throws BusinessRuleException
     */
    public function assertDocumentsKept(DynamicRecord $record, CustomTable $table, ?WriteOptions $options = null): void
    {
        $user = auth()->user();

        if ($options !== null && in_array($options->origin, [WriteOptions::PROCESS, WriteOptions::ASSISTANT], true) && str_starts_with((string) $options->run, 'undo:')) {
            return;
        }

        if (! $user instanceof User || ! $record->exists || DataAccess::allows($user, $table, 'delete')) {
            return;
        }

        foreach (self::fileFields($table) as $field) {
            if (! $record->isDirty($field->name)) {
                continue;
            }

            $removed = array_diff(self::ids($record->getOriginal($field->name)), self::ids($record->getAttribute($field->name)));

            if ($removed !== [] && RecordFile::query()->whereIn('id', $removed)->where(static fn ($q) => $q->whereNotNull('document_template_id')->orWhereNotNull('sha256'))->exists()) {
                throw new BusinessRuleException(__('documents.generate.protected', ['field' => $field->label]), 'documents.protected');
            }
        }
    }

    /**
     * Nach dem Speichern: neue Dateien dem Datensatz zuordnen, ersetzte und entfernte löschen. Nur Dateien dieser
     * Tabelle und dieses Felds; ein Wert kann keine fremde Datei „übernehmen“.
     *
     * Lauf oder Prozess (B-142 P4.2, Nr. 92): Entfernte Dateien werden nicht gelöscht, sondern mit der Kennung des Laufs
     * geparkt (`detached_run`, ohne Datensatz). Die Rücknahme stellt den Feldwert wieder her, und die geparkte Datei wird
     * hier wieder zugeordnet. Aufgeräumt wird, wenn die Instanz nicht mehr besteht (FilePruner).
     */
    public function sync(DynamicRecord $record, CustomTable $table, ?WriteOptions $options = null): void
    {
        $recordId = (string) $record->getKey();
        $park = self::parkingRun($options);

        foreach (self::fileFields($table) as $field) {
            $ids = self::ids($record->getAttribute($field->name));
            $query = RecordFile::query()->where('custom_table_id', $table->id)->where('field', $field->name);

            if ($ids !== []) {
                (clone $query)->whereIn('id', $ids)->whereNull('record_id')->update(['record_id' => $recordId, 'detached_run' => null]);
            }

            $stale = (clone $query)->where('record_id', $recordId);

            if ($ids !== []) {
                $stale->whereNotIn('id', $ids);
            }

            if ($park !== null) {
                $stale->update(['record_id' => null, 'detached_run' => $park]);

                continue;
            }

            $this->deleteFiles($stale->get());
        }
    }

    /**
     * Kennung, unter der entfernte Dateien geparkt werden: nur bei Läufen, Prozessen und Läufen des Assistenten
     * (`process:…`, `assistant:…`), nicht bei ihrer Rücknahme (`undo:…`) und nicht in der Oberfläche, im Import oder in
     * der Sammeländerung.
     */
    public static function parkingRun(?WriteOptions $options): ?string
    {
        $run = (string) ($options->run ?? '');

        if ($options === null || ! in_array($options->origin, [WriteOptions::PROCESS, WriteOptions::ASSISTANT], true)) {
            return null;
        }

        return str_starts_with($run, 'process:') || str_starts_with($run, 'assistant:') ? $run : null;
    }

    /**
     * Hinweis beim endgültigen Löschen eines Felds bzw. einer Tabelle: wie viele Dateien mit welcher Grösse dabei
     * gelöscht werden (auch die gelöschter Datensätze im Papierkorb); null, wenn keine.
     */
    public static function dropWarning(CustomTable $table, ?string $field = null): ?string
    {
        $query = RecordFile::query()->where('custom_table_id', $table->id)->when($field !== null, static fn ($q) => $q->where('field', $field));
        $count = (clone $query)->count();

        return $count === 0 ? null : trans_choice('tables.files_drop_warning', $count, [
            'count' => $count,
            'size' => RecordFile::sizeText((int) $query->sum('size')),
        ]);
    }

    public function deleteForRecord(CustomTable $table, string $recordId): void
    {
        $this->deleteFiles(RecordFile::query()->where('custom_table_id', $table->id)->where('record_id', $recordId)->get());
    }

    public function deleteForField(CustomTable $table, string $field): void
    {
        $this->deleteFiles(RecordFile::query()->where('custom_table_id', $table->id)->where('field', $field)->get());
    }

    public function deleteForTable(CustomTable $table): void
    {
        $this->deleteFiles(RecordFile::query()->where('custom_table_id', $table->id)->get());
    }

    /**
     * Bestimmte Dateien samt Eintrag löschen, z. B. die alten Dateien nach dem Zurücksetzen einer Demo.
     *
     * @param  iterable<RecordFile>  $files
     */
    public function delete(iterable $files): void
    {
        $this->deleteFiles($files);
    }

    /**
     * Nur die Dateien im Speicher löschen (Einträge schon entfernt, z. B. mit der Tabelle).
     *
     * @param  iterable<RecordFile>  $files
     */
    public function removeStored(iterable $files): void
    {
        foreach ($files as $file) {
            try {
                Storage::disk($file->disk)->delete([$file->path, self::thumbnailPath($file->path)]);
            } catch (Throwable) {
                // Schon weg oder Speicher nicht erreichbar: nichts zu tun.
            }
        }
    }

    /** @param  iterable<RecordFile>  $files */
    private function deleteFiles(iterable $files): void
    {
        foreach ($files as $file) {
            try {
                $disk = Storage::disk($file->disk);
                $disk->delete([$file->path, self::thumbnailPath($file->path)]);
            } catch (Throwable) {
                // Datei schon weg oder Speicher nicht erreichbar: den Eintrag trotzdem entfernen.
            }

            $file->delete();
        }
    }

    /** Vorschaubild (JPEG, längste Seite thumbnail_size); null = keines möglich (kein Bild, kein GD). */
    public function thumbnail(RecordFile $file): ?string
    {
        if (! $file->isImage() || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $disk = Storage::disk($file->disk);
        $path = self::thumbnailPath($file->path);

        if ($disk->exists($path)) {
            return $path;
        }

        try {
            $image = @imagecreatefromstring((string) $disk->get($file->path));

            if ($image === false) {
                return null;
            }

            $size = (int) config('dynamic_data.files.thumbnail_size', 160);
            [$width, $height] = [imagesx($image), imagesy($image)];
            $scale = min(1, $size / max($width, $height, 1));
            $thumb = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

            ob_start();
            imagejpeg($thumb === false ? $image : $thumb, null, 80);
            $disk->put($path, (string) ob_get_clean(), ['visibility' => 'private']);

            return $path;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return list<CustomField> */
    public static function fileFields(CustomTable $table): array
    {
        return $table->fields->filter(static fn (CustomField $f): bool => $f->type === FieldType::File)->values()->all();
    }

    /** @return list<string> Kennungen aus einem Feldwert */
    public static function ids(mixed $value): array
    {
        $value = self::items($value);

        return is_array($value)
            ? array_values(array_filter(array_map(static fn (mixed $item): ?string => is_array($item) && is_string($item['id'] ?? null) ? $item['id'] : null, $value)))
            : [];
    }

    /** @return list<string> Dateinamen aus einem Feldwert (Liste, Export, Protokoll) */
    public static function names(mixed $value): array
    {
        $value = self::items($value);

        return is_array($value)
            ? array_values(array_filter(array_map(static fn (mixed $item): ?string => is_array($item) && is_string($item['name'] ?? null) ? $item['name'] : null, $value)))
            : [];
    }

    /**
     * Feldwert als Liste von {id, name}; null ohne Dateien.
     *
     * @return list<array{id: string, name: string}>|null
     */
    public static function references(mixed $value): ?array
    {
        $items = self::items($value);

        return is_array($items) ? array_values(array_filter($items, static fn (mixed $item): bool => is_array($item) && isset($item['id']))) : null;
    }

    /**
     * Feldwert als Liste von {id, name}: aus JSON, und auch eine einzelne Angabe – so reicht Filament den Wert eines
     * Felds mit höchstens einer Datei an das Formular weiter.
     */
    private static function items(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) && array_key_exists('id', $value) ? [$value] : $value;
    }

    private static function thumbnailPath(string $path): string
    {
        return $path.'.thumb.jpg';
    }

    /** Originalname ohne Pfad und Steuerzeichen, höchstens 255 Zeichen. */
    private static function cleanName(string $name): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', basename(str_replace('\\', '/', $name))));

        return mb_substr($name !== '' ? $name : 'datei', 0, 255);
    }
}
