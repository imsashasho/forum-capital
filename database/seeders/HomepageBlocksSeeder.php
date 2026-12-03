<?php

namespace Database\Seeders;

use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use App\Modules\Pages\Models\PageBlockTranslation;
use App\Modules\Pages\Support\PageBlocks\PageBlockTypes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class HomepageBlocksSeeder extends Seeder
{
    public function run(): void
    {
        Cache::flush();

        $page = Page::firstOrCreate(
            ['slug' => 'home'],
            [
                'key' => 'home',
                'title' => ['uk' => 'Головна', 'en' => 'Home'],
                'render_mode' => PageRenderMode::Hybrid->value,
                'view_path' => 'pages/home.blade.php',
                'is_active' => true,
                'is_deletable' => false,
            ]
        );

        $page->update([
            'render_mode' => PageRenderMode::Hybrid->value,
            'view_path' => 'pages/home.blade.php',
            'is_active' => true,
        ]);

        // Remove old blocks for homepage to refresh with clean structure
        PageBlock::where('page_id', $page->id)->delete();

        $blocks = [
            [
                'type' => PageBlockTypes::HOME_HERO,
                'key' => 'home_hero',
                'label' => 'Головний екран (Hero)',
                'position' => 1,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Вища ліга девелопменту',
                    'subtitle' => 'Створюємо проєкти для комфортного життя та інвестицій за найвищими стандартами ринку.',
                    'ctas' => [
                        ['text' => 'Переглянути проєкти', 'url' => '#projects'],
                    ],
                    'stats' => [
                        ['value' => '25+', 'unit' => '', 'label' => 'років експертизи у девелопменті'],
                        ['value' => '17', 'unit' => '', 'label' => 'проєктів виконано'],
                        ['value' => '100%', 'unit' => '', 'label' => 'дозвільної документації для поточних проєктів'],
                        ['value' => '4', 'unit' => '', 'label' => 'проєкти житлової нерухомості в роботі'],
                        ['value' => '400 000', 'unit' => 'м²', 'label' => 'площа побудованої нерухомості'],
                    ],
                ],
                'data_en' => [
                    'title' => 'Higher League of Development',
                    'subtitle' => 'We create projects for comfortable life and investment according to the highest market standards.',
                    'ctas' => [
                        ['text' => 'View Projects', 'url' => '#projects'],
                    ],
                    'stats' => [
                        ['value' => '25+', 'unit' => '', 'label' => 'years of expertise in real estate development'],
                        ['value' => '17', 'unit' => '', 'label' => 'completed projects'],
                        ['value' => '100%', 'unit' => '', 'label' => 'permits for active projects'],
                        ['value' => '4', 'unit' => '', 'label' => 'residential projects in progress'],
                        ['value' => '400 000', 'unit' => 'm²', 'label' => 'total built area'],
                    ],
                ],
            ],
            [
                'type' => PageBlockTypes::HOME_PROJECTS,
                'key' => 'home_projects',
                'label' => 'Проєкти',
                'position' => 2,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Проєкти',
                    'ctas' => [
                        ['text' => 'Дивитись усі проєкти', 'url' => '/projects'],
                        ['text' => 'Показати на мапі', 'url' => '/projects#map'],
                    ],
                ],
                'data_en' => [
                    'title' => 'Projects',
                    'ctas' => [
                        ['text' => 'View All Projects', 'url' => '/projects'],
                        ['text' => 'Show on Map', 'url' => '/projects#map'],
                    ],
                ],
            ],
            [
                'type' => PageBlockTypes::HOME_ABOUT,
                'key' => 'home_about',
                'label' => 'Про девелопера',
                'position' => 3,
                'is_active' => true,
                'data_uk' => [
                    'title_top' => 'Forum Capital —',
                    'title_bottom' => 'досвід, що формує довіру',
                    'text_1' => 'Ми — команда провідних експертів будівельної галузі. Наша місія — гарантувати бездоганну якість кожного квадратного метра, забезпечувати абсолютну прозорість угод та втілювати найвищі стандарти надійності у будівництві для наших клієнтів.',
                    'text_2' => 'Попередній досвід команди Forum Capital охоплює реалізацію знакових, масштабних та технічно складних обʼєктів столиці. Ми пишаємося безпосередньою участю у створенні знакових преміум-проєктів, серед яких:',
                    'image' => 'assets/images/about/watermark.svg',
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
                    ],
                ],
                'data_en' => [
                    'title_top' => 'Forum Capital —',
                    'title_bottom' => 'experience that builds trust',
                    'text_1' => 'We are a team of leading experts in the construction industry. Our mission is to guarantee impeccable quality in every square meter, ensure absolute transparency in every deal, and uphold the highest standards of reliability in construction for our clients.',
                    'text_2' => 'Forum Capital\'s team brings prior experience delivering landmark, large-scale, and technically complex projects across the capital. We take pride in our direct involvement in creating landmark premium developments, including:',
                    'image' => 'assets/images/about/watermark.svg',
                    'items' => [
                        ['type' => 'card', 'text' => 'InterContinental Kyiv', 'image' => 'assets/images/about/intercontinental.jpg'],
                        ['type' => 'card', 'text' => 'Fairmont Grand Hotel Kyiv', 'image' => 'assets/images/about/fairmont.jpg'],
                        ['type' => 'label', 'text' => 'Five-star Hotels', 'image' => ''],
                        ['type' => 'empty', 'text' => '', 'image' => ''],
                        ['type' => 'label', 'text' => 'Boutique & Design Hotels', 'image' => ''],
                        ['type' => 'card', 'text' => 'Riviera House', 'image' => 'assets/images/about/riviera.jpg'],
                        ['type' => 'card', 'text' => 'Alfavito Hotel Kyiv', 'image' => 'assets/images/about/alfavito.jpg'],
                        ['type' => 'card', 'text' => '11 Mirrors Design Hotel Kyiv', 'image' => 'assets/images/about/mirrors.jpg'],
                        ['type' => 'card', 'text' => 'Leonardo Business Center', 'image' => 'assets/images/about/leonardo.jpg'],
                        ['type' => 'card', 'text' => '4ROOM Shopping Mall', 'image' => 'assets/images/about/fourroom.jpg'],
                        ['type' => 'label', 'text' => 'Commercial Real Estate', 'image' => ''],
                    ],
                ],
            ],
            [
                'type' => PageBlockTypes::HOME_PARTNERS,
                'key' => 'home_partners',
                'label' => 'Наші партнери',
                'position' => 4,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Наші партнери',
                    'items' => [
                        ['image' => 'assets/images/partners/masterbud.png'],
                        ['image' => 'assets/images/partners/budcapital.svg'],
                        ['image' => 'assets/images/partners/bigroup.svg'],
                        ['image' => 'assets/images/partners/gerb.svg'],
                        ['image' => 'assets/images/partners/zavod.png'],
                        ['image' => 'assets/images/partners/rezult.svg'],
                        ['image' => 'assets/images/partners/partner7.png'],
                    ],
                ],
                'data_en' => [
                    'title' => 'Our Partners',
                    'items' => [
                        ['image' => 'assets/images/partners/masterbud.png'],
                        ['image' => 'assets/images/partners/budcapital.svg'],
                        ['image' => 'assets/images/partners/bigroup.svg'],
                        ['image' => 'assets/images/partners/gerb.svg'],
                        ['image' => 'assets/images/partners/zavod.png'],
                        ['image' => 'assets/images/partners/rezult.svg'],
                        ['image' => 'assets/images/partners/partner7.png'],
                    ],
                ],
            ],
            [
                'type' => PageBlockTypes::HOME_NEWS,
                'key' => 'home_news',
                'label' => 'Новини',
                'position' => 5,
                'is_active' => true,
                'data_uk' => [
                    'title' => 'Новини',
                    'ctas' => [
                        ['text' => 'Більше новин', 'url' => '/news'],
                    ],
                ],
                'data_en' => [
                    'title' => 'News',
                    'ctas' => [
                        ['text' => 'More news', 'url' => '/news'],
                    ],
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
