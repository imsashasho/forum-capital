<?php

namespace Database\Seeders;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Constructions\Models\ConstructionTranslation;
use Illuminate\Database\Seeder;

/**
 * Доповнює проєкти відсутніми полями: specs, infrastructure_text.
 *
 * Ідемпотентний: оновлює тільки ті поля, яких бракує (або перезаписує
 * при повторному запуску). Не створює нових записів.
 */
class ProjectFieldsFillerSeeder extends Seeder
{
    public function run(): void
    {
        $updates = [
            // ── Luxberry: додати infrastructure_text ──
            'luxberry' => [
                'uk' => [
                    'infrastructure_text' => "На території комплексу розташований громадський кластер із дитячим клубом, рестораном, сауною та салоном краси. Вільні комерційні площі створять ідеальний простір для коворкінгу або ведення власного бізнесу. На покрівлі кластеру передбачені спортивні майданчики з м'яким покриттям, простір для танців і занять йогою, літній кінотеатр під навісом — перголою.\n\nКомплекс створений з метою забезпечити закриту інфраструктуру та двір без автомобілів для однодумців-сусідів. Кругова маршрутна доріжка для катання на роликах, велосипедах або неспішної прогулянки прокладена по території комплексу. Тут все облаштовано як для проведення затишних сімейних свят, так і для ведення успішного бізнесу.",
                ],
                'en' => [
                    'infrastructure_text' => "On the territory of the complex there is a public cluster with a children's club, a restaurant, a sauna and a beauty salon. Free commercial spaces will create an ideal space for co-working or running your own business. Several sports grounds are provided on the roof of the cluster, and a circular route for roller skating, cycling or a leisurely walk will be laid on the territory of the complex.\n\nThe complex is designed to provide a closed-off infrastructure and car-free courtyard for like-minded neighbors. The area is equipped for both hosting cozy family celebrations and running successful business.",
                ],
            ],

            // ── Kakhovska: додати specs (UK/EN) ──
            'kakhovska' => [
                'uk' => [
                    'specs' => [
                        ['label' => 'Технологія будівництва', 'value' => 'монолітно-каркасна'],
                        ['label' => 'Зовнішні стіни', 'value' => 'газоблок із зовнішнім утепленням базальтовою ватою та декоративною штукатуркою.'],
                        ['label' => 'Міжквартирні перегородки', 'value' => 'цегляні, товщиною 250 мм.'],
                        ['label' => 'Міжкімнатні перегородки', 'value' => 'керамзитобетонні блоки.'],
                        ['label' => 'Перекриття', 'value' => 'монолітне залізобетонне.'],
                        ['label' => 'Фасади', 'value' => 'утеплення базальтовою ватою, оздоблення декоративною штукатуркою по сітці.'],
                        ['label' => 'Вікна', 'value' => 'металопластикові з двокамерними склопакетами; на 25–26 поверхах — імпостно-рігельна система з енергозберігаючими склопакетами.'],
                        ['label' => 'Опалення', 'value' => 'централізоване від міської тепломережі.'],
                        ['label' => 'Висота поверху', 'value' => 'типовий — 3,0 м; 25–26 поверхи — 3,3 м.'],
                        ['label' => 'Ліфти', 'value' => '3 ліфти у кожному під\'їзді (один — 1000 кг, два — по 630 кг).'],
                        ['label' => 'Стан квартир', 'value' => 'цементно-піщана стяжка («плаваюча підлога»), в санвузлах — гідроізоляція та стяжка; стіни та стелі без оздоблення.'],
                    ],
                ],
                'en' => [
                    'specs' => [
                        ['label' => 'Construction technology', 'value' => 'monolithic frame construction.'],
                        ['label' => 'Exterior walls', 'value' => 'aerated concrete blocks with external basalt wool insulation and decorative plaster.'],
                        ['label' => 'Inter-apartment partitions', 'value' => 'brick, 250 mm thick.'],
                        ['label' => 'Interior partitions', 'value' => 'expanded clay concrete blocks.'],
                        ['label' => 'Floor slabs', 'value' => 'monolithic reinforced concrete.'],
                        ['label' => 'Facades', 'value' => 'basalt wool insulation, decorative render on mesh.'],
                        ['label' => 'Windows', 'value' => 'uPVC with double-chamber glazing units; floors 25–26 feature post-and-beam curtain walling with energy-saving glazing.'],
                        ['label' => 'Heating', 'value' => 'centralised from the city heating network.'],
                        ['label' => 'Floor height', 'value' => 'standard — 3.0 m; floors 25–26 — 3.3 m.'],
                        ['label' => 'Elevators', 'value' => '3 elevators per entrance (one 1000 kg, two 630 kg each).'],
                        ['label' => 'Apartment finish', 'value' => 'cement-sand screed (floating floor), waterproofing and screed in bathrooms; walls and ceilings unfinished.'],
                    ],
                ],
            ],

            // ── Willbe: додати infrastructure_text ──
            'willbe' => [
                'uk' => [
                    'infrastructure_text' => "На території WILLBE розмістилась інфраструктура на будь-який смак: ресторан для дітей та дорослих, барбершоп для чоловіків та салон краси для жінок, аптека та стоматологія. Магазин-велолавка, мийка лап для домашніх улюбленців, кав'ярня та мінімаркет. Також є приміщення для охорони та водіїв, поштові сервіси.\n\nДля комфорту мешканців створена закрита інфраструктура та двір без автомобілів для однодумців-сусідів. Тут все облаштовано як для проведення затишних сімейних свят, так і для ведення успішного бізнесу.",
                ],
                'en' => [
                    'infrastructure_text' => "On the territory of WILL BE there is an infrastructure for every taste: a restaurant for children and adults, a barbershop for men and a beauty salon for women, a pharmacy and dentistry. A bike shop, paw washes for pets, a coffee shop and minimarket. There are also rooms for security and drivers, postal services.\n\nFor the comfort of residents, a closed infrastructure and a car-free courtyard for like-minded neighbors have been created. Everything here is equipped both for holding cozy family holidays and for running a successful business.",
                ],
            ],

            // ── UnderHills: додати infrastructure_text ──
            'underhills' => [
                'uk' => [
                    'infrastructure_text' => "На території UnderHills Lake Residence передбачений широкий спектр інфраструктури: дитячий садок на 60 місць, школа на 288 учнів, торгівельний центр площею 3 000 м², ресторан 500 м² та мережа комерційних приміщень загальною площею 8 980 м².\n\nЦентральна прогулянкова алея довжиною 1 000 п.м., спортивні майданчики на площі 1 га та власне природне озеро 2 га із водними каналами створюють унікальний простір для відпочинку. Комплекс має повністю автономну інженерну інфраструктуру: 9 артезіанських свердловин, газову котельню потужністю 14 МВт, 12 трансформаторних підстанцій (5 МВт) та очисні споруди продуктивністю 2 000 м³/добу.",
                ],
                'en' => [
                    'infrastructure_text' => "UnderHills Lake Residence territory features a full range of infrastructure: a kindergarten for 60 children, a school for 288 students, a 3,000 m² shopping centre, a 500 m² restaurant and a network of commercial premises totalling 8,980 m².\n\nThe 1,000-metre central promenade, sports grounds covering 1 hectare, and a 2-hectare natural lake with water channels create a unique recreation space. The complex has a fully autonomous engineering infrastructure: 9 artesian wells, a 14 MW gas boiler house, 12 transformer substations (5 MW) and wastewater treatment facilities with a capacity of 2,000 m³/day.",
                ],
            ],

            // ── Shumskoho: додати specs та infrastructure_text (UK/EN) ──
            'shumskoho' => [
                'uk' => [
                    'specs' => [
                        ['label' => 'Технологія будівництва', 'value' => 'монолітно-каркасна.'],
                        ['label' => 'Конструктив', 'value' => 'монолітний залізобетонний каркас із вільним плануванням квартир.'],
                        ['label' => 'Опалення', 'value' => 'власна газова котельня.'],
                        ['label' => 'Висота стель', 'value' => '3,0 м.'],
                        ['label' => 'Паркінг', 'value' => '2 підземних багаторівневих паркінга на 350 місць, подвійного призначення з можливістю використання в якості укриття.'],
                        ['label' => 'Гостьовий паркінг', 'value' => '50 місць.'],
                        ['label' => 'Територія', 'value' => 'закрита територія з контрольованим доступом через шлагбаум, відеонагляд 24/7.'],
                        ['label' => 'Розташування', 'value' => 'біля озера Тельбін із парковою зоною; 15 хвилин до центру міста.'],
                    ],
                ],
                'en' => [
                    'specs' => [
                        ['label' => 'Construction technology', 'value' => 'monolithic frame construction.'],
                        ['label' => 'Structure', 'value' => 'monolithic reinforced concrete frame with open-plan apartments.'],
                        ['label' => 'Heating', 'value' => 'own gas boiler house.'],
                        ['label' => 'Ceiling height', 'value' => '3.0 m.'],
                        ['label' => 'Parking', 'value' => '2 underground multi-level car parks for 350 spaces, dual-purpose with possibility of being used as a shelter.'],
                        ['label' => 'Guest parking', 'value' => '50 spaces.'],
                        ['label' => 'Territory', 'value' => 'gated community with controlled access via barrier, 24/7 video surveillance.'],
                        ['label' => 'Location', 'value' => 'next to Lake Telbin with a park area; 15 minutes to the city centre.'],
                    ],
                    'infrastructure_text' => "The complex has 2 underground multi-level parking lots, guest parking for 50 cars.\n\nWithin walking distance of food stores, shopping centers, restaurants, a large number of shops, schools, kindergartens, clinics, etc.\n\nQuiet and cozy courtyard, friendly neighbors, near places for recreation and parking.\n\nConvenient transport interchange — 15 minutes to the city center by public transport.",
                ],
            ],
        ];

        foreach ($updates as $slug => $locales) {
            $construction = Construction::query()->where('slug', $slug)->first();
            if (! $construction) {
                $this->command?->warn("ProjectFieldsFillerSeeder: '{$slug}' не знайдено, пропуск.");
                continue;
            }

            foreach ($locales as $locale => $fields) {
                $translation = ConstructionTranslation::query()
                    ->where('construction_id', $construction->id)
                    ->where('locale', $locale)
                    ->first();

                if (! $translation) {
                    $this->command?->warn("ProjectFieldsFillerSeeder: '{$slug}' / {$locale} — переклад не знайдено, пропуск.");
                    continue;
                }

                $translation->fill($fields);
                $translation->save();

                $this->command?->info("ProjectFieldsFillerSeeder: '{$slug}' / {$locale} — оновлено " . implode(', ', array_keys($fields)));
            }
        }
    }
}
