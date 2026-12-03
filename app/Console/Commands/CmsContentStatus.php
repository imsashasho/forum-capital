<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Відповідає на одне питання: чи безпечно зараз рестартувати контейнер
 * (FRESH_MIGRATIONS=1 стирає базу) без втрати того, що наповнили в адмінці?
 *
 * Показує дату останнього `cms:export` (поле exported_at у JSON) і дату
 * останнього запису в контентних таблицях (MAX(updated_at)), а вердикт
 * виносить за ЗМІСТОМ: знімає свіжий експорт у тимчасовий файл і звіряє з
 * дампом. Самі дати брехали б після кожного reseed — сідер оновлює
 * updated_at, хоча зміст той самий.
 *
 * entrypoint.sh тепер робить цей export автоматично перед кожним
 * migrate:fresh (див. docker/entrypoint.sh) — ця команда для ручної
 * перевірки "чи точно нічого не втрачу", коли хочеться впевненості
 * саме зараз (наприклад, перед деплоєм на прод).
 */
class CmsContentStatus extends Command
{
    protected $signature = 'cms:status';

    protected $description = 'Порівняти дату останнього cms:export з датою останніх змін у базі';

    private const TABLES = [
        'constructions',
        'construction_translations',
        'construction_progress_entries',
        'construction_progress_entry_translations',
        'news',
        'news_translations',
        'pages',
        'page_blocks',
        'page_block_translations',
        'contacts',
        'settings',
    ];

    public function handle(): int
    {
        $path = database_path('seeders/data/cms-content.json');

        if (! is_file($path)) {
            $this->error("Дампу ще немає: {$path}");
            $this->line('Запусти: php artisan cms:export');

            return self::FAILURE;
        }

        $data = json_decode((string) file_get_contents($path), true);
        $exportedAt = isset($data['exported_at']) ? Carbon::parse($data['exported_at']) : null;

        if (! $exportedAt) {
            $this->error('У дампі немає поля exported_at — файл пошкоджено чи створений вручну.');

            return self::FAILURE;
        }

        $lastChange = null;
        $changedTable = null;

        foreach (self::TABLES as $table) {
            // *_translations (construction_translations, news_translations…)
            // не мають своїх updated_at — timestamp веде батьківський запис.
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'updated_at')) {
                continue;
            }

            $max = DB::table($table)->max('updated_at');

            if ($max === null) {
                continue;
            }

            $max = Carbon::parse($max);

            if ($lastChange === null || $max->greaterThan($lastChange)) {
                $lastChange = $max;
                $changedTable = $table;
            }
        }

        $this->line('Дамп знято:        ' . $exportedAt->format('Y-m-d H:i:s') . ' (' . $exportedAt->diffForHumans() . ')');

        if ($lastChange === null) {
            $this->line('У базі порожньо — порівнювати нема з чим.');

            return self::SUCCESS;
        }

        $this->line('Останні зміни в БД: ' . $lastChange->format('Y-m-d H:i:s') . ' (' . $lastChange->diffForHumans() . '), таблиця ' . $changedTable);
        $this->newLine();

        $diff = $this->contentDiff($data);

        if ($diff !== []) {
            $this->warn('⚠ У базі є зміни, яких немає в дампі:');
            foreach ($diff as $line) {
                $this->warn('    ' . $line);
            }
            $this->warn('  Якщо зараз станеться migrate:fresh без експорту — вони пропадуть.');
            $this->line('  Запусти: php artisan cms:export');

            return self::FAILURE;
        }

        $this->info('✓ Зміст бази збігається з дампом.');
        if ($lastChange->greaterThan($exportedAt)) {
            $this->line('  (Дати в базі новіші — це перезалив сідер, зміст той самий.)');
        }
        $this->line('  Безпечно рестартувати / деплоїти.');

        return self::SUCCESS;
    }

    /**
     * @return list<string> Що саме відрізняється (порожньо — зміст однаковий).
     */
    private function contentDiff(array $dump): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cms-status-');

        try {
            Artisan::call('cms:export', ['--path' => $tmp]);
            $live = json_decode((string) file_get_contents($tmp), true) ?? [];
        } finally {
            @unlink($tmp);
        }

        unset($dump['exported_at'], $live['exported_at']);

        $lines = [];

        foreach (array_unique([...array_keys($dump), ...array_keys($live)]) as $section) {
            if (($dump[$section] ?? null) === ($live[$section] ?? null)) {
                continue;
            }

            $a = $dump[$section] ?? null;
            $b = $live[$section] ?? null;

            // Списки з slug (проєкти, новини, сторінки) — показуємо, які саме.
            if (is_array($a) && is_array($b) && array_is_list($a) && array_is_list($b)) {
                $key = fn (array $row) => $row['slug'] ?? $row['key'] ?? null;
                $aBySlug = collect($a)->filter(fn ($r) => is_array($r) && $key($r))->keyBy($key);
                $bBySlug = collect($b)->filter(fn ($r) => is_array($r) && $key($r))->keyBy($key);

                if ($aBySlug->isNotEmpty() || $bBySlug->isNotEmpty()) {
                    $changed = $bBySlug->keys()->merge($aBySlug->keys())->unique()
                        ->filter(fn ($k) => ($aBySlug[$k] ?? null) !== ($bBySlug[$k] ?? null))
                        ->values();

                    if ($changed->isNotEmpty()) {
                        $lines[] = "{$section}: " . $changed->implode(', ');

                        continue;
                    }
                }
            }

            $lines[] = $section;
        }

        return $lines;
    }
}
