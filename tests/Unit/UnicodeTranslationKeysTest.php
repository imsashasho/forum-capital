<?php

namespace Tests\Unit;

use App\Modules\Shared\Support\Translations\LangFileManager;
use App\Modules\Shared\Support\Translations\MissingTranslationScanner;
use App\Modules\Shared\Support\Translations\TranslationSyncService;
use Tests\TestCase;

class UnicodeTranslationKeysTest extends TestCase
{
    public function test_lang_file_manager_can_store_and_load_unicode_translation_keys(): void
    {
        $manager = app(LangFileManager::class);
        $group = 'тести_' . uniqid();

        $manager->createGroup($group);

        try {
            $manager->saveGroup($group, [
                [
                    'key' => 'привіт.заголовок',
                    'uk' => 'Привіт',
                    'en' => 'Hello',
                ],
            ]);

            $rows = $manager->loadGroup($group);

            $this->assertCount(1, $rows);
            $this->assertSame('привіт.заголовок', $rows[0]['key']);
            $this->assertSame('Привіт', $rows[0]['uk']);
            $this->assertSame('Hello', $rows[0]['en']);
            $this->assertFileExists(lang_path("uk/{$group}.php"));
        } finally {
            $manager->deleteGroup($group);
        }
    }

    public function test_translation_sync_accepts_unicode_group_names_and_keys(): void
    {
        $manager = app(LangFileManager::class);
        $group = 'синхрон_' . uniqid();

        app()->instance(MissingTranslationScanner::class, new class($group) extends MissingTranslationScanner {
            public function __construct(private readonly string $groupName)
            {
            }

            public function scanUsedKeys(): array
            {
                return [$this->groupName . '.назва'];
            }
        });

        try {
            $result = app(TranslationSyncService::class)->sync();

            $this->assertSame(1, $result['groups']);
            $this->assertSame(1, $result['keys']);

            $rows = $manager->loadGroup($group);

            $this->assertCount(1, $rows);
            $this->assertSame('назва', $rows[0]['key']);
        } finally {
            $manager->deleteGroup($group);
        }
    }
}
