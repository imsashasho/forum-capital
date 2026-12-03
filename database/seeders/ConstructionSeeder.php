<?php

namespace Database\Seeders;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Shared\Enums\ContentStatus;
use Illuminate\Database\Seeder;

/**
 * Скелет шести проєктів Forum Capital: slug, стадія, ціна, порядок і назва —
 * тобто той мінімум, за яким запис можна знайти й показати у списку.
 *
 * Увесь змістовий контент (слоган, опис, інфраструктура, показники, технічні
 * характеристики, умови придбання, координати, медіа) наповнює
 * RealProjectDataSeeder, який у DatabaseSeeder іде одразу після цього сідера.
 */
class ConstructionSeeder extends Seeder
{
    public function run(): void
    {
        $projects = [
            ['slug' => 'luxberry', 'position' => 1, 'stage' => 'building', 'price_from' => 57429, 'uk' => 'ЖК Luxberry Lakes & Forest', 'en' => 'Luxberry Lakes & Forest'],
            ['slug' => 'biography', 'position' => 2, 'stage' => 'building', 'price_from' => 60396, 'uk' => 'ЖК Biography', 'en' => 'Biography'],
            ['slug' => 'kakhovska', 'position' => 3, 'stage' => 'built', 'price_from' => null, 'uk' => 'ЖК Каховська', 'en' => 'Kakhovska'],
            ['slug' => 'shumskoho', 'position' => 4, 'stage' => 'built', 'price_from' => null, 'uk' => 'ЖК Ю. Шумського', 'en' => 'Yu. Shumskoho'],
            ['slug' => 'willbe', 'position' => 5, 'stage' => 'planned', 'price_from' => 59523, 'uk' => 'ЖК Willbe Green Residence', 'en' => 'Willbe Green Residence'],
            ['slug' => 'underhills', 'position' => 6, 'stage' => 'planned', 'price_from' => null, 'uk' => 'ЖК UnderHills Lake Residence', 'en' => 'UnderHills Lake Residence'],
        ];

        foreach ($projects as $project) {
            $construction = Construction::query()->updateOrCreate(
                ['slug' => $project['slug']],
                [
                    'status' => ContentStatus::Published->value,
                    'position' => $project['position'],
                    'stage' => $project['stage'],
                    'price_from' => $project['price_from'],
                    'report_date' => now()->toDateString(),
                ]
            );

            foreach (['uk', 'en'] as $locale) {
                $construction->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => $project[$locale],
                        'seo_title' => $project[$locale],
                        'robots' => 'index,follow',
                    ]
                );
            }
        }

        // Прибираємо залишки шаблонних проєктів "Vdoma" від попереднього сідингу.
        Construction::query()
            ->whereIn('slug', ['progress-january-2026', 'progress-february-2026', 'progress-march-2026'])
            ->delete();
    }
}
