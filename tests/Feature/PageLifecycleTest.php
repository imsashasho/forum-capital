<?php

namespace Tests\Feature;

use App\Modules\Pages\Models\Page;
use App\Modules\Shared\Support\Pages\PageGeneratorService;
use App\Modules\Shared\Support\Pages\PageRemovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_generation_and_removal_flow(): void
    {
        $page = Page::query()->create([
            'key' => 'test-page',
            'slug' => 'test-page',
            'title' => ['uk' => 'Test UK', 'en' => 'Test EN'],
            'is_deletable' => true,
            'is_active' => true,
            'position' => 10,
        ]);

        app(PageGeneratorService::class)->generate($page);

        $viewPath = resource_path('views/pages/test-page.blade.php');
        $ukLangPath = lang_path('uk/test-page.php');
        $enLangPath = lang_path('en/test-page.php');

        $this->assertFileExists($viewPath);
        $this->assertFileExists($ukLangPath);
        $this->assertFileExists($enLangPath);

        app(PageRemovalService::class)->remove($page->fresh());

        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
        $this->assertFileDoesNotExist($viewPath);
        $this->assertFileDoesNotExist($ukLangPath);
        $this->assertFileDoesNotExist($enLangPath);
    }
}
