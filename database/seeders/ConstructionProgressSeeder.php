<?php

namespace Database\Seeders;

use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\Constructions\Models\Construction;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Seeder;

class ConstructionProgressSeeder extends Seeder
{
    public function run(): void
    {
        $construction = Construction::query()->where('slug', 'biography')->first();

        if (! $construction) {
            return;
        }

        $entries = [
            [
                'entry_date' => '2026-07-24',
                'position' => 1,
                'image' => 'assets/images/projects/biography/construction/progress-1.jpg',
                'translations' => [
                    'uk' => [
                        'title' => 'Хід будівництва ЖК Biography у липні 2026',
                        'heading' => '19 Серпня 2026 р.',
                        'intro' => 'На сьогодні вже введені в експлуатацію, приймають гостей та приносять власникам пасивний дохід перші два будинки апарт-готелю.',
                        'list_title' => 'Зараз тривають роботи над зведенням третього будинку:',
                        'list' => [
                            ['row_text' => 'Монолітний каркас вже залили на 80 відсотків.'],
                            ['row_text' => 'Зовнішні стіни виконали на 50%.'],
                            ['row_text' => 'Внутрішні стіни та перегородки влаштували на 15%.'],
                            ['row_text' => 'Сходові марші та майданчики залиті до рівня восьмого поверху.'],
                            ['row_text' => 'В будинку розпочали влаштування металопластикових вікон.'],
                        ],
                        'outro' => 'Завдяки злагодженій та організованій роботі будівництво йде швидкими темпами, графік запланованих будівельних робіт суттєво випереджено.',
                    ],
                    'en' => [
                        'title' => 'Biography construction progress, July 2026',
                        'heading' => 'August 19, 2026',
                        'intro' => 'The first two buildings of the apart-hotel have already been commissioned, are welcoming guests and generating passive income for their owners.',
                        'list_title' => 'Work is now underway on the third building:',
                        'list' => [
                            ['row_text' => 'The monolithic frame is now 80 percent poured.'],
                            ['row_text' => 'Exterior walls are 50% complete.'],
                            ['row_text' => 'Interior walls and partitions are 15% complete.'],
                            ['row_text' => 'Stair flights and landings are poured up to the eighth floor.'],
                            ['row_text' => 'Installation of PVC windows has begun.'],
                        ],
                        'outro' => 'Thanks to well-coordinated and organised work, construction is progressing at a fast pace, significantly ahead of the planned schedule.',
                    ],
                ],
            ],
            [
                'entry_date' => '2026-06-20',
                'position' => 2,
                'image' => 'assets/images/projects/biography/construction/progress-2.jpg',
                'translations' => [
                    'uk' => [
                        'title' => 'Хід будівництва ЖК Biography у червні 2026',
                        'heading' => '20 Червня 2026 р.',
                        'intro' => 'Роботи на будівельному майданчику ЖК Biography просуваються за графіком.',
                        'outro' => 'Будівництво триває в плановому режимі.',
                    ],
                    'en' => [
                        'title' => 'Biography construction progress, June 2026',
                        'heading' => 'June 20, 2026',
                        'intro' => 'Work on the Biography construction site is progressing according to schedule.',
                        'outro' => 'Construction continues as planned.',
                    ],
                ],
            ],
            [
                'entry_date' => '2026-05-18',
                'position' => 3,
                'image' => 'assets/images/projects/biography/construction/progress-3.jpg',
                'translations' => [
                    'uk' => [
                        'title' => 'Хід будівництва ЖК Biography у травні 2026',
                        'heading' => '18 Травня 2026 р.',
                        'intro' => 'Початок активної фази будівельних робіт третього будинку ЖК Biography.',
                        'outro' => 'Дякуємо за увагу до нашого проєкту.',
                    ],
                    'en' => [
                        'title' => 'Biography construction progress, May 2026',
                        'heading' => 'May 18, 2026',
                        'intro' => 'Start of the active construction phase for the third building of Biography residential complex.',
                        'outro' => 'Thank you for your interest in our project.',
                    ],
                ],
            ],

        ];

        foreach ($entries as $entryData) {
            $entry = ConstructionProgressEntry::query()->updateOrCreate(
                [
                    'construction_id' => $construction->id,
                    'entry_date' => $entryData['entry_date'],
                ],
                [
                    'status' => ContentStatus::Published->value,
                    'position' => $entryData['position'],
                ]
            );

            foreach ($entryData['translations'] as $locale => $translation) {
                $entry->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => $translation['title'],
                        'heading' => $translation['heading'] ?? null,
                        'intro' => $translation['intro'] ?? null,
                        'list_title' => $translation['list_title'] ?? null,
                        'list' => $translation['list'] ?? null,
                        'outro' => $translation['outro'] ?? null,
                    ]
                );
            }

            try {
                $entry->clearMediaCollection(MediaCollections::CONSTRUCTION_PROGRESS_IMAGE);
                $this->attachMediaIfExists($entry, $entryData['image'], MediaCollections::CONSTRUCTION_PROGRESS_IMAGE);
            } catch (\Throwable) {
                continue;
            }
        }
    }

    protected function attachMediaIfExists(ConstructionProgressEntry $entry, string $relativePath, string $collection): void
    {
        $path = public_path($relativePath);
        if (! is_file($path)) {
            return;
        }

        try {
            $entry
                ->addMedia($path)
                ->preservingOriginal()
                ->toMediaCollection($collection);
        } catch (\Throwable) {
            return;
        }
    }
}
