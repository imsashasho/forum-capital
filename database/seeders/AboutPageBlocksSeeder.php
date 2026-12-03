<?php

namespace Database\Seeders;

use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use App\Modules\Pages\Models\PageBlockTranslation;
use App\Modules\Pages\Support\PageBlocks\PageBlockTypes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class AboutPageBlocksSeeder extends Seeder
{
    public function run(): void
    {
        Cache::flush();

        $page = Page::firstOrCreate(
            ['slug' => 'about'],
            [
                'key' => 'about',
                'title' => ['uk' => 'Про нас', 'en' => 'About'],
                'render_mode' => PageRenderMode::Hybrid->value,
                'view_path' => 'pages/about.blade.php',
                'is_active' => true,
                'is_deletable' => false,
            ]
        );

        $page->update([
            'render_mode' => PageRenderMode::Hybrid->value,
            'view_path' => 'pages/about.blade.php',
            'is_active' => true,
        ]);

        // Remove old blocks for about page to refresh with clean structure
        PageBlock::where('page_id', $page->id)->delete();

        $blocks = [
            [
                'type' => PageBlockTypes::ABOUT_HERO,
                'key' => 'about_hero',
                'label' => 'Головний екран (Hero)',
                'position' => 1,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Про нас',
                    'text' => 'Створюємо високоліквідні обʼєкти нерухомості, де кожна деталь підпорядкована ергономіці та сучасному стилю життя.',
                    'poster' => 'assets/images/hero-poster.jpg',
                    'video' => 'assets/images/hero.mp4',
                ],
                'data_en' => [
                    'title' => 'About Us',
                    'text' => 'We create highly liquid real estate objects where every detail is subject to ergonomics and modern lifestyle.',
                    'poster' => 'assets/images/hero-poster.jpg',
                    'video' => 'assets/images/hero.mp4',
                ],
            ],
            [
                'type' => PageBlockTypes::ABOUT_GRID,
                'key' => 'about_grid',
                'label' => 'Про компанію та мозаїка об\'єктів',
                'position' => 2,
                'is_active' => true,
                'data_uk' => [
                    'intro_text_1' => 'З 2016 року девелоперська компанія Forum Capital втілює в життя проєкти, що задають нові стандарти на ринку нерухомості.',
                    'intro_text_2' => 'Наша команда обʼєднує провідних архітекторів, інженерів, фінансистів, експертів з управління проєктами, а також власні служби технічного нагляду, експлуатації, комерційного та юридичного супроводу. Нас драйвить спільна мета — створювати прогресивні обʼєкти, де бездоганна архітектурна концепція гармонійно поєднується з розвиненою інфраструктурою та реальними потребами сучасної людини.',
                    'items' => [
                        ['type' => 'card', 'text' => 'InterContinental Kyiv', 'image' => 'assets/images/about/intercontinental.jpg'],
                        ['type' => 'card', 'text' => 'Fairmont Grand Hotel Kyiv', 'image' => 'assets/images/about/fairmont.jpg'],
                        ['type' => 'label', 'text' => 'П’ятизіркові готелі', 'image' => ''],
                        ['type' => 'empty', 'text' => '', 'image' => ''],
                        ['type' => 'label', 'text' => 'Бутік та дизайн готелі', 'image' => ''],
                        ['type' => 'card', 'text' => 'Riviera House', 'image' => 'assets/images/about/riviera.jpg'],
                        ['type' => 'card', 'text' => 'Alfavito Hotel Kyiv', 'image' => 'assets/images/about/alfavito.jpg'],
                        ['type' => 'card', 'text' => '11 Mirrors Design Hotel Kyiv', 'image' => 'assets/images/about/mirrors.jpg'],
                        ['type' => 'card', 'text' => 'Бізнес-центр Leonardo', 'image' => 'assets/images/about/leonardo.jpg'],
                        ['type' => 'card', 'text' => 'Торговий центр 4ROOM', 'image' => 'assets/images/about/fourroom.jpg'],
                        ['type' => 'label', 'text' => 'Комерційна нерухомість', 'image' => ''],
                        ['type' => 'card', 'text' => 'Будівля Вищої ради правосуддя', 'image' => 'assets/images/about/justice.jpg'],
                    ],
                ],
                'data_en' => [
                    'intro_text_1' => 'Since 2016, Forum Capital development company has been realizing projects that set new standards in the real estate market.',
                    'intro_text_2' => 'Our team unites leading architects, engineers, financiers, project management experts, as well as in-house technical supervision, operation, commercial and legal support services. We are driven by a shared goal to create progressive objects where an impeccable architectural concept seamlessly blends with developed infrastructure.',
                    'items' => [
                        ['type' => 'card', 'text' => 'InterContinental Kyiv', 'image' => 'assets/images/about/intercontinental.jpg'],
                        ['type' => 'card', 'text' => 'Fairmont Grand Hotel Kyiv', 'image' => 'assets/images/about/fairmont.jpg'],
                        ['type' => 'label', 'text' => 'Five-Star Hotels', 'image' => ''],
                        ['type' => 'empty', 'text' => '', 'image' => ''],
                        ['type' => 'label', 'text' => 'Boutique & Design Hotels', 'image' => ''],
                        ['type' => 'card', 'text' => 'Riviera House', 'image' => 'assets/images/about/riviera.jpg'],
                        ['type' => 'card', 'text' => 'Alfavito Hotel Kyiv', 'image' => 'assets/images/about/alfavito.jpg'],
                        ['type' => 'card', 'text' => '11 Mirrors Design Hotel Kyiv', 'image' => 'assets/images/about/mirrors.jpg'],
                        ['type' => 'card', 'text' => 'Leonardo Business Center', 'image' => 'assets/images/about/leonardo.jpg'],
                        ['type' => 'card', 'text' => '4ROOM Shopping Mall', 'image' => 'assets/images/about/fourroom.jpg'],
                        ['type' => 'label', 'text' => 'Commercial Real Estate', 'image' => ''],
                        ['type' => 'card', 'text' => 'High Council of Justice Building', 'image' => 'assets/images/about/justice.jpg'],
                    ],
                ],
            ],
            [
                'type' => PageBlockTypes::ABOUT_PRIORITIES,
                'key' => 'about_priorities',
                'label' => 'Фундаментальні пріоритети',
                'position' => 3,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Наші фундаментальні пріоритети:',
                    'items' => [
                        [
                            'title' => 'Якість без компромісів',
                            'text' => 'Прозорість на кожному етапі будівництва.',
                            'image' => 'assets/images/about/quality.jpg',
                        ],
                        [
                            'title' => 'Ергономіка простору',
                            'text' => 'Створення розумних і продуманих до дрібниць планувань.',
                            'image' => 'assets/images/about/ergonomics.jpg',
                        ],
                        [
                            'title' => 'Естетика та функціональність',
                            'text' => 'Актуальна архітектура, що прикрашає місто.',
                            'image' => 'assets/images/about/aesthetics.jpg',
                        ],
                        [
                            'title' => 'Надійність і безпека',
                            'text' => 'Чітке виконання зобовʼязань на кожному етапі взаємодії.',
                            'image' => 'assets/images/about/reliability.jpg',
                        ],
                    ],
                ],
                'data_en' => [
                    'title' => 'Our Fundamental Priorities:',
                    'items' => [
                        [
                            'title' => 'Quality Without Compromise',
                            'text' => 'Transparency at every stage of construction.',
                            'image' => 'assets/images/about/quality.jpg',
                        ],
                        [
                            'title' => 'Space Ergonomics',
                            'text' => 'Creating smart layouts thought out to the last detail.',
                            'image' => 'assets/images/about/ergonomics.jpg',
                        ],
                        [
                            'title' => 'Aesthetics & Functionality',
                            'text' => 'Relevant architecture that enhances the city.',
                            'image' => 'assets/images/about/aesthetics.jpg',
                        ],
                        [
                            'title' => 'Reliability & Safety',
                            'text' => 'Clear fulfillment of commitments at every step.',
                            'image' => 'assets/images/about/reliability.jpg',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockTypes::ABOUT_EVOLUTION,
                'key' => 'about_evolution',
                'label' => 'Еволюція досвіду',
                'position' => 4,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Еволюція досвіду',
                    'subtitle' => 'Шлях до Forum Capital',
                    'items' => [
                        [
                            'year' => '2001 р.',
                            'desc' => 'Формування базової девелоперської експертизи команди під керівництвом майбутнього засновника Forum Capital у межах управління великими девелоперськими структурами (зокрема, «Ярославів Вал»).',
                            'image' => 'assets/images/about/y2001.jpg',
                        ],
                        [
                            'year' => '2004 р.',
                            'desc' => 'Отримання статусу співвласника генпідрядної компанії «Мастербуд», що заклало фундамент для технічної реалізації всіх ключових обʼєктів майбутнього портфеля.',
                            'image' => 'assets/images/about/y2004.jpg',
                        ],
                        [
                            'year' => '2004–2006 р.',
                            'desc' => 'Будівництво та успішне введення в експлуатацію бутик-готелю Riviera House у Києві.',
                            'image' => 'assets/images/about/riviera.jpg',
                        ],
                        [
                            'year' => '2005–2007 р.',
                            'desc' => 'Реалізація торгового центру 4ROOM та будівництво першої черги бізнес-центру преміум класу Leonardo.',
                            'image' => 'assets/images/about/fourroom.jpg',
                        ],
                        [
                            'year' => '2005–2009 р.',
                            'desc' => 'Проєктування та будівництво легендарного пʼятизіркового готелю InterContinental Kyiv.',
                            'image' => 'assets/images/about/intercontinental.jpg',
                        ],
                        [
                            'year' => '2007–2009 р.',
                            'desc' => 'Успішне завершення та запуск другої черги бізнес-центру Leonardo.',
                            'image' => 'assets/images/about/leonardo.jpg',
                        ],
                        [
                            'year' => '2007–2011 р.',
                            'desc' => 'Зведення архітектурної домінанти Подолу — пʼятизіркового готелю Fairmont Grand Hotel Kyiv. Зведення низки складних житлових та промислових обʼєктів.',
                            'image' => 'assets/images/about/fairmont.jpg',
                        ],
                        [
                            'year' => '2008–2010 р.',
                            'desc' => 'Будівництво та запуск чотиризіркового готелю Alfavito Hotel Kyiv.',
                            'image' => 'assets/images/about/alfavito.jpg',
                        ],
                        [
                            'year' => '2011–2012 р.',
                            'desc' => 'Будівництво Eleven Mirrors — першого в Україні концептуального дизайн-готелю, та готелю Olymp у Донецьку.',
                            'image' => 'assets/images/about/mirrors.jpg',
                        ],
                        [
                            'year' => '2012–2013 р.',
                            'desc' => 'Зведення будівлі Вищої ради правосуддя в Києві.',
                            'image' => 'assets/images/about/justice.jpg',
                        ],
                        [
                            'year' => '2016 р.',
                            'desc' => 'Офіційне заснування девелоперської компанії Forum Capital — акумуляція багаторічного досвіду, запуск автономного бренду та перехід до створення власних концептуальних обʼєктів.',
                            'image' => 'assets/images/about/y2016.jpg',
                        ],
                        [
                            'year' => '2017–2020 р.',
                            'desc' => 'Реалізація масштабного житлового комплексу «Каховська» (у партнерстві з «Київміськбуд»).',
                            'image' => 'assets/images/about/y2017.jpg',
                        ],
                        [
                            'year' => '2020 р.',
                            'desc' => 'Старт будівельно-монтажних робіт флагманського заміського багатоквартирного проєкту Luxberry Lakes & Forest.',
                            'image' => 'assets/images/about/y2020.jpg',
                        ],
                        [
                            'year' => '2021 р.',
                            'desc' => 'Розширення земельного банку компанії та початок розробки концепцій для майбутніх знакових проєктів Willbe Green Residence та UnderHills Lake Residence.',
                            'image' => 'assets/images/about/y2021.jpg',
                        ],
                        [
                            'year' => '2022 р.',
                            'desc' => 'Успішне проходження дозвільних процедур та отримання офіційного дозволу на будівництво майбутнього багатоквартирного комплексу Willbe Green Residence.',
                            'image' => 'assets/images/about/y2022.jpg',
                        ],
                        [
                            'year' => '2024 р.',
                            'desc' => 'Розширення девелоперського портфеля: отримано дозволи на будівництво першої черги заміського багатоквартирного комплексу UnderHills Lake Residence, а також нового амбітного проєкту — житлового комплексу Biography.',
                            'image' => 'assets/images/about/y2024.jpg',
                        ],
                        [
                            'year' => '2026 р.',
                            'desc' => 'Офіційний старт будівельно-монтажних робіт на майданчику житлового комплексу Biography, що маркує початок реалізації нової архітектурної сторінки компанії.',
                            'image' => 'assets/images/about/y2026.jpg',
                        ],
                    ],
                ],
                'data_en' => [
                    'title' => 'Evolution of Experience',
                    'subtitle' => 'The Journey to Forum Capital',
                    'items' => [
                        [
                            'year' => '2001',
                            'desc' => 'Formation of basic development expertise of the team under the leadership of the future founder of Forum Capital within the management of large development structures.',
                            'image' => 'assets/images/about/y2001.jpg',
                        ],
                        [
                            'year' => '2004',
                            'desc' => 'Acquiring co-owner status in Masterbud general contracting company.',
                            'image' => 'assets/images/about/y2004.jpg',
                        ],
                        [
                            'year' => '2004–2006',
                            'desc' => 'Construction and commissioning of Riviera House boutique hotel in Kyiv.',
                            'image' => 'assets/images/about/riviera.jpg',
                        ],
                        [
                            'year' => '2005–2007',
                            'desc' => 'Realization of 4ROOM shopping center and construction of Leonardo business center phase 1.',
                            'image' => 'assets/images/about/fourroom.jpg',
                        ],
                        [
                            'year' => '2005–2009',
                            'desc' => 'Design and construction of InterContinental Kyiv five-star hotel.',
                            'image' => 'assets/images/about/intercontinental.jpg',
                        ],
                        [
                            'year' => '2007–2009',
                            'desc' => 'Successful completion of Leonardo business center phase 2.',
                            'image' => 'assets/images/about/leonardo.jpg',
                        ],
                        [
                            'year' => '2007–2011',
                            'desc' => 'Construction of Fairmont Grand Hotel Kyiv five-star hotel.',
                            'image' => 'assets/images/about/fairmont.jpg',
                        ],
                        [
                            'year' => '2008–2010',
                            'desc' => 'Construction and launch of Alfavito Hotel Kyiv.',
                            'image' => 'assets/images/about/alfavito.jpg',
                        ],
                        [
                            'year' => '2011–2012',
                            'desc' => 'Construction of 11 Mirrors design hotel in Kyiv.',
                            'image' => 'assets/images/about/mirrors.jpg',
                        ],
                        [
                            'year' => '2012–2013',
                            'desc' => 'Construction of the High Council of Justice building in Kyiv.',
                            'image' => 'assets/images/about/justice.jpg',
                        ],
                        [
                            'year' => '2016',
                            'desc' => 'Official founding of Forum Capital development company.',
                            'image' => 'assets/images/about/y2016.jpg',
                        ],
                        [
                            'year' => '2017–2020',
                            'desc' => 'Realization of Kakhovska residential complex in Kyiv.',
                            'image' => 'assets/images/about/y2017.jpg',
                        ],
                        [
                            'year' => '2020',
                            'desc' => 'Start of construction works for Luxberry Lakes & Forest flagship project.',
                            'image' => 'assets/images/about/y2020.jpg',
                        ],
                        [
                            'year' => '2021',
                            'desc' => 'Expansion of the company\'s land bank and the start of concept development for the future landmark projects Willbe Green Residence and UnderHills Lake Residence.',
                            'image' => 'assets/images/about/y2021.jpg',
                        ],
                        [
                            'year' => '2022',
                            'desc' => 'Successful completion of permitting procedures and receipt of an official construction permit for the future Willbe Green Residence complex.',
                            'image' => 'assets/images/about/y2022.jpg',
                        ],
                        [
                            'year' => '2024',
                            'desc' => 'Expansion of the development portfolio: permits obtained for phase 1 of UnderHills Lake Residence, as well as for a new ambitious project — Biography residential complex.',
                            'image' => 'assets/images/about/y2024.jpg',
                        ],
                        [
                            'year' => '2026',
                            'desc' => 'Official start of construction and installation works at the Biography site, marking the beginning of a new architectural chapter for the company.',
                            'image' => 'assets/images/about/y2026.jpg',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockTypes::ABOUT_TODAY,
                'key' => 'about_today',
                'label' => 'Сьогодні',
                'position' => 5,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Сьогодення та перспективи',
                    'text' => 'Сьогодні девелоперський портфель Forum Capital налічує 6 проєктів: від уже успішно введених в експлуатацію комплексів до масштабних обʼєктів на етапі активного будівництва та розробки',
                ],
                'data_en' => [
                    'title' => 'Present and Perspectives',
                    'text' => 'Today, Forum Capital\'s development portfolio includes 6 projects: from complexes already successfully commissioned to large-scale objects at the stage of active construction and development',
                ],
            ],
        ];

        foreach ($blocks as $blockData) {
            $createdBlock = PageBlock::create([
                'page_id' => $page->id,
                'type' => $blockData['type'],
                'key' => $blockData['key'],
                'label' => $blockData['label'],
                'position' => $blockData['position'],
                'is_active' => $blockData['is_active'],
            ]);

            PageBlockTranslation::create([
                'page_block_id' => $createdBlock->id,
                'locale' => 'uk',
                'data' => $blockData['data_uk'],
            ]);

            PageBlockTranslation::create([
                'page_block_id' => $createdBlock->id,
                'locale' => 'en',
                'data' => $blockData['data_en'],
            ]);
        }

        Cache::flush();
    }
}
