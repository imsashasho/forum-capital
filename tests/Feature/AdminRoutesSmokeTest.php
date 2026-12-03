<?php

namespace Tests\Feature;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Constructions\Models\ConstructionTranslation;
use App\Modules\News\Models\News;
use App\Modules\News\Models\NewsTranslation;
use App\Modules\Pages\Models\Page;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\ThreeD\Models\ThreeDAiAgentKnowledgeEntry;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_render_for_admin_user(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-smoke@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $news = News::query()->create([
            'slug' => 'news-smoke',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
            'position' => 1,
        ]);

        NewsTranslation::query()->create([
            'news_id' => $news->id,
            'locale' => 'uk',
            'title' => 'News smoke',
        ]);

        $construction = Construction::query()->create([
            'slug' => 'construction-smoke',
            'status' => ContentStatus::Published->value,
            'report_date' => now()->toDateString(),
            'position' => 1,
        ]);

        ConstructionTranslation::query()->create([
            'construction_id' => $construction->id,
            'locale' => 'uk',
            'title' => 'Construction smoke',
        ]);

        $knowledgeEntry = ThreeDAiAgentKnowledgeEntry::query()->create([
            'topic' => 'smoke-topic',
            'category' => 'building',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $knowledgeEntry->translations()->create(['locale' => 'uk', 'question_examples' => 'Q?', 'answer' => 'A.']);

        $page = Page::query()->create([
            'key' => 'smoke-page',
            'slug' => 'smoke-page',
            'title' => ['uk' => 'Smoke page', 'en' => 'Smoke page'],
            'translation_group' => 'smoke-page',
            'is_active' => true,
            'is_deletable' => true,
        ]);

        $user = User::query()->create([
            'name' => 'Editor',
            'email' => 'editor-smoke@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);

        $routes = [
            '/admin',
            '/admin/news',
            '/admin/news/create',
            "/admin/news/{$news->id}/edit",
            '/admin/constructions',
            '/admin/constructions/create',
            "/admin/constructions/{$construction->id}/edit",
            '/admin/pages',
            '/admin/pages/create',
            "/admin/pages/{$page->id}/edit",
            '/admin/settings-page',
            '/admin/translations-page',
            '/admin/three-d-ai-agent-knowledges',
            '/admin/three-d-ai-agent-knowledges/create',
            "/admin/three-d-ai-agent-knowledges/{$knowledgeEntry->id}/edit",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$user->id}/edit",
            '/admin/tools/exports/news.csv',
            '/admin/tools/exports/news.xlsx',
            '/admin/tools/exports/constructions.csv',
            '/admin/tools/exports/constructions.xlsx',
        ];

        foreach ($routes as $route) {
            $this->actingAs($admin)
                ->get($route)
                ->assertOk();
        }

        $this->actingAs($admin)
            ->post('/admin/tools/sitemap/generate')
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/admin/tools/translations/sync')
            ->assertRedirect();
    }

    public function test_admin_tools_are_blocked_for_regular_authenticated_users(): void
    {
        $user = User::query()->create([
            'name' => 'Regular User',
            'email' => 'regular-tools@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);

        $this->actingAs($user)
            ->get('/admin/tools/exports/news.csv')
            ->assertForbidden();
    }
}
