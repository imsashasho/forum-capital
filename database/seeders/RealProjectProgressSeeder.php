<?php

namespace Database\Seeders;

use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\ConstructionProgress\Models\ConstructionProgressEntryTranslation;
use App\Modules\Constructions\Models\Construction;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Seeder;

/**
 * Реальні дати й фото «Ходу будівництва» з forum-capital.ua — лише для
 * проєктів, де на сайті дати ВБУДОВАНІ в імена файлів фото (Luxberry,
 * Каховська). Willbe/UnderHills/Ю.Шумського тут немає: або дат нема
 * (Willbe — фото пронумеровані wllbe-1..7 без дат), або секції ходу
 * будівництва на сторінці взагалі нема (готові/ще не розпочаті проєкти).
 *
 * Один запис — один МІСЯЦЬ: кілька фото з тим самим роком+місяцем на сайті
 * (group_progress.py) об'єднані сюди в один запис із кількома фото замість
 * окремого запису на кожен день. entry_date — дата останнього (найсвіжішого)
 * фото цього місяця.
 *
 * heading/intro/outro — навмисно ЗАГАЛЬНИЙ текст-заповнювач (на живому сайті
 * для цих фото не було жодного тексту взагалі, тож вигадувати конкретику на
 * кшталт «залито N% фундаменту» не варто — це виглядало б як реальний звіт,
 * яким не є). Ротація з group_progress.py::HEADINGS/INTROS/OUTROS, щоб
 * записи підряд не читались як дослівна копія. Замінити на реальні тексти
 * бажано при першій нагоді.
 *
 * Ідемпотентний: пошук існуючого запису через whereDate() (не
 * updateOrCreate(['entry_date'=>...]) — entry_date має cast 'date' і
 * зберігається як повний datetime, голий рядок з ним не збігається),
 * медіа-колекція перед довкладенням очищається — типово 2+ фото на запис.
 */
class RealProjectProgressSeeder extends Seeder
{
    public function run(): void
    {
        $byProject = [
            'luxberry' => [
                [
                'entry_date' => '2021-01-17',
                'images' => [
                    'assets/images/projects/luxberry/progress/2021-01-17.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2021-06-18',
                'images' => [
                    'assets/images/projects/luxberry/progress/2021-06-18.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2021-07-19',
                'images' => [
                    'assets/images/projects/luxberry/progress/2021-07-19.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2021-08-16',
                'images' => [
                    'assets/images/projects/luxberry/progress/2021-08-16.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2021-10-21',
                'images' => [
                    'assets/images/projects/luxberry/progress/2021-10-21.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2021-11-18',
                'images' => [
                    'assets/images/projects/luxberry/progress/2021-11-18.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2021-12-17',
                'images' => [
                    'assets/images/projects/luxberry/progress/2021-12-17.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2022-01-21',
                'images' => [
                    'assets/images/projects/luxberry/progress/2022-01-21.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2022-02-18',
                'images' => [
                    'assets/images/projects/luxberry/progress/2022-02-18.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2023-04-13',
                'images' => [
                    'assets/images/projects/luxberry/progress/2023-04-13.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2023-09-06',
                'images' => [
                    'assets/images/projects/luxberry/progress/2023-09-06.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2023-12-05',
                'images' => [
                    'assets/images/projects/luxberry/progress/2023-12-01.webp',
                    'assets/images/projects/luxberry/progress/2023-12-02.webp',
                    'assets/images/projects/luxberry/progress/2023-12-03.webp',
                    'assets/images/projects/luxberry/progress/2023-12-04.webp',
                    'assets/images/projects/luxberry/progress/2023-12-05.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
            ],
            'kakhovska' => [
                [
                'entry_date' => '2018-01-22',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-01-18.webp',
                    'assets/images/projects/kakhovska/progress/2018-01-22.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2018-02-23',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-02-23.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2018-03-21',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-03-16.webp',
                    'assets/images/projects/kakhovska/progress/2018-03-21.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2018-05-23',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-05-02.webp',
                    'assets/images/projects/kakhovska/progress/2018-05-23.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2018-06-15',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-06-15.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2018-07-14',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-07-14.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2018-08-12',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-08-12.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2018-09-14',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2018-09-14.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2019-01-15',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-01-15.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2019-04-05',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-04-05.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2019-05-16',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-05-16.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2019-06-01',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-06-01.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2019-08-19',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-08-15.webp',
                    'assets/images/projects/kakhovska/progress/2019-08-19.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2019-09-19',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-09-19.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2019-10-05',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-10-05.webp',
                ],
                'heading' => 'Хід будівництва: черговий звіт',
                'intro' => 'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
                [
                'entry_date' => '2019-11-16',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2019-11-16.webp',
                ],
                'heading' => 'Будівельні роботи тривають',
                'intro' => 'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.',
                'outro' => 'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.',
            ],
                [
                'entry_date' => '2020-01-25',
                'images' => [
                    'assets/images/projects/kakhovska/progress/2020-01-15.webp',
                    'assets/images/projects/kakhovska/progress/2020-01-20.webp',
                    'assets/images/projects/kakhovska/progress/2020-01-25.webp',
                ],
                'heading' => 'Черговий етап будівництва',
                'intro' => 'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.',
                'outro' => 'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.',
            ],
            ],
        ];

        foreach ($byProject as $slug => $entries) {
            $construction = Construction::query()->where('slug', $slug)->first();
            if (! $construction) {
                $this->command?->warn("RealProjectProgressSeeder: '{$slug}' не знайдено, пропуск.");
                continue;
            }

            // Цей сідер — єдине джерело правди для прогресу цих проєктів:
            // видаляємо все наявне й відтворюємо заново з поточного
            // згрупованого списку. Без цього старі денні записи (до
            // групування по місяцях) лишались би сиротами поруч із новими
            // місячними — напр. грудень 2023 раніше був 5 окремими записами
            // (01..05 числа), тепер один на 05-те, і 01..04 нікуди не діти
            // без явного видалення. Медіа/переклади підуть каскадом
            // (foreign key cascadeOnDelete + Spatie сам чистить файли при
            // видаленні моделі).
            ConstructionProgressEntry::query()->where('construction_id', $construction->id)->delete();

            foreach ($entries as $i => $data) {
                $entry = new ConstructionProgressEntry([
                    'construction_id' => $construction->id,
                    'entry_date' => $data['entry_date'],
                ]);
                $entry->status = ContentStatus::Published->value;
                $entry->position = $i;
                $entry->save();

                $carbonDate = \Illuminate\Support\Carbon::parse($data['entry_date']);
                $monthLabelUk = $carbonDate->locale('uk')->translatedFormat('F Y');
                $monthLabelEn = $carbonDate->locale('en')->translatedFormat('F Y');

                $headingsEn = [
                    'Будівельні роботи тривають' => 'Construction works ongoing',
                    'Черговий етап будівництва' => 'Next stage of construction',
                    'Хід будівництва: черговий звіт' => 'Construction progress report',
                ];

                $introsEn = [
                    'Будівництво комплексу триває відповідно до затвердженого графіка. Пропонуємо фотозвіт із будівельного майданчика за цей період.' => 'Construction of the complex continues according to the approved schedule. Here is a photo report from the construction site for this period.',
                    'Ділимось черговими фотографіями з ходу будівництва — роботи на майданчику тривають у плановому режимі.' => 'Sharing regular photos of the construction progress — work on site continues as planned.',
                    'Черговий фотозвіт із будівельного майданчика: роботи продовжуються згідно з графіком реалізації проєкту.' => 'Another photo report from the construction site: work continues according to the project implementation schedule.',
                ];

                $outrosEn = [
                    'Слідкуйте за оновленнями — ми регулярно публікуємо нові фотозвіти з будівельного майданчика.' => 'Stay tuned for updates — we regularly publish new photo reports from the construction site.',
                    'Дякуємо за інтерес до проєкту! Наступний фотозвіт — вже незабаром.' => 'Thank you for your interest in the project! The next photo report is coming soon.',
                ];

                $ukTitle = trim(($construction->translation('uk')?->title ?? $construction->slug) . " — хід будівництва, {$monthLabelUk}");
                $enTitle = trim(($construction->translation('en')?->title ?? $construction->translation('uk')?->title ?? $construction->slug) . " — construction progress, {$monthLabelEn}");

                ConstructionProgressEntryTranslation::query()->updateOrCreate(
                    ['entry_id' => $entry->id, 'locale' => 'uk'],
                    [
                        'title' => $ukTitle,
                        'heading' => $data['heading'],
                        'intro' => $data['intro'],
                        'outro' => $data['outro'],
                    ]
                );

                ConstructionProgressEntryTranslation::query()->updateOrCreate(
                    ['entry_id' => $entry->id, 'locale' => 'en'],
                    [
                        'title' => $enTitle,
                        'heading' => $headingsEn[$data['heading']] ?? $data['heading'],
                        'intro' => $introsEn[$data['intro']] ?? $data['intro'],
                        'outro' => $outrosEn[$data['outro']] ?? $data['outro'],
                    ]
                );

                // Колекція вже не single_file (кілька фото на місяць) —
                // чистимо перед повторним довкладенням, інакше повторний
                // db:seed дублював би фото всередині того самого запису.
                $entry->clearMediaCollection(MediaCollections::CONSTRUCTION_PROGRESS_IMAGE);
                foreach ($data['images'] as $relativePath) {
                    $this->attachMediaIfExists($entry, $relativePath, MediaCollections::CONSTRUCTION_PROGRESS_IMAGE);
                }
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
            $entry->addMedia($path)->preservingOriginal()->toMediaCollection($collection);
        } catch (\Throwable $e) {
            return;
        }
    }
}
