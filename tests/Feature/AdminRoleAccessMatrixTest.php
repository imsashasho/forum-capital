<?php

namespace Tests\Feature;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Constructions\Models\ConstructionTranslation;
use App\Modules\News\Models\News;
use App\Modules\News\Models\NewsTranslation;
use App\Modules\Pages\Models\Page;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminRoleAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_access_content_sections_but_not_admin_only_sections(): void
    {
        Role::findOrCreate('manager');

        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'manager-matrix@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);
        $manager->assignRole('manager');

        $this->seedContentFixtures();

        $contentRoutes = [
            '/admin/news',
            '/admin/news/create',
            '/admin/pages',
            '/admin/pages/create',
            '/admin/translations-page',
            '/admin/lead-submissions',
            '/admin/contacts-page',
        ];

        foreach ($contentRoutes as $route) {
            $this->actingAs($manager)->get($route)->assertOk();
        }

        $adminOnlyRoutes = [
            '/admin/settings-page',
            '/admin/users',
            '/admin/three-d-settings-page',
            '/admin/three-d-gallery-page',
            '/admin/three-d-ai-agent-page',
        ];

        foreach ($adminOnlyRoutes as $route) {
            $this->actingAs($manager)->get($route)->assertForbidden();
        }
    }

    public function test_editor_can_access_same_content_sections_but_not_delete_or_admin_only_sections(): void
    {
        Role::findOrCreate('editor');

        $editor = User::query()->create([
            'name' => 'Editor',
            'email' => 'editor-matrix@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);
        $editor->assignRole('editor');

        $this->seedContentFixtures();

        foreach ([
            '/admin/news',
            '/admin/news/create',
            '/admin/pages',
            '/admin/pages/create',
            '/admin/translations-page',
        ] as $route) {
            $this->actingAs($editor)->get($route)->assertOk();
        }

        foreach ([
            '/admin/lead-submissions',
            '/admin/contacts-page',
            '/admin/settings-page',
            '/admin/users',
            '/admin/three-d-settings-page',
            '/admin/three-d-gallery-page',
            '/admin/three-d-ai-agent-page',
        ] as $route) {
            $this->actingAs($editor)->get($route)->assertForbidden();
        }
    }

    protected function seedContentFixtures(): void
    {
        $news = News::query()->create([
            'slug' => 'news-matrix',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
            'position' => 1,
        ]);

        NewsTranslation::query()->create([
            'news_id' => $news->id,
            'locale' => 'uk',
            'title' => 'News matrix',
        ]);

        $construction = Construction::query()->create([
            'slug' => 'construction-matrix',
            'status' => ContentStatus::Published->value,
            'report_date' => now()->toDateString(),
            'position' => 1,
        ]);

        ConstructionTranslation::query()->create([
            'construction_id' => $construction->id,
            'locale' => 'uk',
            'title' => 'Construction matrix',
        ]);

        Page::query()->create([
            'key' => 'matrix-page',
            'slug' => 'matrix-page',
            'title' => ['uk' => 'Matrix page', 'en' => 'Matrix page'],
            'translation_group' => 'matrix-page',
            'is_active' => true,
            'is_deletable' => true,
        ]);
    }
}
