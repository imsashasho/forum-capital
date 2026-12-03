<?php

namespace Database\Seeders;

use App\Modules\Constructions\Models\Construction;
use App\Modules\News\Models\News;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Seeder;

/**
 * Перелік актуальних новин для сайту (джерело — контент-документ клієнта,
 * розділ «ПЕРЕЛІК АКТУАЛЬНИХ НОВИН ДЛЯ САЙТУ», по хронології від старіших
 * до новіших).
 *
 * Три останні анонси (раннє бронювання / відділ продажів / старт продажів)
 * описують події, які ще не відбулися — усі звіти про хід будівництва
 * станом на серпень 2026 закінчуються фразою «щоб не пропустити офіційний
 * старт продажів». Тому вони заходять як чернетки: текст готовий, публікує
 * клієнт у момент події.
 */
class NewsSeeder extends Seeder
{
    public function run(): void
    {
        $luxberry = Construction::query()->where('slug', 'luxberry')->first();
        $biography = Construction::query()->where('slug', 'biography')->first();

        $items = [
            $this->luxberryMay2024($luxberry?->id),
            $this->luxberryDecember2025($luxberry?->id),
            $this->biographyAnnouncement($biography?->id),
            $this->biographyMay2026($biography?->id),
            $this->biographyJuly2026($biography?->id),
            $this->biographyAugust2026($biography?->id),
            $this->biographyEarlyBooking($biography?->id),
            $this->biographySalesOffice($biography?->id),
            $this->biographySalesStart($biography?->id),
        ];

        foreach ($items as $item) {
            $news = News::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'status' => $item['status'],
                    'position' => $item['position'],
                    'published_at' => $item['published_at'],
                    'construction_id' => $item['construction_id'],
                ]
            );

            foreach ($item['translations'] as $locale => $translation) {
                $news->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => $translation['title'],
                        'excerpt' => $translation['excerpt'],
                        'content' => $translation['content'],
                        'seo_title' => $translation['title'],
                        'seo_description' => $translation['excerpt'],
                        'canonical' => null,
                        'robots' => 'index,follow',
                    ]
                );
            }

            try {
                $news->clearMediaCollection(MediaCollections::NEWS_THUMBNAIL);
                $news->clearMediaCollection(MediaCollections::NEWS_GALLERY);

                $this->attachMediaIfExists($news, $item['thumbnail'], MediaCollections::NEWS_THUMBNAIL);

                foreach ($item['gallery'] ?? [] as $galleryPath) {
                    $this->attachMediaIfExists($news, $galleryPath, MediaCollections::NEWS_GALLERY);
                }
            } catch (\Throwable) {
                continue;
            }
        }

        // Прибираємо статті попереднього наповнення, яких немає у фінальному
        // переліку клієнта: шаблонні «Vdoma» та дві тимчасові про Luxberry.
        News::query()
            ->whereIn('slug', [
                'start-sales-vdoma',
                'completed-monolith-section-a',
                'new-showroom-opened',
                'rozstrochka-luxberry',
                'infrastruktura-luxberry',
                'progress-biography-july-2026',
            ])
            ->delete();
    }

    protected function luxberryMay2024(?int $constructionId): array
    {
        return [
            'slug' => 'hid-budivnycztva-luxberry-traven-2024',
            'position' => 1,
            'status' => ContentStatus::Published->value,
            'published_at' => '2024-05-17 10:00:00',
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/luxberry/progress/2023-12-01.webp',
            'gallery' => [
                'assets/images/projects/luxberry/progress/2023-12-02.webp',
                'assets/images/projects/luxberry/progress/2023-12-03.webp',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'Хід будівництва ЖК Luxberry Lakes & Forest в травні 2024',
                    'excerpt' => 'Станом на травень 2024 року клубний комплекс бізнес-класу Luxberry Lakes & Forest готовий на 70%.',
                    'content' => '<p>Актуальний звіт про хід будівництва клубного ЖК бізнес-класу Luxberry lakes &amp; forest, що знаходиться в містечку Козин, Конча-Заспа.</p>'
                        . '<p>Комплекс включає два чотириповерхових будинки, а також великий громадський кластер з внутрішньою інфраструктурою для мешканців. На перших поверхах будинків розташовані двоповерхові сітіхауси з гаражем, майстернею та індивідуальним входом через особисту терасу, а на останніх поверхах є кухні з додатковим природним верхнім світлом.</p>'
                        . '<p>Житловий комплекс активно будується, і станом на травень 2024 року готовий на 70%. Монолітний каркас та зовнішні стіни будинку №1 повністю готові. Внутрішні стіни та перегородки виконані на 80%. Також на 80% змонтовані вікна Rehau «Synego» з теплим профілем шириною 80 мм. Внутрішня дощова каналізація готова на 80%. Покрівлю виконано на 75%. Зараз тривають роботи з улаштування вентильованого навісного фасаду, який готовий на 60%.</p>'
                        . '<p>У будинку №2 монолітний каркас, зовнішні та внутрішні стіни, перегородки та роботи зі встановлення вікон Rehau «Synego» з теплим профілем шириною 80 мм завершені повністю. Внутрішні стіни та перегородки готові на 80%. Покрівлю виконано на 85%. Монтаж вентильованого навісного фасаду виконано на 10%.</p>'
                        . '<p>Тривають роботи з прокладання зовнішніх інженерних мереж:</p>'
                        . '<ul><li>газопостачання виконане на 100%</li><li>побутова каналізація К1 на 70%</li><li>електропостачання на 10%</li></ul>'
                        . '<p>Монолітний каркас будівлі громадського кластеру готовий повністю, тривають роботи з улаштування зовнішніх та внутрішніх стін і перегородок. На покрівлі кластеру будуть спортивний та ігровий майданчики, простір для танців, занять йогою та літній кінотеатр. Також тут передбачені комерційні приміщення для ведення бізнесу.</p>'
                        . '<p>Внутрішня територія комплексу буде повністю вільною від автомобілів та перебуватиме під цілодобовою охороною. Для власників автомобілів передбачений підземний паркінг на 116 місць з зарядними станціями для електромобілів, а також 23 індивідуальні гаражі для сітіхаусів. Передбачена велопарковка на території ЖК.</p>'
                        . '<p>Luxberry lakes &amp; forest — новий ідеальний формат заміського життя.</p>',
                ],
                'en' => [
                    'title' => 'Construction progress at Luxberry Lakes & Forest in May 2024',
                    'excerpt' => 'As of May 2024, the Luxberry Lakes & Forest business-class club complex is 70% complete.',
                    'content' => '<p>A current report on the construction of the Luxberry Lakes &amp; Forest business-class club complex in Kozyn, Koncha-Zaspa.</p>'
                        . '<p>The complex comprises two four-storey buildings and a large public cluster with internal infrastructure for residents. The ground floors house two-level townhouses with a garage, a workshop and a private entrance through their own terrace, while the top floors feature kitchens with additional natural overhead light.</p>'
                        . '<p>Construction is progressing actively and, as of May 2024, the complex is 70% complete. The monolithic frame and exterior walls of Building 1 are fully finished. Interior walls and partitions are 80% complete. Rehau "Synego" windows with a warm 80 mm profile are 80% installed. The internal storm drainage is 80% complete, and the roof is 75% done. Work is currently under way on the ventilated curtain facade, which is 60% complete.</p>'
                        . '<p>In Building 2, the monolithic frame, exterior and interior walls, partitions and the installation of Rehau "Synego" windows with a warm 80 mm profile are fully complete. Interior walls and partitions are 80% done. The roof is 85% complete. Installation of the ventilated curtain facade is 10% complete.</p>'
                        . '<p>Work on external utility networks is ongoing:</p>'
                        . '<ul><li>gas supply — 100% complete</li><li>household sewerage K1 — 70%</li><li>power supply — 10%</li></ul>'
                        . '<p>The monolithic frame of the public cluster is fully complete, with work under way on exterior and interior walls and partitions. The cluster roof will host sports and play areas, a space for dance and yoga, and a summer cinema. Commercial premises for business are also provided here.</p>'
                        . '<p>The grounds will be entirely car-free and under round-the-clock security. Car owners are provided with an underground car park for 116 vehicles with EV charging stations, plus 23 private garages for the townhouses. Bicycle parking is provided on the grounds.</p>'
                        . '<p>Luxberry Lakes &amp; Forest — a new, ideal format of suburban living.</p>',
                ],
            ],
        ];
    }

    protected function luxberryDecember2025(?int $constructionId): array
    {
        return [
            'slug' => 'hid-budivnycztva-luxberry-gruden-2025',
            'position' => 2,
            'status' => ContentStatus::Published->value,
            'published_at' => '2025-12-18 10:00:00',
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/luxberry/progress/2023-12-04.webp',
            'gallery' => [
                'assets/images/projects/luxberry/progress/2023-12-05.webp',
                'assets/images/projects/luxberry/progress/2023-09-06.webp',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'Хід будівництва ЖК Luxberry Lakes & Forest в грудні 2025 року',
                    'excerpt' => 'Станом на грудень 2025 року клубний житловий комплекс Luxberry Lakes & Forest готовий на 75%.',
                    'content' => '<p>Актуальний звіт про хід будівництва клубного житлового комплексу бізнес-класу Luxberry lakes &amp; forest, розташованого в смт. Козин, у престижному районі Конча-Заспа.</p>'
                        . '<p>Проєкт складається з двох чотириповерхових житлових будинків, а також окремого громадського кластеру з внутрішньою інфраструктурою для мешканців. На перших поверхах будинків передбачені двоповерхові сітіхауси з гаражем, майстернею та власним входом через приватну терасу. Верхні поверхи вирізняються плануваннями з кухнями, наповненими додатковим природним світлом.</p>'
                        . '<p>Житловий комплекс активно будується, і станом на грудень 2025 року готовий на 75%.</p>'
                        . '<h3>Перший будинок (секції №1.1 – №1.6)</h3>'
                        . '<p>У 1-му будинку завершено основні підготовчі та конструктивні етапи будівництва. Монолітний каркас, сходові марші, зовнішні стіни та покрівля виконані на 100%. Наразі тривають роботи з влаштування внутрішніх стін та перегородок.</p>'
                        . '<p>Готовність становить:</p>'
                        . '<ul><li>секції №1.1 та №1.5 — 90%</li><li>секції №1.2, №1.3, №1.4 та №1.6 — 80%</li></ul>'
                        . '<p>Паралельно ведуться роботи з встановлення вікон та балконних дверей. У секціях №1.1–1.3 ці роботи виконані на 100%, у секціях №1.4–1.6 — на 95%.</p>'
                        . '<p>Також виконуються фасадні роботи. Утеплення фасаду 1-го будинку здійснено на 60–80% залежно від секції:</p>'
                        . '<ul><li>секції №1.1 – 1.3 — готовність 60–80%</li><li>секції №1.4 – 1.6 — готовність 60%</li></ul>'
                        . '<p>Тривають роботи з влаштування навісного фасаду з боку внутрішнього двору.</p>'
                        . '<h3>Другий будинок (секції №2.1 – №2.3)</h3>'
                        . '<p>У 2-му будинку завершено основні конструктивні етапи будівництва. Монолітний каркас, сходові марші, зовнішні стіни та покрівля виконані на 100%. Встановлення вікон та балконних дверей також завершено повністю. Внутрішні стіни та перегородки виконані на 90%. Фасадні роботи перебувають на фінальній стадії — утеплення фасаду виконано на 80%.</p>'
                        . '<h3>Громадський кластер</h3>'
                        . '<p>У громадському кластері завершено основні конструктивні роботи. Монолітний каркас, сходові марші та зовнішні стіни виконані на 100%. Наразі тривають роботи з влаштування внутрішніх стін та перегородок — готовність становить 80%. Також тривають роботи з влаштування покрівлі, поточний рівень готовності — 50%.</p>'
                        . '<p>На покрівлі кластеру знаходяться спортивний та ігровий майданчики, простір для танців, занять йогою та літній кінотеатр. Також тут передбачені комерційні приміщення для ведення бізнесу.</p>'
                        . '<p>Тривають роботи з прокладання зовнішніх інженерних мереж:</p>'
                        . '<ul><li>газопостачання — виконано на 100%;</li><li>побутова каналізація К1 — 70%;</li><li>електропостачання — 10%.</li></ul>'
                        . '<p>Внутрішня територія комплексу буде повністю вільною від автомобілів та перебуватиме під цілодобовою охороною. Для власників автомобілів передбачений підземний паркінг на 116 місць з зарядними станціями для електромобілів, а також 23 індивідуальні гаражі у сітіхаусах. На території ЖК також передбачена велопарковка.</p>'
                        . '<p>Luxberry lakes &amp; forest — новий формат заміського життя в екологічно чистому Козині.</p>',
                ],
                'en' => [
                    'title' => 'Construction progress at Luxberry Lakes & Forest in December 2025',
                    'excerpt' => 'As of December 2025, the Luxberry Lakes & Forest club residential complex is 75% complete.',
                    'content' => '<p>A current report on the construction of the Luxberry Lakes &amp; Forest business-class club residential complex in Kozyn, in the prestigious Koncha-Zaspa area.</p>'
                        . '<p>The project consists of two four-storey residential buildings and a separate public cluster with internal infrastructure for residents. The ground floors house two-level townhouses with a garage, a workshop and their own entrance through a private terrace. The upper floors stand out for layouts with kitchens filled with additional natural light.</p>'
                        . '<p>Construction is progressing actively and, as of December 2025, the complex is 75% complete.</p>'
                        . '<h3>Building 1 (sections 1.1 – 1.6)</h3>'
                        . '<p>The main preparatory and structural stages are complete in Building 1. The monolithic frame, stair flights, exterior walls and roof are 100% finished. Work is currently under way on interior walls and partitions.</p>'
                        . '<p>Completion levels:</p>'
                        . '<ul><li>sections 1.1 and 1.5 — 90%</li><li>sections 1.2, 1.3, 1.4 and 1.6 — 80%</li></ul>'
                        . '<p>Window and balcony door installation is running in parallel. In sections 1.1–1.3 this work is 100% complete, and in sections 1.4–1.6 it is 95% complete.</p>'
                        . '<p>Facade work is also under way. Facade insulation on Building 1 is 60–80% complete depending on the section:</p>'
                        . '<ul><li>sections 1.1 – 1.3 — 60–80% complete</li><li>sections 1.4 – 1.6 — 60% complete</li></ul>'
                        . '<p>Work continues on the curtain facade facing the inner courtyard.</p>'
                        . '<h3>Building 2 (sections 2.1 – 2.3)</h3>'
                        . '<p>The main structural stages are complete in Building 2. The monolithic frame, stair flights, exterior walls and roof are 100% finished. Window and balcony door installation is also fully complete. Interior walls and partitions are 90% done. Facade work is in its final stage — facade insulation is 80% complete.</p>'
                        . '<h3>Public cluster</h3>'
                        . '<p>The main structural work in the public cluster is complete. The monolithic frame, stair flights and exterior walls are 100% finished. Work is currently under way on interior walls and partitions — 80% complete. Roofing work is also ongoing, currently at 50%.</p>'
                        . '<p>The cluster roof hosts sports and play areas, a space for dance and yoga, and a summer cinema. Commercial premises for business are also provided here.</p>'
                        . '<p>Work on external utility networks is ongoing:</p>'
                        . '<ul><li>gas supply — 100% complete;</li><li>household sewerage K1 — 70%;</li><li>power supply — 10%.</li></ul>'
                        . '<p>The grounds will be entirely car-free and under round-the-clock security. Car owners are provided with an underground car park for 116 vehicles with EV charging stations, plus 23 private garages in the townhouses. Bicycle parking is also provided on the grounds.</p>'
                        . '<p>Luxberry Lakes &amp; Forest — a new format of suburban living in ecologically clean Kozyn.</p>',
                ],
            ],
        ];
    }

    protected function biographyAnnouncement(?int $constructionId): array
    {
        return [
            'slug' => 'biography-novyj-zhytlovyj-kompleks-biznes-klasu',
            'position' => 3,
            'status' => ContentStatus::Published->value,
            'published_at' => '2026-05-07 10:00:00',
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/news/biography-article.jpg',
            'gallery' => [
                'assets/images/projects/biography/gallery/photo-1.jpg',
                'assets/images/projects/biography/gallery/photo-2.jpg',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'Biography — новий житловий комплекс бізнес-класу з елементами преміум у Києві',
                    'excerpt' => 'Розпочинаємо роботу над новим проєктом — житловим комплексом бізнес-класу з елементами преміум Biography у центрі Києва.',
                    'content' => '<p>Раді повідомити про початок робіт над новим проєктом — житловим комплексом бізнес-класу з елементами преміум Biography.</p>'
                        . '<p>Житловий комплекс будується у центральній частині Києва по вулиці Мокра, 14-А, поруч із Соломʼянським парком та діловим центром столиці, де є зручна транспортна розвʼязка та швидкий доступ до ключових точок міста.</p>'
                        . '<p>Це сучасний житловий простір, у якому поєднані комфорт, функціональність та продумана інфраструктура для життя:</p>'
                        . '<ul>'
                        . '<li>Житловий будинок та клубна секція з апартаментами.</li>'
                        . '<li>Стилобатна частина з комерційними приміщеннями та внутрішньою інфраструктурою для резидентів комплексу.</li>'
                        . '<li>Закритий внутрішній двір на стилобаті з концепцією «двір без автівок» — повністю безпечний і затишний простір під охороною.</li>'
                        . '<li>Підземний паркінг зі співвідношенням кількості квартир до машиномісць 1:1.</li>'
                        . '<li>Надійне автономне підземне укриття для Вашої повної безпеки.</li>'
                        . '</ul>'
                        . '<p>Слідкуйте за новинами, щоб не пропустити офіційний старт продажів!</p>',
                ],
                'en' => [
                    'title' => 'Biography — a new business-class residential complex with premium elements in Kyiv',
                    'excerpt' => 'We are starting work on a new project — Biography, a business-class residential complex with premium elements in central Kyiv.',
                    'content' => '<p>We are glad to announce the start of work on a new project — Biography, a business-class residential complex with premium elements.</p>'
                        . '<p>The complex is being built in the central part of Kyiv at 14-A Mokra St, next to Solomianskyi Park and the capital\'s business centre, with convenient transport links and quick access to key points of the city.</p>'
                        . '<p>This is a modern residential space combining comfort, functionality and well-planned infrastructure for living:</p>'
                        . '<ul>'
                        . '<li>A residential building and a club section with apart-suites.</li>'
                        . '<li>A podium level with commercial premises and internal infrastructure for the complex\'s residents.</li>'
                        . '<li>A closed inner courtyard on the podium built around a courtyard-without-cars concept — a completely safe and cosy space under security.</li>'
                        . '<li>An underground car park with a 1:1 ratio of apartments to parking spaces.</li>'
                        . '<li>A reliable autonomous underground shelter for your complete safety.</li>'
                        . '</ul>'
                        . '<p>Follow our news so you do not miss the official start of sales!</p>',
                ],
            ],
        ];
    }

    protected function biographyMay2026(?int $constructionId): array
    {
        return [
            'slug' => 'hid-budivnycztva-zhk-biography-u-travni-2026',
            'position' => 4,
            'status' => ContentStatus::Published->value,
            'published_at' => '2026-06-10 10:00:00',
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/biography/construction/progress-1.jpg',
            'gallery' => [],
            'translations' => [
                'uk' => [
                    'title' => 'Хід будівництва ЖК Biography у травні 2026',
                    'excerpt' => 'У ЖК Biography триває підготовчий етап будівництва: виконується улаштування пальового шпунтового огородження котловану.',
                    'content' => '<p>У новому житловому комплексі бізнес-класу Biography, який зводиться в Соломʼянському районі міста Києва на вулиці Мокрій (колишня Кудряшова), 14-А, триває підготовчий етап будівництва.</p>'
                        . '<p>Наразі будівельники виконують улаштування пальового шпунтового огородження котловану. Паралельно з цим розпочато підготовку до проведення сучасних інженерних мереж, які забезпечать безперебійне життєзабезпечення майбутнього комплексу.</p>'
                        . '<p>ЖК Biography – це новий житловий проєкт компанії Forum Capital, який включає житловий будинок та окрему 4-поверхову будівлю громадського призначення, двоповерхову стилобатну частину для комерційних приміщень та багаторівневий паркінг.</p>'
                        . '<p>У будинку на найвищих поверхах запроєктовані просторі дворівневі квартири. У громадському кластері розміститься сучасний вестибюль та офісні приміщення, а на його покрівлі будуть облаштовані зони відпочинку та майданчики для заняття спортом. Завдяки унікальному рельєфу ділянки, багаторівневий паркінг на 177 автівок матиме незалежні вʼїзди та виїзди для кожного рівня. Також у підземній частині розмістяться насосні, ІТП та інші технологічні приміщення.</p>'
                        . '<p>Внутрішній простір ЖК Biography буде повністю вільним від авто – всі входи передбачені виключно з безпечних пішохідних зон. Особливу увагу приділено безпеці: у підземному поверсі запроєктовано вбудовану споруду подвійного призначення із захисними властивостями протирадіаційного укриття (ПРУ), яка розрахована на 703 людини та автономне перебування протягом 48 годин.</p>'
                        . '<p>Житловий комплекс знаходиться в пішій доступності до станції метро «Вокзальна» та залізничних вокзалів.</p>'
                        . '<p>Слідкуйте за новинами, щоб не пропустити офіційний старт продажів.</p>',
                ],
                'en' => [
                    'title' => 'Construction progress at Biography in May 2026',
                    'excerpt' => 'The preparatory construction stage continues at Biography: work is under way on the sheet pile enclosure of the excavation pit.',
                    'content' => '<p>The preparatory construction stage continues at Biography, the new business-class residential complex being built in the Solomianskyi district of Kyiv at 14-A Mokra St (formerly Kudriashova).</p>'
                        . '<p>Builders are currently installing the sheet pile enclosure of the excavation pit. In parallel, preparation has begun for laying the modern utility networks that will provide uninterrupted services to the future complex.</p>'
                        . '<p>Biography is a new residential project by Forum Capital, comprising a residential building and a separate 4-storey public building, a two-level podium for commercial premises and a multi-level car park.</p>'
                        . '<p>Spacious two-level apartments are designed on the building\'s top floors. The public cluster will house a modern lobby and office premises, and its roof will hold recreation areas and sports grounds. Thanks to the unique terrain of the plot, the multi-level car park for 177 vehicles will have independent entrances and exits for each level. The underground part will also house pump rooms, a heating substation and other technical premises.</p>'
                        . '<p>The inner space of Biography will be entirely car-free — all entrances lead exclusively from safe pedestrian areas. Particular attention is paid to safety: the underground floor houses a built-in dual-purpose structure with the protective properties of an anti-radiation shelter, designed for 703 people and autonomous operation for 48 hours.</p>'
                        . '<p>The complex is within walking distance of the Vokzalna metro station and the railway stations.</p>'
                        . '<p>Follow our news so you do not miss the official start of sales.</p>',
                ],
            ],
        ];
    }

    protected function biographyJuly2026(?int $constructionId): array
    {
        return [
            'slug' => 'hid-budivnycztva-zhk-biography-u-lypni-2026',
            'position' => 5,
            'status' => ContentStatus::Published->value,
            'published_at' => '2026-07-17 10:00:00',
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/biography/construction/progress-2.jpg',
            'gallery' => [],
            'translations' => [
                'uk' => [
                    'title' => 'Хід будівництва ЖК Biography у липні 2026',
                    'excerpt' => 'Завершено улаштування пальового шпунтового огородження котловану, палі житлової частини виконані майже на 70%.',
                    'content' => '<p>Будівництво житлового комплексу бізнес-класу Biography від Forum Capital триває відповідно до графіка. На будівельному майданчику завершено один із ключових підготовчих етапів, а роботи поступово переходять до наступної фази.</p>'
                        . '<p>У липні будівельники повністю завершили улаштування пальового шпунтового огородження котловану, що забезпечує надійний захист будівельного майданчика та створює умови для подальшого виконання фундаментних робіт.</p>'
                        . '<p>Паралельно активно триває улаштування паль житлової частини комплексу – наразі виконано близько 70% запланованого обсягу робіт. Також розпочато улаштування паль для паркінгу та клубної секції з апартаментами, які є важливими складовими майбутнього комплексу. Одночасно ведеться підготовка до прокладання зовнішніх інженерних мереж, що забезпечать функціонування всіх систем життєзабезпечення будівлі.</p>'
                        . '<p>Biography – сучасний житловий комплекс бізнес-класу з преміальними елементами, у якому поєднано продуману архітектуру, комфортне середовище та функціональні громадські простори. Проєкт передбачає житловий будинок із просторими квартирами, окрему клубну секцію з апартаментами, комерційні приміщення, багаторівневий паркінг і благоустроєну територію, вільну від автомобілів.</p>'
                        . '<p>Особливу увагу в проєкті приділено комфорту та безпеці майбутніх мешканців. У комплексі запроєктовано сучасні громадські простори, місця для відпочинку та занять спортом, а також підземну споруду подвійного призначення із захисними властивостями протирадіаційного укриття.</p>'
                        . '<p>Завдяки вдалому розташуванню в Соломʼянському районі мешканці Biography матимуть швидкий доступ до станції метро «Вокзальна», Центрального та Південного залізничних вокзалів, а також до ділового центру столиці.</p>'
                        . '<p>Слідкуйте за новинами, щоб першими дізнаватися про перебіг будівництва, ключові етапи реалізації проєкту та офіційний старт продажів.</p>',
                ],
                'en' => [
                    'title' => 'Construction progress at Biography in July 2026',
                    'excerpt' => 'The sheet pile enclosure of the excavation pit is complete, and piling for the residential part is around 70% done.',
                    'content' => '<p>Construction of the Biography business-class residential complex by Forum Capital is proceeding on schedule. One of the key preparatory stages has been completed on site, and work is gradually moving into the next phase.</p>'
                        . '<p>In July, builders fully completed the sheet pile enclosure of the excavation pit, which provides reliable protection for the construction site and creates the conditions for the foundation works that follow.</p>'
                        . '<p>Piling for the residential part of the complex is actively under way in parallel — around 70% of the planned volume is now complete. Piling has also started for the car park and the club section with apart-suites, both important components of the future complex. At the same time, preparation is under way for laying the external utility networks that will keep all of the building\'s systems running.</p>'
                        . '<p>Biography is a modern business-class residential complex with premium elements, combining considered architecture, a comfortable environment and functional public spaces. The project comprises a residential building with spacious apartments, a separate club section with apart-suites, commercial premises, a multi-level car park and landscaped, car-free grounds.</p>'
                        . '<p>Particular attention is paid to the comfort and safety of future residents. The complex includes modern public spaces, places for rest and sport, and an underground dual-purpose structure with the protective properties of an anti-radiation shelter.</p>'
                        . '<p>Thanks to its location in the Solomianskyi district, Biography residents will have quick access to the Vokzalna metro station, the Central and Southern railway stations and the capital\'s business centre.</p>'
                        . '<p>Follow our news to be the first to hear about construction progress, key project milestones and the official start of sales.</p>',
                ],
            ],
        ];
    }

    protected function biographyAugust2026(?int $constructionId): array
    {
        return [
            'slug' => 'hid-budivnycztva-zhk-biography-u-serpni-2026',
            'position' => 6,
            'status' => ContentStatus::Published->value,
            'published_at' => '2026-08-19 10:00:00',
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/biography/construction/progress-3.jpg',
            'gallery' => [],
            'translations' => [
                'uk' => [
                    'title' => 'Хід будівництва ЖК Biography у серпні 2026',
                    'excerpt' => 'Від початку реалізації проєкту на палі прийнято понад 5 200 м³ бетону, палі житлової частини завершено.',
                    'content' => '<p>Будівництво житлового комплексу бізнес-класу Biography біля Соломʼянського парку продовжує активно розвиватися.</p>'
                        . '<p>Від початку реалізації проєкту на палі вже прийнято понад 5200 м³ бетону – цей показник відображає масштабність виконаних робіт та системний підхід до реалізації конструктивної частини комплексу.</p>'
                        . '<p>Станом на кінець серпня будівельники завершили улаштування паль житлової частини комплексу. Це дозволило перейти до наступних етапів фундаментних робіт та паралельно продовжити розвиток інших зон проєкту.</p>'
                        . '<p>Також виконано понад 50% робіт із улаштування паль паркінгу та клубної секції з апартаментами, що є важливими функціональними складовими майбутнього комплексу.</p>'
                        . '<p>Окремо розпочато улаштування ростверків шпунтової огорожі, яка забезпечує стабільність та надійність котловану на наступних етапах будівництва. Паралельно тривають підготовчі роботи до прокладання зовнішніх інженерних мереж, що є необхідною умовою для подальшого розвитку інфраструктури обʼєкта.</p>'
                        . '<p>Biography – житловий комплекс бізнес-класу з преміальними елементами, створений для тих, хто обирає безкомпромісну якість, витончену естетику та абсолютний комфорт. Це ідеальний баланс між динамікою великого міста та вашим особистим простором.</p>'
                        . '<p>Продумана архітектура комплексу складається з:</p>'
                        . '<ul>'
                        . '<li>Житлової секції з квартирами.</li>'
                        . '<li>Клубної секції з апартаментами.</li>'
                        . '<li>Стилобатної частини з екстра-інфраструктурою для резидентів комплексу.</li>'
                        . '<li>Підземного паркінгу з прямим сполученням ліфтів, який забезпечує безпрецедентне для локації співвідношення паркомісць та квартир – 1:1.</li>'
                        . '</ul>'
                        . '<p>Слідкуйте за оновленнями, щоб першими дізнаватися про перебіг будівництва, ключові етапи реалізації проєкту та новини щодо старту продажів.</p>',
                ],
                'en' => [
                    'title' => 'Construction progress at Biography in August 2026',
                    'excerpt' => 'Over 5,200 m³ of concrete has gone into the piles since the project began, and piling for the residential part is complete.',
                    'content' => '<p>Construction of the Biography business-class residential complex next to Solomianskyi Park continues to advance actively.</p>'
                        . '<p>Since the project began, over 5,200 m³ of concrete has already gone into the piles — a figure that reflects the scale of the work completed and the systematic approach to the structural part of the complex.</p>'
                        . '<p>As of the end of August, builders have completed piling for the residential part of the complex. This has made it possible to move on to the next stages of foundation work while continuing to develop other zones of the project in parallel.</p>'
                        . '<p>More than 50% of the piling work for the car park and the club section with apart-suites has also been completed — both important functional components of the future complex.</p>'
                        . '<p>Separately, work has begun on the pile caps of the sheet pile enclosure, which ensures the stability and reliability of the excavation pit during the next construction stages. Preparatory work for laying the external utility networks continues in parallel, a prerequisite for the further development of the site\'s infrastructure.</p>'
                        . '<p>Biography is a business-class residential complex with premium elements, created for those who choose uncompromising quality, refined aesthetics and absolute comfort. It is the ideal balance between the dynamics of a big city and your own personal space.</p>'
                        . '<p>The considered architecture of the complex consists of:</p>'
                        . '<ul>'
                        . '<li>A residential section with apartments.</li>'
                        . '<li>A club section with apart-suites.</li>'
                        . '<li>A podium level with extra infrastructure for the complex\'s residents.</li>'
                        . '<li>An underground car park with direct lift access, providing a ratio of parking spaces to apartments that is unprecedented for the location — 1:1.</li>'
                        . '</ul>'
                        . '<p>Follow our updates to be the first to hear about construction progress, key project milestones and news about the start of sales.</p>',
                ],
            ],
        ];
    }

    protected function biographyEarlyBooking(?int $constructionId): array
    {
        return [
            'slug' => 'vidkryvayemo-ranne-bronyuvannya-biography',
            'position' => 7,
            'status' => ContentStatus::Draft->value,
            'published_at' => null,
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/biography/about.jpg',
            'gallery' => [],
            'translations' => [
                'uk' => [
                    'title' => 'Відкриваємо раннє бронювання у ЖК Biography',
                    'excerpt' => 'Офіційні продажі ще не розпочато, але для найвідданіших клієнтів та інвесторів ми відкриваємо можливість забронювати планування на особливих умовах.',
                    'content' => '<p>Найкращі можливості відкриваються тим, хто діє першим. Ми раді повідомити про початок етапу ранніх бронювань у житловому комплексі бізнес-класу Biography!</p>'
                        . '<p>Наразі офіційні продажі ще не розпочато, але для наших найвідданіших клієнтів та інвесторів ми відкриваємо унікальну можливість — обрати та забронювати найкраще планування на особливих умовах.</p>'
                        . '<p><strong>Чому варто скористатися бронюванням?</strong></p>'
                        . '<p>Це чудова можливість обрати потрібний варіант. Велика кількість квартир комплексу наразі доступні для вибору: Ви можете забронювати як затишну однокімнатну квартиру, так і розкішний дворівневий пентхаус із панорамними видами на місто на верхніх поверхах.</p>'
                        . '<p>Також на даному етапі традиційно ми пропонуємо найпривабливішу інвестиційну вартість квадратного метра.</p>'
                        . '<p>Кількість пропозицій на цьому етапі обмежена. Залишайте заявку на сайті або зателефонуйте нам, щоб написати першу главу Вашої історії в Biography на найкращих умовах.</p>',
                ],
                'en' => [
                    'title' => 'Early booking opens at Biography',
                    'excerpt' => 'Official sales have not started yet, but our most loyal clients and investors can already reserve a layout on special terms.',
                    'content' => '<p>The best opportunities open up to those who act first. We are glad to announce the start of the early booking stage at the Biography business-class residential complex!</p>'
                        . '<p>Official sales have not started yet, but for our most loyal clients and investors we are opening a unique opportunity — to choose and reserve the best layout on special terms.</p>'
                        . '<p><strong>Why take advantage of booking?</strong></p>'
                        . '<p>It is an excellent chance to choose exactly the option you want. A large number of apartments are currently available: you can reserve anything from a cosy one-bedroom apartment to a luxurious two-level penthouse with panoramic city views on the upper floors.</p>'
                        . '<p>At this stage we also traditionally offer the most attractive investment price per square metre.</p>'
                        . '<p>The number of offers at this stage is limited. Leave a request on the site or call us to write the first chapter of your story at Biography on the best terms.</p>',
                ],
            ],
        ];
    }

    protected function biographySalesOffice(?int $constructionId): array
    {
        return [
            'slug' => 'zaproshuyemo-do-novogo-viddilu-prodazhiv-biography',
            'position' => 8,
            'status' => ContentStatus::Draft->value,
            'published_at' => null,
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/biography/gallery/photo-5.jpg',
            'gallery' => [],
            'translations' => [
                'uk' => [
                    'title' => 'Запрошуємо до нового відділу продажів ЖК Biography',
                    'excerpt' => 'Ми офіційно відкриваємо двері відділу продажів — приходьте зануритися в атмосферу майбутнього комплексу бізнес-класу.',
                    'content' => '<p>Житловий комплекс Biography стає ще ближчим та відчутнішим. Ми офіційно відкриваємо двері нашого відділу продажів!</p>'
                        . '<p>Тепер Ви можете не просто ознайомитися з рендерами, а повністю зануритися в атмосферу майбутнього комплексу бізнес-класу. Наші менеджери з радістю презентують Вам архітектурну концепцію, розкажуть про технічні характеристики будівлі, детальні планування квартир, умови розтермінування та дадуть відповідь на всі Ваші питання.</p>'
                        . '<p><strong>Що на Вас чекає у відділі продажів:</strong></p>'
                        . '<ul>'
                        . '<li>Персональна консультація та підбір житла за Вашим індивідуальним запитом.</li>'
                        . '<li>Презентація нашої внутрішньої інфраструктури, яку ми розробляли виключно для резидентів комплексу.</li>'
                        . '<li>Смачна кава та комфортна атмосфера для обговорення всіх деталей.</li>'
                        . '</ul>'
                        . '<p>Чекаємо на Вас щодня з 10:00 до 19:00 за адресою: вул. Мокра (колишня Кудряшова), 14-А у Соломʼянському районі міста Києва.</p>',
                ],
                'en' => [
                    'title' => 'Welcome to the new Biography sales office',
                    'excerpt' => 'We are officially opening the doors of our sales office — come and immerse yourself in the atmosphere of the future business-class complex.',
                    'content' => '<p>The Biography residential complex is becoming closer and more tangible. We are officially opening the doors of our sales office!</p>'
                        . '<p>Now you can do more than look at renders — you can fully immerse yourself in the atmosphere of the future business-class complex. Our managers will be glad to present the architectural concept, explain the building\'s technical specifications and detailed apartment layouts, walk you through instalment terms and answer all of your questions.</p>'
                        . '<p><strong>What awaits you at the sales office:</strong></p>'
                        . '<ul>'
                        . '<li>A personal consultation and a home selected to match your individual request.</li>'
                        . '<li>A presentation of our internal infrastructure, designed exclusively for the complex\'s residents.</li>'
                        . '<li>Great coffee and a comfortable atmosphere for discussing every detail.</li>'
                        . '</ul>'
                        . '<p>We look forward to seeing you daily from 10:00 to 19:00 at 14-A Mokra St (formerly Kudriashova), Solomianskyi district, Kyiv.</p>',
                ],
            ],
        ];
    }

    protected function biographySalesStart(?int $constructionId): array
    {
        return [
            'slug' => 'oficzijnyj-start-prodazhiv-biography',
            'position' => 9,
            'status' => ContentStatus::Draft->value,
            'published_at' => null,
            'construction_id' => $constructionId,
            'thumbnail' => 'assets/images/projects/biography/gallery/photo-1.jpg',
            'gallery' => [],
            'translations' => [
                'uk' => [
                    'title' => 'Цей момент настав: офіційно оголошуємо старт продажів у ЖК Biography',
                    'excerpt' => 'Відсьогодні ми офіційно відкриваємо продажі у житловому комплексі бізнес-класу Biography.',
                    'content' => '<p>Відсьогодні ми офіційно відкриваємо продажі в нашому житловому комплексі бізнес-класу Biography! Це простір, де ми поєднали витончену архітектуру, максимальну безпеку та комфорт великого міста.</p>'
                        . '<p>Тому всі бажаючі мають відкритий доступ до купівлі квартир у комплексі. Будівельні роботи вже тривають і зараз — ідеальний час, щоб обрати свою майбутню квартиру за найкращими умовами.</p>'
                        . '<p>Нагадаємо, що ЖК Biography розташований у Соломʼянському районі міста Києва на вулиці Мокрій. Комплекс знаходиться у центральній частині столиці, поруч із ключовими транспортними артеріями міста. В пішій доступності до залізничного вокзалу та метро «Вокзальна».</p>'
                        . '<p><strong>Biography це:</strong> багатоповерховий житловий будинок на 178 квартир, окрема 4-поверхова будівля громадського призначення, багаторівневий паркінг на 177 автомобілів, продумана внутрішня інфраструктура для жителів комплексу із усім необхідним для комфортного життя.</p>'
                        . '<p>Старт продажів — це найкраща точка для купівлі житла або вигідної інвестиції. Завітайте до нашого відділу продажів або телефонуйте нам прямо зараз.</p>'
                        . '<p>Побудуйте власну історію разом із Biography!</p>',
                ],
                'en' => [
                    'title' => 'The moment has come: sales officially open at Biography',
                    'excerpt' => 'From today we are officially opening sales at the Biography business-class residential complex.',
                    'content' => '<p>From today we are officially opening sales at our Biography business-class residential complex! This is a space where we have combined refined architecture, maximum safety and the comfort of a big city.</p>'
                        . '<p>Apartments in the complex are now open to everyone. Construction work is already under way, and now is the ideal time to choose your future apartment on the best terms.</p>'
                        . '<p>As a reminder, Biography is located in the Solomianskyi district of Kyiv on Mokra St. The complex sits in the central part of the capital, next to the city\'s key transport arteries, within walking distance of the railway station and the Vokzalna metro station.</p>'
                        . '<p><strong>Biography is:</strong> a multi-storey residential building with 178 apartments, a separate 4-storey public building, a multi-level car park for 177 vehicles, and well-planned internal infrastructure with everything residents need for comfortable living.</p>'
                        . '<p>The start of sales is the best moment to buy a home or make a sound investment. Visit our sales office or call us right now.</p>'
                        . '<p>Build your own story together with Biography!</p>',
                ],
            ],
        ];
    }

    protected function attachMediaIfExists(News $news, string $relativePath, string $collection): void
    {
        $path = public_path($relativePath);

        if (! is_file($path)) {
            return;
        }

        try {
            $news
                ->addMedia($path)
                ->preservingOriginal()
                ->toMediaCollection($collection);
        } catch (\Throwable) {
            return;
        }
    }
}
