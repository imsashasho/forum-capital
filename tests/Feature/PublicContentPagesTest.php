<?php

namespace Tests\Feature;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Constructions\Models\ConstructionTranslation;
use App\Modules\Pages\Models\Page;
use App\Modules\News\Models\News;
use App\Modules\News\Models\NewsTranslation;
use App\Modules\Settings\Models\Setting;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Users\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SystemPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_public_pages_work_with_locale_aware_slugs(): void
    {
        $news = News::query()->create([
            'slug' => 'novyna-uk',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
            'position' => 1,
        ]);

        NewsTranslation::query()->create([
            'news_id' => $news->id,
            'locale' => 'uk',
            'title' => 'News UK',
            'excerpt' => 'Teaser UK',
            'content' => '<pre>&lt;h2&gt;Rendered HTML&lt;/h2&gt;&lt;p&gt;Content UK&lt;/p&gt;</pre>',
        ]);

        NewsTranslation::query()->create([
            'news_id' => $news->id,
            'locale' => 'en',
            'title' => 'News EN',
            'excerpt' => 'Teaser EN',
            'content' => '<p>Content EN</p>',
        ]);

        $this->get('/uk/news')->assertOk()->assertSee('News UK');
        $this->get('/uk/news/novyna-uk')
            ->assertOk()
            ->assertSee('News UK')
            ->assertSee('<h2>Rendered HTML</h2>', false)
            ->assertSee('<p>Content UK</p>', false)
            ->assertDontSee('<pre>', false);
        $this->get('/uk/news/news-en')->assertNotFound();
    }

    public function test_constructions_public_pages_work_with_locale_aware_slugs(): void
    {
        $construction = Construction::query()->create([
            'slug' => 'zvit-uk',
            'status' => ContentStatus::Published->value,
            'report_date' => now()->toDateString(),
            'position' => 1,
        ]);

        ConstructionTranslation::query()->create([
            'construction_id' => $construction->id,
            'locale' => 'uk',
            'title' => 'Report UK',
            'content' => '<p>Description UK</p>',
        ]);

        ConstructionTranslation::query()->create([
            'construction_id' => $construction->id,
            'locale' => 'en',
            'title' => 'Report EN',
            'content' => '<p>Description EN</p>',
        ]);

        $this->get('/uk/projects')->assertOk()->assertSee('Report UK');
        $this->get('/uk/projects/zvit-uk')->assertOk()->assertSee('Report UK');
        $this->get('/uk/projects/report-en')->assertNotFound();
    }

    public function test_hidden_news_can_only_be_previewed_by_admin(): void
    {
        $admin = User::query()->create([
            'name' => 'Preview Admin',
            'email' => 'preview-news@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $news = News::query()->create([
            'slug' => 'hidden-news',
            'status' => ContentStatus::Hidden->value,
            'published_at' => now(),
            'position' => 1,
        ]);

        NewsTranslation::query()->create([
            'news_id' => $news->id,
            'locale' => 'uk',
            'title' => 'Hidden News',
            'content' => '<p>Admin-only news preview</p>',
        ]);

        $this->get('/uk/news/hidden-news')->assertNotFound();
        $this->get('/uk/news/hidden-news?preview=1')->assertNotFound();

        $this
            ->actingAs($admin)
            ->get('/uk/news/hidden-news?preview=1')
            ->assertOk()
            ->assertSee('Hidden News');
    }

    public function test_hidden_construction_can_only_be_previewed_by_admin(): void
    {
        $admin = User::query()->create([
            'name' => 'Preview Admin',
            'email' => 'preview-construction@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $construction = Construction::query()->create([
            'slug' => 'hidden-construction',
            'status' => ContentStatus::Hidden->value,
            'report_date' => now()->toDateString(),
            'position' => 1,
        ]);

        ConstructionTranslation::query()->create([
            'construction_id' => $construction->id,
            'locale' => 'uk',
            'title' => 'Hidden Construction',
            'content' => '<p>Admin-only construction preview</p>',
        ]);

        $this->get('/uk/projects/hidden-construction')->assertNotFound();
        $this->get('/uk/projects/hidden-construction?preview=1')->assertNotFound();

        $this
            ->actingAs($admin)
            ->get('/uk/projects/hidden-construction?preview=1')
            ->assertOk()
            ->assertSee('Hidden Construction');
    }

    public function test_home_page_uses_global_meta_robots_when_page_seo_robots_are_empty(): void
    {
        $this->seed(DatabaseSeeder::class);

        Setting::query()->updateOrCreate([], [
            'site_description' => ['uk' => '', 'en' => ''],
            'global_meta_robots' => 'noindex,nofollow',
        ]);
        cache()->forget('app_settings_singleton');

        Page::query()
            ->where('slug', 'home')
            ->update([
                'seo' => [
                    'uk' => [
                        'seo_title' => '',
                        'seo_description' => '',
                        'canonical' => '',
                        'robots' => '',
                    ],
                    'en' => [
                        'seo_title' => '',
                        'seo_description' => '',
                        'canonical' => '',
                        'robots' => '',
                    ],
                ],
            ]);

        $this->get('/uk')
            ->assertOk()
            ->assertSee('meta name="robots" content="noindex,nofollow"', false);
    }
}
