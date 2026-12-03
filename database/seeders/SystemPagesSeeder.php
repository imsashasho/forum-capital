<?php

namespace Database\Seeders;

use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Enums\PageType;
use App\Modules\Pages\Models\Page;
use Illuminate\Database\Seeder;

class SystemPagesSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'key' => 'home',
                'slug' => 'home',
                'title' => ['uk' => 'Головна', 'en' => 'Home'],
                'type' => PageType::System->value,
                'is_deletable' => false,
                'translation_group' => 'home',
                'position' => 0,
                'render_mode' => PageRenderMode::Hybrid->value,
                'view_path' => 'pages/home.blade.php',
            ],
            [
                'key' => 'about',
                'slug' => 'about',
                'title' => ['uk' => 'Про нас', 'en' => 'About'],
                'type' => PageType::System->value,
                'is_deletable' => false,
                'translation_group' => 'about',
                'position' => 1,
                'render_mode' => PageRenderMode::Hybrid->value,
                'view_path' => 'pages/about.blade.php',
            ],
            [
                'key' => 'news',
                'slug' => 'news',
                'title' => ['uk' => 'Новини', 'en' => 'News'],
                'type' => PageType::System->value,
                'is_deletable' => false,
                'translation_group' => 'news',
                'position' => 2,
                'render_mode' => PageRenderMode::Template->value,
                'view_path' => 'news/index.blade.php',
            ],
            [
                'key' => 'projects',
                'slug' => 'projects',
                'title' => ['uk' => 'Проєкти', 'en' => 'Projects'],
                'type' => PageType::System->value,
                'is_deletable' => false,
                'translation_group' => 'projects',
                'position' => 3,
                'render_mode' => PageRenderMode::Template->value,
                'view_path' => 'projects/index.blade.php',
            ],
            [
                'key' => 'contacts',
                'slug' => 'contacts',
                'title' => ['uk' => 'Контакти', 'en' => 'Contacts'],
                'type' => PageType::System->value,
                'is_deletable' => false,
                'translation_group' => 'contacts',
                'position' => 4,
                'render_mode' => PageRenderMode::Template->value,
                'view_path' => 'pages/contacts.blade.php',
            ],
        ];

        // Clean up legacy system pages that are no longer used
        Page::query()->whereIn('key', ['advantages', 'gallery'])->delete();

        foreach ($pages as $pageData) {
            Page::query()->updateOrCreate(
                ['key' => $pageData['key']],
                $pageData + ['is_active' => true]
            );
        }
    }
}
