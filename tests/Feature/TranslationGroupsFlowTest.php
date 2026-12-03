<?php

namespace Tests\Feature;

use App\Modules\Pages\Models\Page;
use App\Modules\Shared\Support\Translations\LangFileManager;
use App\Modules\Shared\Support\Translations\TranslationGroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TranslationGroupsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_rename_and_delete_translation_groups_safely(): void
    {
        $manager = app(LangFileManager::class);
        $service = app(TranslationGroupService::class);
        $baseGroup = 'module_group_' . uniqid();
        $renamedGroup = $baseGroup . '_new';

        $service->create($baseGroup);
        $manager->saveGroup($baseGroup, [
            ['key' => 'hero.title', 'uk' => 'Title UK', 'en' => 'Title EN'],
        ]);

        $page = Page::query()->create([
            'key' => 'module-page',
            'slug' => 'module-page',
            'title' => ['uk' => 'Page UK', 'en' => 'Page EN'],
            'translation_group' => $baseGroup,
            'is_deletable' => true,
            'is_active' => true,
        ]);

        $service->renameSafely($baseGroup, $renamedGroup);

        $this->assertSame($renamedGroup, $page->fresh()->translation_group);
        $this->assertFileExists(lang_path("uk/{$renamedGroup}.php"));
        $this->assertFileDoesNotExist(lang_path("uk/{$baseGroup}.php"));

        $this->expectException(RuntimeException::class);
        $service->deleteSafely($renamedGroup);
    }

    public function test_delete_orphan_group(): void
    {
        $manager = app(LangFileManager::class);
        $service = app(TranslationGroupService::class);

        $service->create('orphan_group');
        $this->assertFileExists(lang_path('uk/orphan_group.php'));

        $service->deleteSafely('orphan_group');

        $this->assertFileDoesNotExist(lang_path('uk/orphan_group.php'));
        $this->assertFileDoesNotExist(lang_path('en/orphan_group.php'));

        if (in_array('orphan_group', $manager->groups(), true)) {
            $this->fail('Group still exists after deletion.');
        }
    }
}
