<?php

namespace App\Console\Commands;

use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\Constructions\Models\Construction;
use App\Modules\Contacts\Models\Contact;
use App\Modules\News\Models\News;
use App\Modules\Pages\Models\Page;
use App\Modules\Settings\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Знімає поточний вміст CMS у database/seeders/data/cms-content.json,
 * звідки його розгортає назад CmsContentSeeder.
 *
 * Навіщо: контент наповнюється руками в адмінці, а потрібен однаковий на деві
 * й на проді та ще й з історією змін. JSON лягає в git — видно, що саме
 * змінилось, і будь-яке середовище піднімається з тим самим наповненням.
 *
 * Медіа. Файли лежать у storage/app/public (сотні мегабайт), тож у git їх не
 * тягнемо — у дамп іде тільки шлях відносно диска. Сідер чіпляє файл, якщо він
 * на місці, інакше пропускає й каже про це. Тобто storage/app/public
 * переноситься окремо (rsync/архівом), а JSON лишається легким.
 *
 * Секрети. У settings лежать токени CRM, ключ Google Maps тощо — вони
 * НЕ експортуються (див. SETTINGS_SECRET_KEYS), щоб не поїхали в репозиторій.
 */
class ExportCmsContent extends Command
{
    protected $signature = 'cms:export
                            {--path= : Куди писати JSON (за замовчуванням database/seeders/data/cms-content.json)}';

    protected $description = 'Вивантажити вміст CMS у JSON для CmsContentSeeder';

    /**
     * Поля settings, які не можна класти у git.
     */
    private const SETTINGS_SECRET_KEYS = [
        'google_maps_api_key',
        'google_site_verification',
        'custom_crm_token',
        'custom_crm_subdomain',
        'custom_crm_pipeline_id',
        'g_plus_token',
        'g_plus_partner_id',
        'g_plus_building_id',
        'g_plus_adv_id',
        'leadconnectorhq_token',
        'leadconnectorhq_location_id',
        'leadconnectorhq_source',
        'script_head_end',
        'script_body_start',
        'script_body_end',
        'header_scripts',
    ];

    /**
     * Службові поля, які відновлює сама база.
     */
    private const DROP_ALWAYS = ['id', 'created_at', 'updated_at'];

    public function handle(): int
    {
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'constructions' => $this->constructions(),
            'news' => $this->news(),
            'pages' => $this->pages(),
            'contacts' => $this->contacts(),
            'settings' => $this->settings(),
        ];

        $path = $this->option('path')
            ?: database_path('seeders/data/cms-content.json');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents(
            $path,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
        );

        $this->info('Записано: ' . $path);
        $this->line(sprintf(
            '  проєктів: %d, ходів будівництва: %d, новин: %d, сторінок: %d, медіа-посилань: %d',
            count($payload['constructions']),
            collect($payload['constructions'])->sum(fn ($c) => count($c['progress_entries'])),
            count($payload['news']),
            count($payload['pages']),
            $this->countMedia($payload),
        ));

        return self::SUCCESS;
    }

    private function constructions(): array
    {
        return Construction::query()
            ->with(['translations', 'media'])
            ->orderBy('id')
            ->get()
            ->map(fn (Construction $c) => [
                ...$this->attributes($c, ['id', 'created_at', 'updated_at']),
                'translations' => $c->translations
                    ->map(fn (Model $t) => $this->attributes($t, [...self::DROP_ALWAYS, 'construction_id']))
                    ->values()
                    ->all(),
                'media' => $this->media($c),
                'progress_entries' => ConstructionProgressEntry::query()
                    ->where('construction_id', $c->id)
                    ->with(['translations', 'media'])
                    ->orderBy('entry_date')
                    ->get()
                    ->map(fn (ConstructionProgressEntry $e) => [
                        ...$this->attributes($e, [...self::DROP_ALWAYS, 'construction_id']),
                        'translations' => $e->translations
                            ->map(fn (Model $t) => $this->attributes($t, [...self::DROP_ALWAYS, 'entry_id']))
                            ->values()
                            ->all(),
                        'media' => $this->media($e),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    private function news(): array
    {
        return News::query()
            ->with(['translations', 'media'])
            ->orderBy('id')
            ->get()
            ->map(function (News $n) {
                $row = $this->attributes($n, ['id', 'created_at', 'updated_at']);

                // на прив'язку до проєкту тримаємо slug, бо id після
                // migrate:fresh буде інший
                $row['construction_slug'] = $n->construction_id
                    ? Construction::query()->whereKey($n->construction_id)->value('slug')
                    : null;
                unset($row['construction_id']);

                $row['translations'] = $n->translations
                    ->map(fn (Model $t) => $this->attributes($t, [...self::DROP_ALWAYS, 'news_id']))
                    ->values()
                    ->all();
                $row['media'] = $this->media($n);

                return $row;
            })
            ->values()
            ->all();
    }

    private function pages(): array
    {
        return Page::query()
            ->with('blocks.translations')
            ->orderBy('id')
            ->get()
            ->map(fn (Page $p) => [
                ...$this->attributes($p, ['id', 'created_at', 'updated_at']),
                // Тексти й дані блоків конструктора сторінок (заголовки,
                // вступні абзаци, мозаїка тощо) — без цього все, що редагується
                // через "Редагувати блоки" в адмінці, губилось би на кожному
                // migrate:fresh: сама сторінка (view_path, slug…) відновлювалась
                // би, а її вміст — ні.
                'blocks' => $p->blocks
                    ->sortBy('position')
                    ->map(fn (Model $b) => [
                        ...$this->attributes($b, [...self::DROP_ALWAYS, 'page_id']),
                        'translations' => $b->translations
                            ->map(fn (Model $t) => $this->attributes($t, [...self::DROP_ALWAYS, 'page_block_id']))
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    private function settings(): ?array
    {
        $settings = Setting::query()->first();

        if (! $settings) {
            return null;
        }

        $row = $this->attributes($settings, [...self::DROP_ALWAYS, ...self::SETTINGS_SECRET_KEYS]);
        $row['media'] = $this->media($settings);

        return $row;
    }

    private function contacts(): ?array
    {
        $contact = Contact::query()->first();

        if (! $contact) {
            return null;
        }

        $row = $this->attributes($contact, self::DROP_ALWAYS);
        $row['media'] = $this->media($contact);

        return $row;
    }

    /**
     * Сирі значення з бази без службових полів. Саме getAttributes(), а не
     * toArray(): нам потрібне те, що реально лежить у колонці (JSON-рядок,
     * дата у форматі бази), а не результат акцесорів і кастів.
     */
    private function attributes(Model $model, array $drop): array
    {
        $casts = $model->getCasts();
        $out = [];

        foreach ($model->getAttributes() as $key => $value) {
            if (in_array($key, $drop, true)) {
                continue;
            }

            // JSON-колонки (stats, specs, purchase_terms, phones, work_schedule…)
            // віддаємо вже розібраними масивами, а не сирим рядком з бази.
            // Інакше сідер присвоїв би рядок полю з кастом array — і Eloquent
            // закодував би його ЩЕ РАЗ: на виході specs ставав рядком замість
            // масиву, тобто контент тихо ламався.
            if (in_array($casts[$key] ?? null, ['array', 'json', 'object', 'collection'], true)) {
                $decoded = $model->{$key};
                $out[$key] = $decoded instanceof \Illuminate\Support\Collection
                    ? $decoded->all()
                    : $decoded;

                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }

    private function media(Model $model): array
    {
        return $model->media
            ->map(fn ($m) => [
                'collection' => $m->collection_name,
                'file_name' => $m->file_name,
                'name' => $m->name,
                'order' => $m->order_column,
                // шлях відносно кореня диска media-library ("12/photo.jpg")
                'path' => $m->getPathRelativeToRoot(),
            ])
            ->values()
            ->all();
    }

    private function countMedia(array $payload): int
    {
        $count = count($payload['settings']['media'] ?? []);

        foreach ($payload['constructions'] as $construction) {
            $count += count($construction['media']);
            foreach ($construction['progress_entries'] as $entry) {
                $count += count($entry['media']);
            }
        }

        foreach ($payload['news'] as $news) {
            $count += count($news['media']);
        }

        return $count;
    }
}
