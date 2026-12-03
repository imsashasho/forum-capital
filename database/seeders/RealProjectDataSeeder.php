<?php

namespace Database\Seeders;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Seeder;

/**
 * Реальний контент шести проєктів Forum Capital (джерело — контент-документ
 * клієнта). ConstructionSeeder створює скелет записів (slug, стадія, ціна,
 * позиція, заголовок); цей сідер наповнює їх усім змістовим: слоган, опис,
 * інфраструктура, показники, технічні характеристики, умови придбання,
 * координати та медіа. Тому в DatabaseSeeder він іде строго після нього.
 *
 * Запуск окремо: php artisan db:seed --class=RealProjectDataSeeder
 */
class RealProjectDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->projects() as $project) {
            $construction = Construction::query()->where('slug', $project['slug'])->first();

            if (! $construction) {
                continue;
            }

            $construction->fill([
                'latitude' => $project['latitude'] ?? null,
                'longitude' => $project['longitude'] ?? null,
                'video_url' => $project['video_url'] ?? null,
                'website_url' => $project['website_url'] ?? null,
            ])->save();

            foreach ($project['translations'] as $locale => $translation) {
                $construction->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => $translation['title'],
                        'tagline' => $translation['tagline'],
                        'class_label' => $translation['class_label'],
                        'location' => $translation['location'],
                        'excerpt' => $translation['excerpt'],
                        'infrastructure_text' => $translation['infrastructure_text'],
                        'stats' => $translation['stats'],
                        'specs' => $translation['specs'],
                        'purchase_terms' => $translation['purchase_terms'],
                        'seo_title' => $translation['title'],
                        'seo_description' => $translation['tagline'],
                        'robots' => 'index,follow',
                    ]
                );
            }

            $this->syncMedia($construction, $project);
        }
    }

    protected function syncMedia(Construction $construction, array $project): void
    {
        try {
            if (! empty($project['main'])) {
                $construction->clearMediaCollection(MediaCollections::CONSTRUCTION_MAIN);
                $this->attachMediaIfExists($construction, $project['main'], MediaCollections::CONSTRUCTION_MAIN);
            }

            if (! empty($project['logo'])) {
                $construction->clearMediaCollection(MediaCollections::CONSTRUCTION_LOGO);
                $this->attachMediaIfExists($construction, $project['logo'], MediaCollections::CONSTRUCTION_LOGO);
            }

            if (! empty($project['hero'])) {
                $construction->clearMediaCollection(MediaCollections::CONSTRUCTION_HERO);
                foreach ($project['hero'] as $relativePath) {
                    $this->attachMediaIfExists($construction, $relativePath, MediaCollections::CONSTRUCTION_HERO);
                }
            }

            if (! empty($project['gallery'])) {
                $construction->clearMediaCollection(MediaCollections::CONSTRUCTION_GALLERY);
                foreach ($project['gallery'] as $relativePath) {
                    $this->attachMediaIfExists($construction, $relativePath, MediaCollections::CONSTRUCTION_GALLERY);
                }
            }
        } catch (\Throwable) {
            // Медіа необовʼязкові для сідингу — контент має зайти в будь-якому разі.
        }
    }

    protected function attachMediaIfExists(Construction $construction, string $relativePath, string $collection): void
    {
        $path = public_path($relativePath);

        if (! is_file($path)) {
            return;
        }

        try {
            $construction
                ->addMedia($path)
                ->preservingOriginal()
                ->toMediaCollection($collection);
        } catch (\Throwable) {
            // Пропускаємо файл, який не вдалося прикріпити.
        }
    }

    protected function projects(): array
    {
        return [
            $this->luxberry(),
            $this->biography(),
            $this->kakhovska(),
            $this->shumskoho(),
            $this->willbe(),
            $this->underhills(),
        ];
    }

    protected function luxberry(): array
    {
        $dir = 'assets/images/projects/luxberry/gallery/';

        return [
            'slug' => 'luxberry',
            'latitude' => 50.2464151,
            'longitude' => 30.6369217,
            'main' => 'assets/images/projects/luxberry.jpg',
            'hero' => [
                $dir . 'lxbry_024_003.webp',
                $dir . 'lxbry_012_003.webp',
                $dir . 'lxbry_025.webp',
            ],
            'gallery' => [
                $dir . 'dsc_3390.webp',
                $dir . 'dsc_3396.webp',
                $dir . 'dsc_3408.webp',
                $dir . 'dsc_3414.webp',
                $dir . 'lxbry_012_001.webp',
                $dir . 'lxbry_012_002.webp',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'ЖК Luxberry Lakes & Forest',
                    'tagline' => 'Клубний простір бізнес-класу в Конча-Заспі',
                    'class_label' => 'бізнес клас',
                    'location' => 'Київська обл., Обухівський район, смт. Козин, провулок Козацький, 11',
                    'excerpt' => "Luxberry Lakes & Forest - клубний житловий комплекс бізнес-класу, що будується в смт. Козин, у престижній історичній місцевості Конча-Заспа, неподалік Києва.\nПроєкт створено для тих, хто прагне жити в гармонії з природою, не відмовляючись від комфорту сучасного міста. Комплекс оточено природними озерами Конча-Заспи, лісовими масивами та річкою Козинка, які формують унікальне середовище для життя, відпочинку та відновлення.\nLuxberry Lakes & Forest включає 2 сучасні чотириповерхові будинки на 9 секцій, у яких передбачено 143 квартири. Комплекс реалізується на земельній ділянці площею 1,22 га та доповнюється розвиненою внутрішньою інфраструктурою бізнес-класу. Для мешканців передбачено 116 паркувальних місць, а власники сітіхаусів додатково отримують 23 індивідуальні гаражі.\nКамерність - одна з ключових переваг проєкту. Чотири поверхи, обмежена кількість квартир та закрита територія формують атмосферу приватного клубного будинку, а не масштабного житлового масиву. Будівельна готовність комплексу вже перевищує 80%.\nОкремою перевагою проєкту є його транспортна доступність. Завдяки близькості до Столичного шосе мешканці можуть швидко та комфортно дістатися до Києва, зберігаючи водночас приватність і спокій заміського життя.\nКонцепція Luxberry побудована навколо ідеї автономного житлового простору, де можна вирішити всі щоденні потреби, не залишаючи територію комплексу. Це місце, де приватність, комфорт і преміальний сервіс формують новий стандарт життя за містом.",
                    'infrastructure_text' => "Інфраструктуру Luxberry Lakes & Forest створено за принципом закритого клубного простору, де все необхідне для комфортного життя, відпочинку та роботи знаходиться поруч.\nЦентральним елементом комплексу є громадський кластер - окрема двоповерхова будівля, де передбачені комерційні приміщення для сервісів та бізнесу.\nНа покрівлі кластеру розмістяться спортивні та рекреаційні зони: майданчики з мʼяким покриттям, простір для занять йогою та танцями, а також літній кінотеатр під перголою для вечірнього відпочинку просто неба.\nТериторія комплексу буде повністю адаптована для активного та комфортного способу життя. Для мешканців передбачені зарядки для електромобілів, спортивні й дитячі майданчики, прогулянкові маршрути для піших прогулянок, велосипедів і роликів, зони відпочинку біля природного озера.\nLuxberry Lakes & Forest - це більше, ніж житловий комплекс. Це приватний клубний простір для однодумців, де поєднуються комфорт, природа, wellness і сучасний стиль життя.\nВсе необхідне знаходиться поруч: природне озеро, спортивний майданчик, йога, танці, зарядка електромобілів, школи та дитячі садочки, магазини, ресторани, медичні заклади, спортивні клуби.",
                    'stats' => [
                        ['label' => 'Будинки', 'value' => '2'],
                        ['label' => 'Секції', 'value' => '9'],
                        ['label' => 'Поверхи', 'value' => '4'],
                        ['label' => 'Квартири', 'value' => '143'],
                        ['label' => 'Паркувальні місця', 'value' => '116'],
                        ['label' => 'Індивідуальні гаражі у сітіхаусах', 'value' => '23'],
                        ['label' => 'Земельна ділянка', 'value' => '1,22 га'],
                    ],
                    'specs' => $this->specsUk([
                        'ceiling' => '3,30 м',
                        'facade' => 'Вентильований з використанням мінераловатного утеплювача, керамограніт та декоративна штукатурка',
                        'walls' => 'Цегла 2NF, товщина 250 мм',
                        'partitions' => 'Повнотіла цегла, товщина 250 мм',
                        'windows' => 'Rehau Synego 80 мм, енергозберігаючі вікна з двокамерним склопакетом, мікропровітрюванням та алюмінієвою накладкою',
                        'heating' => 'Газова дахова котельня',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Розтермінування:', 'text' => 'Мінімальний перший платіж - 30% від вартості квартири. Термін розтермінування до 24 місяців. Залишок вартості оплачується щомісячно рівними частинами.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                        ['heading' => 'Повна оплата:', 'text' => 'Знижка 10% від вартості квартири при 100% оплаті. Термін здійснення платежу - 5 банківських днів з моменту укладення договору.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                    ],
                ],
                'en' => [
                    'title' => 'Luxberry Lakes & Forest',
                    'tagline' => 'A business-class club space in Koncha-Zaspa',
                    'class_label' => 'business class',
                    'location' => 'Kyiv region, Obukhiv district, Kozyn, 11 Kozatskyi Lane',
                    'excerpt' => "Luxberry Lakes & Forest is a business-class club residential complex under construction in Kozyn, in the prestigious historic area of Koncha-Zaspa near Kyiv.\nThe project is created for those who want to live in harmony with nature without giving up the comfort of a modern city. The complex is surrounded by the natural lakes of Koncha-Zaspa, forests and the Kozynka river, which form a unique environment for living, rest and recovery.\nLuxberry Lakes & Forest comprises 2 modern four-storey buildings with 9 sections housing 143 apartments. It is being built on a 1.22 ha land plot and complemented by a well-developed business-class internal infrastructure. Residents have 116 parking spaces, while townhouse owners additionally receive 23 private garages.\nIntimacy of scale is one of the project's key advantages. Four storeys, a limited number of apartments and a closed territory create the atmosphere of a private club house rather than a large residential estate. Construction readiness already exceeds 80%.\nA particular advantage is its transport accessibility. Thanks to the proximity of the Stolychne highway, residents can reach Kyiv quickly and comfortably while keeping the privacy and calm of suburban life.\nThe Luxberry concept is built around the idea of a self-sufficient residential space where all daily needs can be met without leaving the grounds. This is a place where privacy, comfort and premium service form a new standard of living outside the city.",
                    'infrastructure_text' => "The infrastructure of Luxberry Lakes & Forest is designed as a closed club space, where everything needed for comfortable living, rest and work is close at hand.\nThe centrepiece of the complex is a public cluster — a separate two-storey building with commercial premises for services and business.\nOn the roof of the cluster there will be sports and recreation areas: grounds with soft surfacing, a space for yoga and dance, and a summer cinema under a pergola for open-air evenings.\nThe grounds will be fully adapted for an active and comfortable lifestyle. Residents will have electric vehicle chargers, sports and children's playgrounds, walking routes for strolls, cycling and rollerblading, and rest areas by the natural lake.\nLuxberry Lakes & Forest is more than a residential complex. It is a private club space for like-minded people, combining comfort, nature, wellness and a modern lifestyle.\nEverything you need is nearby: a natural lake, a sports ground, yoga, dance, EV charging, schools and kindergartens, shops, restaurants, medical facilities and sports clubs.",
                    'stats' => [
                        ['label' => 'Buildings', 'value' => '2'],
                        ['label' => 'Sections', 'value' => '9'],
                        ['label' => 'Floors', 'value' => '4'],
                        ['label' => 'Apartments', 'value' => '143'],
                        ['label' => 'Parking spaces', 'value' => '116'],
                        ['label' => 'Private garages in townhouses', 'value' => '23'],
                        ['label' => 'Land plot', 'value' => '1.22 ha'],
                    ],
                    'specs' => $this->specsEn([
                        'ceiling' => '3.30 m',
                        'facade' => 'Ventilated, with mineral wool insulation, ceramic granite and decorative plaster',
                        'walls' => '2NF brick, 250 mm thick',
                        'partitions' => 'Solid brick, 250 mm thick',
                        'windows' => 'Rehau Synego 80 mm, energy-efficient windows with double glazing, micro-ventilation and an aluminium overlay',
                        'heating' => 'Gas rooftop boiler house',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Instalments:', 'text' => 'Minimum first payment — 30% of the apartment price. Instalment term up to 24 months. The balance is paid monthly in equal parts.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                        ['heading' => 'Full payment:', 'text' => '10% discount off the apartment price on 100% payment. Payment is due within 5 banking days of signing the contract.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                    ],
                ],
            ],
        ];
    }

    protected function biography(): array
    {
        $dir = 'assets/images/projects/biography/gallery/';

        return [
            'slug' => 'biography',
            'latitude' => 50.4314417,
            'longitude' => 30.4868692,
            'video_url' => null,
            'main' => 'assets/images/projects/biography.jpg',
            'logo' => 'assets/images/projects/biography/logo.svg',
            'hero' => [
                $dir . 'photo-1.jpg',
                $dir . 'photo-2.jpg',
                $dir . 'photo-3.jpg',
            ],
            'gallery' => [
                $dir . 'photo-4.jpg',
                $dir . 'photo-5.jpg',
                $dir . 'photo-6.jpg',
                $dir . 'photo-7.jpg',
                $dir . 'photo-8.jpg',
                $dir . 'photo-9.jpg',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'ЖК Biography',
                    'tagline' => 'Місце, де починаються нові історії життя',
                    'class_label' => 'бізнес клас',
                    'location' => 'м. Київ, вул. Мокра (колишня Кудряшова), 14-А',
                    'excerpt' => "Biography - житловий комплекс бізнес-класу з елементами преміум. Будується в Соломʼянському районі міста Києва по вулиці Мокра, 14-А. Комплекс розташований у центральній частині столиці, поруч із Соломʼянським парком та ключовими транспортними артеріями міста - вулицею Василя Липківського та проспектом Повітряних Сил. Завдяки цьому мешканці отримують швидкий доступ до ділового центру Києва, основних магістралей та міської інфраструктури.\nВажливою перевагою локації є безпосередня близькість до Центрального та Південного залізничних вокзалів, а також станції метро «Вокзальна», що забезпечує зручне транспортне сполучення як для мешканців, так і для гостей столиці.\nЖитловий комплекс складається з багатоповерхового житлового будинку на 178 квартир, окремої 4-поверхової будівлі громадського призначення, багаторівневого паркінгу на 177 автомобілів та вбудованої трансформаторної підстанції. Проєкт реалізується на земельній ділянці площею 0,38 га.\nДля Biography характерна концепція «двір без автівок». Усі входи до житлової частини організовані через безпечні пішохідні простори, що створює комфортне середовище для відпочинку, прогулянок і сімейного дозвілля.\nСтилобатна частина комплексу відведена під комерційні приміщення площею 364 м², а на верхніх поверхах - з 24 по 26 - передбачено ексклюзивні дворівневі квартири з панорамними видами на місто.\nОсобливу увагу в проєкті приділено безпеці мешканців. У підземній частині комплексу передбачено споруду подвійного призначення із захисними властивостями протирадіаційного укриття (ПРУ) з можливістю автономного перебування до 48 годин.",
                    'infrastructure_text' => "Biography створений для сучасного міського ритму життя, де комфорт, безпека та функціональність поєднані в єдиному просторі.\nЗакритий внутрішній двір, розташований на стилобатній частині комплексу, буде повністю ізольований від сторонніх, перебуватиме під охороною та цілодобовим відеоспостереженням.\nДля активного відпочинку мешканців передбачені: майданчик із вуличними тренажерами, спортивна зона workout, ігровий спортивний майданчик mini-field та дитячий ігровий майданчик.\nУ внутрішній інфраструктурі комплексу також запроєктовано приватні простори виключно для мешканців: міні-кінотеатр та коворкінг, фітнес-зала та дитяча ігрова кімната для зручності батьків.\nУсе необхідне для комфортного життя - відпочинок, спорт та дозвілля - знаходиться безпосередньо в межах комплексу або поруч із ним: тренажерний майданчик, спортивна зона workout, ігровий майданчик mini-field, дитячий майданчик, міні-кінотеатр, коворкінг, фітнес-зала, дитяча ігрова кімната, дитячий садок та школа, лікарні і аптеки, супермаркети, салони краси, ресторани та кавʼярні.",
                    'stats' => [
                        ['label' => 'Будинки', 'value' => '1'],
                        ['label' => 'Секції', 'value' => '1'],
                        ['label' => 'Поверхи', 'value' => '26'],
                        ['label' => 'Квартири', 'value' => '178'],
                        ['label' => 'Апартаменти', 'value' => '18'],
                        ['label' => 'Комори', 'value' => '18'],
                        ['label' => 'Паркувальні місця', 'value' => '177'],
                        ['label' => 'Земельна ділянка', 'value' => '0,38 га'],
                        ['label' => 'Комерційних приміщень', 'value' => '364 м²'],
                    ],
                    'specs' => $this->specsUk([
                        'ceiling' => '2,7-3,1 м',
                        'facade' => 'Вентильований з використанням мінераловатного утеплювача 150 мм, керамогранітної плити та HPL',
                        'walls' => 'Повнотіла цегла, товщина 250 мм',
                        'partitions' => 'Повнотіла цегла, товщина 250 мм',
                        'windows' => 'Панорамні енергозберігаючі віконні системи',
                        'heating' => 'Централізоване від міських мереж',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Повна оплата:', 'text' => 'Знижка 10% від вартості квартири при 100% оплаті.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                        ['heading' => 'Розтермінування:', 'text' => 'Прив’язане до етапів будівництва.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                    ],
                ],
                'en' => [
                    'title' => 'Biography',
                    'tagline' => 'Where new stories of life begin',
                    'class_label' => 'business class',
                    'location' => '14-A Mokra St, Kyiv',
                    'excerpt' => "Biography is a business-class residential complex with premium elements, under construction in the Solomianskyi district of Kyiv on Mokra St, 14-A. The complex is located in the central part of the capital, next to Solomianskyi Park and key transport arteries of the city — Vasyl Lypkivskyi St and Povitryanykh Syl Ave, giving residents quick access to Kyiv's business centre, main highways and urban infrastructure.\nAn important advantage of the location is its immediate proximity to the Central and Southern railway stations and the Vokzalna metro station, which provides convenient transport links for both residents and visitors to the capital.\nThe complex consists of a multi-storey residential building with 178 apartments, a separate 4-storey public building, a multi-level car park for 177 vehicles and a built-in transformer substation. The project is being built on a 0.38 ha land plot.\nBiography is built around a courtyard-without-cars concept. All entrances to the residential part are organised through safe pedestrian spaces, creating a comfortable environment for rest, walks and family leisure.\nThe podium part of the complex is dedicated to 364 m² of commercial premises, while the upper floors — from the 24th to the 26th — house exclusive two-level apartments with panoramic city views.\nParticular attention is paid to residents' safety. The underground part of the complex includes a dual-purpose structure with the protective properties of an anti-radiation shelter, capable of autonomous operation for up to 48 hours.",
                    'infrastructure_text' => "Biography is designed for a modern urban pace of life, where comfort, security and functionality are combined in a single space.\nThe closed inner courtyard, located on the podium part of the complex, will be fully isolated from outsiders and kept under guard and round-the-clock video surveillance.\nFor residents' active recreation there is a street workout area, a mini-field sports ground and a children's playground.\nThe internal infrastructure also includes private spaces exclusively for residents: a mini-cinema and coworking area, a fitness room and a children's playroom for parents' convenience.\nEverything needed for comfortable living — rest, sport and leisure — is located within the complex or right next to it: an outdoor gym area, a workout zone, a mini-field sports ground, a children's playground, a mini-cinema, coworking, a fitness room, a children's playroom, a kindergarten and school, hospitals and pharmacies, supermarkets, beauty salons, restaurants and cafes.",
                    'stats' => [
                        ['label' => 'Buildings', 'value' => '1'],
                        ['label' => 'Sections', 'value' => '1'],
                        ['label' => 'Floors', 'value' => '26'],
                        ['label' => 'Apartments', 'value' => '178'],
                        ['label' => 'Apart-suites', 'value' => '18'],
                        ['label' => 'Storage rooms', 'value' => '18'],
                        ['label' => 'Parking spaces', 'value' => '177'],
                        ['label' => 'Land plot', 'value' => '0.38 ha'],
                        ['label' => 'Commercial space', 'value' => '364 m²'],
                    ],
                    'specs' => $this->specsEn([
                        'ceiling' => '2.7-3.1 m',
                        'facade' => 'Ventilated, with 150 mm mineral wool insulation, ceramic granite tiles and HPL',
                        'walls' => 'Solid brick, 250 mm thick',
                        'partitions' => 'Solid brick, 250 mm thick',
                        'windows' => 'Panoramic energy-efficient window systems',
                        'heating' => 'Centralised from the city networks',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Full payment:', 'text' => '10% discount off the apartment price on 100% payment.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                        ['heading' => 'Instalments:', 'text' => 'Tied to the construction stages.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                    ],
                ],
            ],
        ];
    }

    protected function kakhovska(): array
    {
        $dir = 'assets/images/projects/kakhovska/gallery/';

        return [
            'slug' => 'kakhovska',
            'latitude' => 50.4636235,
            'longitude' => 30.5922261,
            'main' => 'assets/images/projects/kakhovska.jpg',
            'hero' => [
                $dir . '62a-1621-658040914473a.webp',
                $dir . '2-x.webp',
                $dir . 'artboard-1-copy-1024x1024-1.webp',
            ],
            'gallery' => [
                $dir . 'smart.webp',
                $dir . 'pantries-42-1.png',
                $dir . '790077.png',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'ЖК Каховська',
                    'tagline' => 'Сучасний житловий комплекс комфорт-класу у Дніпровському районі Києва',
                    'class_label' => 'комфорт клас',
                    'location' => 'м. Київ, Дніпровський район, вул. Каховська, 56, 58, 60, 62, 62А',
                    'excerpt' => "ЖК «Каховська» - сучасний житловий комплекс комфорт-класу, розташований у Дніпровському районі Києва, на території Микільської Слобідки - локації, що поєднує розвинену інфраструктуру, зручну транспортну доступність і близькість до рекреаційних зон.\nДаний комплекс - це партнерський проєкт Forum Capital та «Київміськбуд», реалізований відповідно до сучасних стандартів житлового будівництва.\nЖК «Каховська» зведено на земельній ділянці площею 4,4 га. Проєкт включає 5 сучасних 26-поверхових будинків, що налічують 12 секцій та 2 500 квартир. На перших поверхах розміщено понад 5 000 м² комерційних приміщень, які формують повноцінну внутрішню інфраструктуру для мешканців. ЖК побудовано та введено в експлуатацію у 2020 році.\nАрхітектурна концепція комплексу побудована навколо ідеї безпечного та комфортного середовища для життя. Будинки формують закритий внутрішній двір без автомобілів, створюючи приватний простір для відпочинку, прогулянок і сімейного дозвілля. Для власників авто передбачено 390 паркувальних місць.\nВнутрішня територія комплексу озеленена та продумана до деталей: сучасні дитячі й спортивні майданчики, зони відпочинку для дорослих і дітей, комфортні прогулянкові простори та якісне освітлення, - створюють атмосферу затишку в самому серці великого міста.\nУ комплексі представлені 1- та 2-кімнатні квартири з ремонтом і без, площею від 32 до 62 м². Різноманітні планування дозволяють обрати простір, що відповідає стилю життя та потребам майбутніх мешканців.",
                    'infrastructure_text' => "На території комплексу працюють супермаркети («Фора», «Новус», «Сільпо»), магазини повсякденного попиту, пекарні, кавʼярні, ресторани, винні маркети та спеціалізовані магазини. Для мешканців також доступні численні сервіси: салони краси, барбершопи, хімчистка, студія йоги та інші послуги для щоденного комфорту.\nСоціальна інфраструктура району також добре розвинена. У безпосередній близькості розташовані дитячі садки, школи, медичні заклади, супермаркети, банківські відділення та аптеки.\nОкремою перевагою є зручне транспортне сполучення. Станція метро «Лівобережна» розташована менш ніж за 1,5 км, поруч знаходяться зупинки громадського транспорту та міська електричка. Дорога до центру Києва автомобілем займає близько 20 хвилин.\nЛокація також вирізняється близькістю до рекреаційних зон: поруч розташовані парк «Перемога», Русанівська набережна, озеро Тельбін та Гідропарк - ідеальні місця для прогулянок, спорту та відпочинку на природі.\nУсе необхідне для комфортного життя - поруч: дитячий садочок, школа, супермаркети та зоомагазин, ресторани та кавʼярні, салони краси, барбершоп, спортивні майданчики, дитячі майданчики, студія йоги, пекарня, відділення банків, лікарня і аптеки.",
                    'stats' => [
                        ['label' => 'Будинки', 'value' => '5'],
                        ['label' => 'Секції', 'value' => '12'],
                        ['label' => 'Поверхи', 'value' => '26'],
                        ['label' => 'Квартири', 'value' => '2 500'],
                        ['label' => 'Паркувальні місця', 'value' => '390'],
                        ['label' => 'Земельна ділянка', 'value' => '4,4 га'],
                        ['label' => 'Комерційні приміщення', 'value' => '5 000 м²'],
                    ],
                    'specs' => $this->specsUk([
                        'ceiling' => '3-3,30 м',
                        'facade' => 'Вентильований з використанням мінераловатного утеплювача, декоративна штукатурка',
                        'walls' => 'Цегла, товщина 250 мм',
                        'partitions' => 'Цегла, товщина 250 мм',
                        'windows' => null,
                        'heating' => 'Централізоване',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Повна оплата:', 'text' => 'Знижка 10% від вартості квартири при 100% оплаті.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                        ['heading' => 'єОселя:', 'text' => 'Оплата за державною програмою «єОселя».', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                    ],
                ],
                'en' => [
                    'title' => 'Kakhovska',
                    'tagline' => 'A modern comfort-class residential complex in the Dniprovskyi district of Kyiv',
                    'class_label' => 'comfort class',
                    'location' => 'Kyiv, Dniprovskyi district, 56, 58, 60, 62, 62A Kakhovska St',
                    'excerpt' => "Kakhovska is a modern comfort-class residential complex in the Dniprovskyi district of Kyiv, in the Mykilska Slobidka area — a location that combines developed infrastructure, convenient transport access and proximity to recreation areas.\nThe complex is a partnership project between Forum Capital and Kyivmiskbud, delivered to modern residential construction standards.\nKakhovska was built on a 4.4 ha land plot. The project comprises 5 modern 26-storey buildings with 12 sections and 2,500 apartments. The ground floors host over 5,000 m² of commercial premises, forming a complete internal infrastructure for residents. The complex was built and commissioned in 2020.\nThe architectural concept is built around the idea of a safe and comfortable living environment. The buildings form a closed inner courtyard without cars, creating a private space for rest, walks and family leisure. Car owners are provided with 390 parking spaces.\nThe grounds are landscaped and thought through to the last detail: modern children's and sports playgrounds, rest areas for adults and children, comfortable walking spaces and quality lighting create a cosy atmosphere in the very heart of a big city.\nThe complex offers 1- and 2-room apartments with and without finishing, from 32 to 62 m². A variety of layouts lets residents choose a space that matches their lifestyle and needs.",
                    'infrastructure_text' => "Supermarkets (Fora, Novus, Silpo), everyday goods stores, bakeries, cafes, restaurants, wine markets and specialty shops operate on the grounds. Residents also have access to numerous services: beauty salons, barbershops, a dry cleaner, a yoga studio and other everyday conveniences.\nThe district's social infrastructure is equally well developed. Kindergartens, schools, medical facilities, supermarkets, bank branches and pharmacies are all in the immediate vicinity.\nAnother advantage is convenient transport links. Livoberezhna metro station is less than 1.5 km away, with public transport stops and the city train nearby. Driving to the centre of Kyiv takes about 20 minutes.\nThe location also stands out for its proximity to recreation areas: Peremoha Park, the Rusanivka embankment, Lake Telbin and Hidropark are all nearby — ideal places for walking, sport and outdoor recreation.\nEverything needed for comfortable living is close by: a kindergarten, a school, supermarkets and a pet shop, restaurants and cafes, beauty salons, a barbershop, sports grounds, children's playgrounds, a yoga studio, a bakery, bank branches, a hospital and pharmacies.",
                    'stats' => [
                        ['label' => 'Buildings', 'value' => '5'],
                        ['label' => 'Sections', 'value' => '12'],
                        ['label' => 'Floors', 'value' => '26'],
                        ['label' => 'Apartments', 'value' => '2,500'],
                        ['label' => 'Parking spaces', 'value' => '390'],
                        ['label' => 'Land plot', 'value' => '4.4 ha'],
                        ['label' => 'Commercial space', 'value' => '5,000 m²'],
                    ],
                    'specs' => $this->specsEn([
                        'ceiling' => '3-3.30 m',
                        'facade' => 'Ventilated, with mineral wool insulation and decorative plaster',
                        'walls' => 'Brick, 250 mm thick',
                        'partitions' => 'Brick, 250 mm thick',
                        'windows' => null,
                        'heating' => 'Centralised',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Full payment:', 'text' => '10% discount off the apartment price on 100% payment.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                        ['heading' => 'eOselya:', 'text' => 'Payment under the state eOselya programme.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                    ],
                ],
            ],
        ];
    }

    protected function shumskoho(): array
    {
        $dir = 'assets/images/projects/shumskoho/gallery/';

        return [
            'slug' => 'shumskoho',
            'latitude' => 50.4261687,
            'longitude' => 30.6041467,
            'main' => 'assets/images/projects/shumskoho.jpg',
            'hero' => [
                $dir . 'img_8857-scaled.webp',
                $dir . 'img_8193.webp',
                $dir . 'new.webp',
            ],
            'gallery' => [
                $dir . 'img_8854-scaled.webp',
                $dir . '6e011250c912bc1a67aa440fabeac7e3image_0.webp',
                $dir . 'images960x1280-1.webp',
                $dir . 'photo_2024-04-18_14-05-47.webp',
                $dir . 'photo_2024-05-08_16-01-53-3.webp',
                $dir . '667-fc557b-1.webp',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'ЖК Ю. Шумського',
                    'tagline' => 'Житловий комплекс комфорт-класу біля озера Тельбін',
                    'class_label' => 'комфорт клас',
                    'location' => 'м. Київ, Дніпровський район, вул. Ю. Шумського, 1-А',
                    'excerpt' => "ЖК «Ю. Шумського» - житловий комплекс комфорт-класу, розташований у Дніпровському районі Києва, поруч із озером Тельбін - однією з улюблених рекреаційних локацій лівого берега столиці.\nКомплекс складається з 3 сучасних 25-поверхових будинків, у яких розміщено 450 квартир. Проєкт створений для тих, хто прагне поєднати комфорт міського життя з близькістю до природи та зон відпочинку.\nЖК побудовано за монолітно-каркасною технологією та введено в експлуатацію у 2010 році. Це означає, що комплекс уже повністю сформований: інфраструктура працює, двори облаштовані, а майбутні мешканці можуть оцінити реальну якість будівництва та атмосферу району ще до купівлі.\nУ будинках передбачено 1 165 м² комерційних приміщень, що формують комфортну внутрішню інфраструктуру для мешканців - від магазинів повсякденного попиту до сервісів і закладів харчування на перших поверхах.\nОкремою перевагою комплексу є продумана система паркування: для мешканців доступні два підземні паркінги на 350 автомобілів, а також гостьова стоянка на 50 місць. Це знімає типову для щільної міської забудови проблему пошуку місця для авто.\nТериторія комплексу облаштована для комфортного щоденного життя: затишний внутрішній двір, дитячі майданчики, зони для прогулянок і відпочинку створюють спокійний та безпечний простір для всієї родини.",
                    'infrastructure_text' => "Все необхідне для комфортного життя знаходиться у пішій доступності. На території комплексу та поруч із ним працюють супермаркети, магазини повсякденного попиту, пекарні, кавʼярні, ресторани, салони краси, барбершопи, спортивні студії та інші сервіси для щоденного комфорту мешканців. Поруч із комплексом школи та дитячі садки, медичні заклади та аптеки, банківські відділення, торгові центри, спортивні та рекреаційні зони.\nГоловною перевагою локації є безпосередня близькість до озера Тельбін та паркових зон. Усього за кілька хвилин пішки розташовані парк Тельбін і парк Вербовий Гай - ідеальні місця для прогулянок, ранкових пробіжок і відпочинку на природі.\nЗавдяки зручній транспортній розвʼязці дорога до центру Києва займає близько 15 хвилин автомобілем. Поруч розташовані зупинки громадського транспорту, а міст Патона забезпечує швидке сполучення з правим берегом столиці.\nУсе необхідне для комфортного життя - поруч: озеро Тельбін, супермаркети, салони краси, барбершоп, студія йоги, пекарня, ресторани та кавʼярні, відділення банків, лікарня і аптеки, дитячий садок та школа, дитячі майданчики.",
                    'stats' => [
                        ['label' => 'Будинки', 'value' => '3'],
                        ['label' => 'Поверхи', 'value' => '25'],
                        ['label' => 'Квартири', 'value' => '450'],
                        ['label' => 'Паркувальні місця', 'value' => '350'],
                        ['label' => 'Гостьова стоянка', 'value' => '50 місць'],
                        ['label' => 'Комерційні приміщення', 'value' => '1 165 м²'],
                    ],
                    'specs' => $this->specsUk([
                        'ceiling' => '3,30 м',
                        'facade' => 'Вентильований з використанням мінераловатного утеплювача, керамограніт та декоративна штукатурка',
                        'walls' => 'Цегла 2NF, товщина 250 мм',
                        'partitions' => 'Повнотіла цегла, товщина 250 мм',
                        'windows' => 'Rehau Synego 80 мм, енергозберігаючі вікна з двокамерним склопакетом, мікропровітрюванням та алюмінієвою накладкою',
                        'heating' => 'Газова дахова котельня',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Повна оплата:', 'text' => 'Знижка 10% від вартості квартири при 100% оплаті.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                        ['heading' => 'єОселя:', 'text' => 'Оплата за державною програмою «єОселя».', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                    ],
                ],
                'en' => [
                    'title' => 'Yu. Shumskoho',
                    'tagline' => 'A comfort-class residential complex by Lake Telbin',
                    'class_label' => 'comfort class',
                    'location' => 'Kyiv, Dniprovskyi district, 1-A Yu. Shumskoho St',
                    'excerpt' => "Yu. Shumskoho is a comfort-class residential complex in the Dniprovskyi district of Kyiv, next to Lake Telbin — one of the favourite recreation spots on the left bank of the capital.\nThe complex consists of 3 modern 25-storey buildings housing 450 apartments. The project is created for those who want to combine the comfort of city living with proximity to nature and recreation areas.\nThe complex was built using monolithic frame technology and commissioned in 2010. This means it is already fully formed: the infrastructure is running, the courtyards are landscaped, and future residents can assess the real build quality and the atmosphere of the district before buying.\nThe buildings include 1,165 m² of commercial premises, forming a comfortable internal infrastructure for residents — from everyday goods stores to services and food outlets on the ground floors.\nA particular advantage is the well-planned parking system: residents have two underground car parks for 350 vehicles, plus a guest parking area with 50 spaces. This removes the problem of finding a parking spot that is typical of dense urban development.\nThe grounds are arranged for comfortable everyday living: a cosy inner courtyard, children's playgrounds and areas for walking and rest create a calm and safe space for the whole family.",
                    'infrastructure_text' => "Everything needed for comfortable living is within walking distance. Supermarkets, everyday goods stores, bakeries, cafes, restaurants, beauty salons, barbershops, sports studios and other everyday services operate on and next to the grounds. Schools and kindergartens, medical facilities and pharmacies, bank branches, shopping centres and sports and recreation areas are all nearby.\nThe main advantage of the location is its immediate proximity to Lake Telbin and the park areas. Telbin Park and Verbovyi Hai Park are just a few minutes' walk away — ideal places for walks, morning runs and outdoor recreation.\nThanks to convenient transport links, driving to the centre of Kyiv takes about 15 minutes. Public transport stops are nearby, and the Paton Bridge provides a fast connection to the right bank of the capital.\nEverything needed for comfortable living is close by: Lake Telbin, supermarkets, beauty salons, a barbershop, a yoga studio, a bakery, restaurants and cafes, bank branches, a hospital and pharmacies, a kindergarten and school, children's playgrounds.",
                    'stats' => [
                        ['label' => 'Buildings', 'value' => '3'],
                        ['label' => 'Floors', 'value' => '25'],
                        ['label' => 'Apartments', 'value' => '450'],
                        ['label' => 'Parking spaces', 'value' => '350'],
                        ['label' => 'Guest parking', 'value' => '50 spaces'],
                        ['label' => 'Commercial space', 'value' => '1,165 m²'],
                    ],
                    'specs' => $this->specsEn([
                        'ceiling' => '3.30 m',
                        'facade' => 'Ventilated, with mineral wool insulation, ceramic granite and decorative plaster',
                        'walls' => '2NF brick, 250 mm thick',
                        'partitions' => 'Solid brick, 250 mm thick',
                        'windows' => 'Rehau Synego 80 mm, energy-efficient windows with double glazing, micro-ventilation and an aluminium overlay',
                        'heating' => 'Gas rooftop boiler house',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Full payment:', 'text' => '10% discount off the apartment price on 100% payment.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                        ['heading' => 'eOselya:', 'text' => 'Payment under the state eOselya programme.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                    ],
                ],
            ],
        ];
    }

    protected function willbe(): array
    {
        $dir = 'assets/images/projects/willbe/gallery/';

        return [
            'slug' => 'willbe',
            'latitude' => 50.236291,
            'longitude' => 30.6428625,
            'main' => 'assets/images/projects/willbe.jpg',
            'hero' => [
                $dir . 'wllbe-1.webp',
                $dir . 'wllbe-2.webp',
                $dir . 'wllbe-3.webp',
            ],
            'gallery' => [
                $dir . 'wllbe-4.webp',
                $dir . 'wllbe-5.webp',
                $dir . 'wllbe-6.webp',
                $dir . 'wllbe-7.webp',
                $dir . 'park-scaled.jpg',
                $dir . '2023-12-20_23-28-06.png',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'ЖК Willbe Green Residence',
                    'tagline' => 'Заміський житловий комплекс біля соснового лісу',
                    'class_label' => 'бізнес клас',
                    'location' => 'Київська область, Обухівський район, смт. Козин, вул. Шевченка, земельна ділянка №3',
                    'excerpt' => "Willbe Green Residence - заміський житловий комплекс бізнес-класу, розташований у Конча-Заспі, одному з найзеленіших та найпрестижніших районів поблизу Києва.\nПроєкт створено для тих, хто прагне жити в єдності з природою, не відмовляючись від переваг міської інфраструктури. Willbe - це можливість бути поруч із містом, залишаючись далеко від шуму, метушні та щоденного стресу.\nКомплекс включає 2 чотириповерхові будинки на 6 секцій, у яких передбачено 130 квартир бізнес-класу. Willbe реалізується на земельній ділянці площею 1,32 га та доповнений продуманою внутрішньою інфраструктурою для комфортного життя.\nМалоповерховість - принципове рішення проєкту. Чотири поверхи замість багатоповерхових будинків зберігають приватність, природне освітлення та відчуття власного, а не масового простору.\nПобутовий комфорт продумано до дрібниць: 184 паркувальні місця, 146 індивідуальних комор для сезонних речей та спортивного спорядження, а також 1 325 м² комерційних приміщень із сервісами для щоденних потреб просто на території комплексу.\nОточення комплексу формує унікальну атмосферу приватності та спокою: сосновий ліс, свіже повітря, природна тиша та близькість до рекреаційних зон Конча-Заспи. Це сучасна екорезиденція, де природа, архітектура та комфорт формують нову якість заміського життя.",
                    'infrastructure_text' => "Willbe Green Residence створено за принципом автономного житлового середовища, де все необхідне для комфортного життя знаходиться безпосередньо на території комплексу.\nЗакритий двір, вільний від автомобілів, забезпечує безпечний та приватний простір для мешканців - місце, де комфортно відпочивати, проводити час із родиною та спілкуватися із сусідами-однодумцями.\nНа території комплексу передбачені: майданчик для відпочинку, зона барбекю, дитячі ігрові майданчики, тренувальний майданчик, зона для тимчасового паркування велосипедів, підземний паркінг із комфортним заїздом та виїздом.\nКомерційна інфраструктура Willbe охоплює сервіси для щоденного комфорту мешканців: ресторан, кавʼярню, мінімаркет, аптеку, стоматологію, салон краси, барбершоп, веломайстерню, поштові сервіси та поштомати.\nПоруч розташовані супермаркети, спортивні клуби, кінні комплекси, річка Козинка, прогулянкові маршрути та екологічні стежки для відпочинку на природі. Окрему увагу приділено комфорту всіх членів родини, включно з домашніми улюбленцями - на території комплексу передбачені спеціальні зони догляду за тваринами.\nWillbe - приватний простір для життя, відпочинку та відновлення, де кожна деталь продумана для щоденного комфорту.",
                    'stats' => [
                        ['label' => 'Будинки', 'value' => '2'],
                        ['label' => 'Секції', 'value' => '6'],
                        ['label' => 'Поверхи', 'value' => '4'],
                        ['label' => 'Квартири', 'value' => '130'],
                        ['label' => 'Паркувальні місця', 'value' => '184'],
                        ['label' => 'Індивідуальні комори', 'value' => '146'],
                        ['label' => 'Земельна ділянка', 'value' => '1,32 га'],
                        ['label' => 'Комерційних приміщень', 'value' => '1 325 м²'],
                    ],
                    'specs' => $this->specsUk([
                        'ceiling' => '1-й будинок: 3-4,1 м; 2-й будинок: 3-3,6 м',
                        'facade' => 'Вентильований з використанням мінераловатного утеплювача 150 мм, керамогранітної плити та HPL',
                        'walls' => 'Повнотіла цегла, товщина 250 мм',
                        'partitions' => 'Повнотіла цегла, товщина 250 мм',
                        'windows' => 'Rehau Synego 80 мм, енергозберігаючі вікна з двокамерним склопакетом, мікропровітрюванням та алюмінієвою накладкою',
                        'heating' => 'Індивідуальна дахова газова котельня',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Повна оплата:', 'text' => 'Знижка 10% від вартості квартири при 100% оплаті.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                    ],
                ],
                'en' => [
                    'title' => 'Willbe Green Residence',
                    'tagline' => 'A suburban residential complex by the pine forest',
                    'class_label' => 'business class',
                    'location' => 'Kyiv region, Obukhiv district, Kozyn, Shevchenka St, land plot No. 3',
                    'excerpt' => "Willbe Green Residence is a business-class suburban residential complex in Koncha-Zaspa, one of the greenest and most prestigious areas near Kyiv.\nThe project is created for those who want to live in unity with nature without giving up the advantages of urban infrastructure. Willbe is the chance to be close to the city while staying far from noise, bustle and everyday stress.\nThe complex comprises 2 four-storey buildings with 6 sections housing 130 business-class apartments. Willbe is being built on a 1.32 ha land plot and is complemented by a well-planned internal infrastructure for comfortable living.\nLow-rise is a deliberate decision. Four storeys instead of high-rise blocks preserve privacy, natural light and the feeling of a space that is your own rather than mass-produced.\nEveryday comfort is thought through in detail: 184 parking spaces, 146 private storage rooms for seasonal items and sports equipment, and 1,325 m² of commercial premises with services for daily needs right on the grounds.\nThe surroundings create a unique atmosphere of privacy and calm: pine forest, fresh air, natural quiet and proximity to the recreation areas of Koncha-Zaspa. This is a modern eco-residence where nature, architecture and comfort form a new quality of suburban life.",
                    'infrastructure_text' => "Willbe Green Residence is designed as a self-sufficient residential environment, where everything needed for comfortable living is located directly on the grounds.\nA closed, car-free courtyard provides a safe and private space for residents — a place to relax, spend time with family and socialise with like-minded neighbours.\nThe grounds include a rest area, a barbecue zone, children's playgrounds, a training ground, a short-stay bicycle parking area and an underground car park with convenient entry and exit.\nWillbe's commercial infrastructure covers everyday services for residents: a restaurant, a cafe, a mini-market, a pharmacy, a dental clinic, a beauty salon, a barbershop, a bicycle workshop, postal services and parcel lockers.\nSupermarkets, sports clubs, equestrian complexes, the Kozynka river, walking routes and eco-trails for outdoor recreation are all nearby. Special attention is paid to the comfort of every family member, including pets — dedicated pet care areas are provided on the grounds.\nWillbe is a private space for living, rest and recovery, where every detail is thought through for everyday comfort.",
                    'stats' => [
                        ['label' => 'Buildings', 'value' => '2'],
                        ['label' => 'Sections', 'value' => '6'],
                        ['label' => 'Floors', 'value' => '4'],
                        ['label' => 'Apartments', 'value' => '130'],
                        ['label' => 'Parking spaces', 'value' => '184'],
                        ['label' => 'Private storage rooms', 'value' => '146'],
                        ['label' => 'Land plot', 'value' => '1.32 ha'],
                        ['label' => 'Commercial space', 'value' => '1,325 m²'],
                    ],
                    'specs' => $this->specsEn([
                        'ceiling' => 'Building 1: 3-4.1 m; Building 2: 3-3.6 m',
                        'facade' => 'Ventilated, with 150 mm mineral wool insulation, ceramic granite tiles and HPL',
                        'walls' => 'Solid brick, 250 mm thick',
                        'partitions' => 'Solid brick, 250 mm thick',
                        'windows' => 'Rehau Synego 80 mm, energy-efficient windows with double glazing, micro-ventilation and an aluminium overlay',
                        'heating' => 'Individual gas rooftop boiler house',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Full payment:', 'text' => '10% discount off the apartment price on 100% payment.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                    ],
                ],
            ],
        ];
    }

    protected function underhills(): array
    {
        $dir = 'assets/images/projects/underhills/gallery/';

        return [
            'slug' => 'underhills',
            'latitude' => 50.245861,
            'longitude' => 30.54825,
            'main' => 'assets/images/projects/underhills.jpg',
            'hero' => [
                $dir . 'cam1-scaled.jpg',
                $dir . 'cam2-scaled.jpg',
                $dir . 'cam3-scaled.jpg',
            ],
            'gallery' => [
                $dir . 'cam5-scaled.jpg',
                $dir . 'cam6-scaled.jpg',
                $dir . 'cam10-scaled.jpg',
                $dir . 'cam13-scaled.jpg',
                $dir . 'cam14-scaled.jpg',
                $dir . 'cam17-scaled.jpg',
            ],
            'translations' => [
                'uk' => [
                    'title' => 'ЖК UnderHills Lake Residence',
                    'tagline' => 'Сучасне екомістечко нового покоління поблизу Києва',
                    'class_label' => 'комфорт та бізнес клас',
                    'location' => 'Київська область, Обухівський район, с. Підгірці, вул. Лугова',
                    'excerpt' => "UnderHills Lake Residence - масштабний заміський житловий комплекс комфорт та бізнес-класу, що реалізується в історичній місцевості села Підгірці - всього 20 хвилин автомобілем від центру Києва.\nПроєкт охоплює територію понад 30 гектарів і створює новий формат життя, де сучасна архітектура гармонійно поєднується з природним середовищем. Комплекс оточений мальовничими пагорбами, власним природним озером, водними каналами та великим парком із прогулянковими алеями. Все це створює комфортний простір для життя, відпочинку та активного дозвілля.\nЗагальна концепція передбачає будівництво 58 малоповерхових будинків, 40 таунхаусів, понад 2 250 квартир і розвиненої внутрішньої інфраструктури. Для мешканців передбачено понад 3 300 паркомісць, близько 2 000 індивідуальних комор та майже 9 000 м² комерційних приміщень.\nПри такому масштабі забудова залишається камерною: чотири поверхи, 68 секцій та формат малоповерхового містечка замість щільних висоток. Саме це дозволяє зберегти приватність і людський масштаб простору навіть на 30 гектарах.\nПерша черга будівництва (Д1) включає 6 чотириповерхових будинків на 263 квартири на ділянці 2,47 га, з 259 паркомісцями, 198 коморами та 1 530 м² комерційних приміщень. Наразі вона перебуває на завершальному етапі проєктування: проходять необхідні погодження та будівельна експертиза.",
                    'infrastructure_text' => "Комплекс буде побудовано за принципом самодостатнього житлового простору, де все необхідне для комфортного життя знаходиться в межах комплексу та поруч із ним.\nЗакрита територія, двори без автомобілів та продумане зонування забезпечують безпечне середовище для мешканців, а велика кількість громадських просторів створює умови для активного відпочинку та спілкування.\nУ межах UnderHills передбачено: власне природне озеро та мережа водних каналів, прогулянкова алея, школа та дитячий садочок, спортивні майданчики, великий торгівельний центр та ресторан.\nПоруч із комплексом розташовані популярні місця для відпочинку та щоденного дозвілля: блакитне озеро, аутлет-містечко «Мануфактура», кінотеатр «Батерфляй», ТРЦ «МегаМаркет» та спортивно-рекреаційний комплекс Olympic Village.\nЗавдяки зручному розташуванню біля Новообухівської траси мешканці зможуть швидко дістатися до Києва - що дозволяє поєднувати переваги заміського життя з доступністю всієї необхідної міської інфраструктури.\nВсе необхідне знаходиться поруч: дитячий садок на 60 місць, гімназія на 288 місць, торгівельний центр 3 000 м², спортивні майданчики 1 га, власне природне озеро 2 га, природні водні канали 1 100 п.м., ресторан 500 м², прогулянкова центральна алея 1 000 п.м.",
                    'stats' => [
                        ['label' => 'Будинки', 'value' => '58'],
                        ['label' => 'Секції', 'value' => '68'],
                        ['label' => 'Поверхи', 'value' => '4'],
                        ['label' => 'Квартири', 'value' => '2 250'],
                        ['label' => 'Таунхауси', 'value' => '40'],
                        ['label' => 'Паркувальні місця', 'value' => '3 300'],
                        ['label' => 'Комори', 'value' => '2 000'],
                        ['label' => 'Земельна ділянка', 'value' => '30 га'],
                        ['label' => 'Комерційних приміщень', 'value' => '8 980 м²'],
                    ],
                    'specs' => $this->specsUk([
                        'ceiling' => '1-й поверх - 3,3 м; 2-4 поверх - 3 м',
                        'facade' => 'Комбінований (мокрий та вентильований) з використанням мінераловатного утеплювача 150 мм, керамограніт та HPL',
                        'walls' => 'Повнотіла цегла, товщина 250 мм',
                        'partitions' => 'Повнотіла цегла, товщина 250 мм',
                        'windows' => 'Енергозберігаючі вікна з двокамерним склопакетом та алюмінієвою зовнішньою накладкою',
                        'heating' => 'Індивідуальна газова котельня',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Повна оплата:', 'text' => 'Знижка 10% від вартості квартири при 100% оплаті.', 'cta_label' => 'Дізнатися більше', 'cta_url' => '#contacts'],
                    ],
                ],
                'en' => [
                    'title' => 'UnderHills Lake Residence',
                    'tagline' => 'A modern next-generation eco-town near Kyiv',
                    'class_label' => 'comfort and business class',
                    'location' => 'Kyiv region, Obukhiv district, Pidhirtsi, Luhova St',
                    'excerpt' => "UnderHills Lake Residence is a large-scale suburban residential complex of comfort and business class, being built in the historic area of the village of Pidhirtsi — just 20 minutes by car from the centre of Kyiv.\nThe project covers over 30 hectares and creates a new format of living, where modern architecture blends harmoniously with the natural environment. The complex is surrounded by picturesque hills, its own natural lake, water canals and a large park with walking alleys. All of this creates a comfortable space for living, rest and active leisure.\nThe overall concept provides for 58 low-rise buildings, 40 townhouses, over 2,250 apartments and a well-developed internal infrastructure. Residents will have over 3,300 parking spaces, around 2,000 private storage rooms and almost 9,000 m² of commercial premises.\nDespite this scale, the development stays intimate: four storeys, 68 sections and the format of a low-rise town instead of dense high-rises. This is what preserves privacy and a human scale of space even across 30 hectares.\nThe first construction phase (D1) includes 6 four-storey buildings with 263 apartments on a 2.47 ha plot, with 259 parking spaces, 198 storage rooms and 1,530 m² of commercial premises. It is currently at the final design stage: the necessary approvals and construction expertise are underway.",
                    'infrastructure_text' => "The complex will be built on the principle of a self-sufficient residential space, where everything needed for comfortable living is within the complex and right next to it.\nA closed territory, car-free courtyards and well-planned zoning provide a safe environment for residents, while the large number of public spaces creates conditions for active recreation and socialising.\nWithin UnderHills there will be: its own natural lake and a network of water canals, a walking alley, a school and a kindergarten, sports grounds, a large shopping centre and a restaurant.\nPopular places for recreation and everyday leisure are located next to the complex: the Blue Lake, the Manufactura outlet village, the Butterfly cinema, the MegaMarket shopping centre and the Olympic Village sports and recreation complex.\nThanks to the convenient location by the Novoobukhivska highway, residents will be able to reach Kyiv quickly — combining the advantages of suburban living with access to all the necessary city infrastructure.\nEverything you need is nearby: a kindergarten for 60 children, a gymnasium for 288 pupils, a 3,000 m² shopping centre, 1 ha of sports grounds, a 2 ha natural lake, 1,100 linear metres of natural water canals, a 500 m² restaurant and a 1,000 linear metre central walking alley.",
                    'stats' => [
                        ['label' => 'Buildings', 'value' => '58'],
                        ['label' => 'Sections', 'value' => '68'],
                        ['label' => 'Floors', 'value' => '4'],
                        ['label' => 'Apartments', 'value' => '2,250'],
                        ['label' => 'Townhouses', 'value' => '40'],
                        ['label' => 'Parking spaces', 'value' => '3,300'],
                        ['label' => 'Storage rooms', 'value' => '2,000'],
                        ['label' => 'Land plot', 'value' => '30 ha'],
                        ['label' => 'Commercial space', 'value' => '8,980 m²'],
                    ],
                    'specs' => $this->specsEn([
                        'ceiling' => '1st floor — 3.3 m; 2nd-4th floors — 3 m',
                        'facade' => 'Combined (wet and ventilated), with 150 mm mineral wool insulation, ceramic granite and HPL',
                        'walls' => 'Solid brick, 250 mm thick',
                        'partitions' => 'Solid brick, 250 mm thick',
                        'windows' => 'Energy-efficient windows with double glazing and an external aluminium overlay',
                        'heating' => 'Individual gas boiler house',
                    ]),
                    'purchase_terms' => [
                        ['heading' => 'Full payment:', 'text' => '10% discount off the apartment price on 100% payment.', 'cta_label' => 'Learn more', 'cta_url' => '#contacts'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Технічні характеристики мають однаковий набір рядків і порядок на всіх
     * проєктах — відрізняються лише значення. Рядки без значення пропускаємо.
     */
    protected function specsUk(array $values): array
    {
        return $this->buildSpecs($values, [
            'technology' => ['Технологія будівництва', 'Монолітно-каркасна'],
            'ceiling' => ['Висота стель', null],
            'facade' => ['Фасад', null],
            'walls' => ['Зовнішні стіни', null],
            'partitions' => ['Внутрішні перегородки', null],
            'windows' => ['Вікна', null],
            'heating' => ['Опалення', null],
            'elevators' => ['Ліфти', 'Швидкісні і безшумні з технологією плавного руху'],
        ]);
    }

    protected function specsEn(array $values): array
    {
        return $this->buildSpecs($values, [
            'technology' => ['Construction technology', 'Monolithic frame'],
            'ceiling' => ['Ceiling height', null],
            'facade' => ['Facade', null],
            'walls' => ['Exterior walls', null],
            'partitions' => ['Interior partitions', null],
            'windows' => ['Windows', null],
            'heating' => ['Heating', null],
            'elevators' => ['Elevators', 'High-speed and quiet, with smooth-motion technology'],
        ]);
    }

    protected function buildSpecs(array $values, array $schema): array
    {
        $specs = [];

        foreach ($schema as $key => [$label, $default]) {
            $value = $values[$key] ?? $default;

            if ($value === null || $value === '') {
                continue;
            }

            $specs[] = ['label' => $label, 'value' => $value];
        }

        return $specs;
    }
}
