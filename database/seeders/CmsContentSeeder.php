<?php

namespace Database\Seeders;

use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\ConstructionProgress\Models\ConstructionProgressEntryTranslation;
use App\Modules\Constructions\Models\Construction;
use App\Modules\Constructions\Models\ConstructionTranslation;
use App\Modules\Contacts\Models\Contact;
use App\Modules\News\Models\News;
use App\Modules\News\Models\NewsTranslation;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use App\Modules\Pages\Models\PageBlockTranslation;
use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Розгортає вміст CMS із database/seeders/data/cms-content.json.
 * Дамп знімає команда `php artisan cms:export` — там же пояснено навіщо.
 *
 * Ідемпотентний: шукає по природних ключах (slug у проєктів і новин, locale у
 * перекладів, дата у ходу будівництва), тож повторний запуск оновлює наявне,
 * а не плодить дублі.
 *
 * Медіа. У JSON лише шляхи, самі файли живуть у storage/app/public і
 * переносяться окремо. Якщо файла немає — пропускаємо з попередженням, а не
 * падаємо: краще залити текст і побачити список того, чого бракує, ніж не
 * залити нічого.
 */
class CmsContentSeeder extends Seeder
{
    private int $mediaAttached = 0;

    private array $mediaMissing = [];

    public function run(): void
    {
        $path = database_path('seeders/data/cms-content.json');

        if (! is_file($path)) {
            $this->command?->warn("CmsContentSeeder: немає {$path}, пропускаю");

            return;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data)) {
            $this->command?->error("CmsContentSeeder: {$path} не розбирається як JSON");

            return;
        }

        foreach ($data['constructions'] ?? [] as $row) {
            $this->construction($row);
        }

        foreach ($data['news'] ?? [] as $row) {
            $this->news($row);
        }

        foreach ($data['pages'] ?? [] as $row) {
            $this->page($row);
        }

        $this->contacts($data['contacts'] ?? null);
        $this->settings($data['settings'] ?? null);

        $this->command?->info("CmsContentSeeder: медіа підчеплено {$this->mediaAttached}");

        if ($this->mediaMissing !== []) {
            $this->command?->warn(sprintf(
                'CmsContentSeeder: немає %d файлів у storage/app/public (перенесіть каталог): %s',
                count($this->mediaMissing),
                implode(', ', array_slice($this->mediaMissing, 0, 5)) . (count($this->mediaMissing) > 5 ? ' …' : '')
            ));
        }
    }

    private function construction(array $row): void
    {
        $construction = Construction::query()->firstOrNew(['slug' => $row['slug']]);
        $construction->fill($this->scalars($row, ['translations', 'media', 'progress_entries']));
        $construction->save();

        foreach ($row['translations'] ?? [] as $translation) {
            ConstructionTranslation::query()->updateOrCreate(
                ['construction_id' => $construction->id, 'locale' => $translation['locale']],
                $this->scalars($translation, ['locale']),
            );
        }

        $this->syncMedia($construction, $row['media'] ?? []);

        foreach ($row['progress_entries'] ?? [] as $entryRow) {
            $this->progressEntry($construction, $entryRow);
        }
    }

    private function progressEntry(Construction $construction, array $row): void
    {
        // entry_date кастується в date, тож у базі лежить "2021-01-17 00:00:00"
        // і звичайний where('entry_date', '2021-01-17') не збігається —
        // шукаємо через whereDate, інакше на кожен запуск плодились дублі.
        $entry = ConstructionProgressEntry::query()
            ->where('construction_id', $construction->id)
            ->whereDate('entry_date', $row['entry_date'])
            ->first()
            ?? new ConstructionProgressEntry(['construction_id' => $construction->id]);

        $entry->fill($this->scalars($row, ['translations', 'media']));
        $entry->construction_id = $construction->id;
        $entry->save();

        foreach ($row['translations'] ?? [] as $translation) {
            ConstructionProgressEntryTranslation::query()->updateOrCreate(
                ['entry_id' => $entry->id, 'locale' => $translation['locale']],
                $this->scalars($translation, ['locale']),
            );
        }

        $this->syncMedia($entry, $row['media'] ?? []);
    }

    private function news(array $row): void
    {
        $news = News::query()->firstOrNew(['slug' => $row['slug']]);
        $news->fill($this->scalars($row, ['translations', 'media', 'construction_slug']));

        $news->construction_id = ($row['construction_slug'] ?? null)
            ? Construction::query()->where('slug', $row['construction_slug'])->value('id')
            : null;

        $news->save();

        foreach ($row['translations'] ?? [] as $translation) {
            NewsTranslation::query()->updateOrCreate(
                ['news_id' => $news->id, 'locale' => $translation['locale']],
                $this->scalars($translation, ['locale']),
            );
        }

        $this->syncMedia($news, $row['media'] ?? []);
    }

    private function page(array $row): void
    {
        $page = Page::query()->firstOrNew(['key' => $row['key']]);
        $page->fill($this->scalars($row, ['blocks']));
        $page->save();

        // По одному блоку кожного типу на сторінку (home_hero, about_grid…),
        // тож type у межах сторінки — природний ключ.
        foreach ($row['blocks'] ?? [] as $blockRow) {
            $block = PageBlock::query()->firstOrNew([
                'page_id' => $page->id,
                'type' => $blockRow['type'],
            ]);
            $block->fill($this->scalars($blockRow, ['translations']));
            $block->page_id = $page->id;
            $block->save();

            foreach ($blockRow['translations'] ?? [] as $translation) {
                PageBlockTranslation::query()->updateOrCreate(
                    ['page_block_id' => $block->id, 'locale' => $translation['locale']],
                    $this->scalars($translation, ['locale']),
                );
            }
        }
    }

    private function contacts(?array $row): void
    {
        if (! $row) {
            return;
        }

        $contacts = Contact::query()->first() ?? new Contact();
        $contacts->fill($this->scalars($row, ['media']));
        $contacts->save();

        $this->syncMedia($contacts, $row['media'] ?? []);
    }

    private function settings(?array $row): void
    {
        if (! $row) {
            return;
        }

        $settings = Setting::query()->first() ?? new Setting();
        // токени й ключі в дамп не потрапляють (див. cms:export), тож наявні
        // в базі значення лишаються недоторканими — fill їх просто не чіпає
        $settings->fill($this->scalars($row, ['media']));
        $settings->save();

        $this->syncMedia($settings, $row['media'] ?? []);
    }

    /**
     * Значення колонок без вкладених структур, які ми розкладаємо окремо.
     */
    private function scalars(array $row, array $drop): array
    {
        foreach ([...$drop, 'id', 'created_at', 'updated_at'] as $key) {
            unset($row[$key]);
        }

        return $row;
    }

    /**
     * Медіа звіряємо за іменем файлу в колекції: якщо таке вже причеплене —
     * не чіпаємо (щоб не переливати сотні файлів на кожен запуск), якщо
     * зайве — прибираємо, якщо бракує — додаємо з storage/app/public.
     */
    private function syncMedia(Model $model, array $items): void
    {
        if ($items === []) {
            return;
        }

        $diskName = config('media-library.disk_name', 'public');
        $disk = Storage::disk($diskName);

        foreach ($items as $item) {
            $collection = $item['collection'];
            $fileName = $item['file_name'];

            $already = $model->getMedia($collection)
                ->first(fn ($media) => $media->file_name === $fileName);

            if ($already) {
                continue;
            }

            if (! $disk->exists($item['path'])) {
                $this->mediaMissing[] = $item['path'];

                continue;
            }

            $model->addMediaFromDisk($item['path'], $disk->getConfig()['driver'] === 'local' ? config('media-library.disk_name', 'public') : 'public')
                ->preservingOriginal()
                ->usingFileName($fileName)
                ->usingName($item['name'] ?? pathinfo($fileName, PATHINFO_FILENAME))
                ->toMediaCollection($collection);

            $this->mediaAttached++;
        }
    }
}
