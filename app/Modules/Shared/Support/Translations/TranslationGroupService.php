<?php

namespace App\Modules\Shared\Support\Translations;

use App\Modules\Pages\Models\Page;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TranslationGroupService
{
    public function __construct(private readonly LangFileManager $manager)
    {
    }

    public function create(string $name): void
    {
        $this->manager->createGroup($name, []);
    }

    public function renameSafely(string $oldName, string $newName): void
    {
        DB::transaction(function () use ($oldName, $newName): void {
            $this->manager->renameGroup($oldName, $newName);

            Page::query()
                ->where('translation_group', $oldName)
                ->update(['translation_group' => $newName]);
        });
    }

    public function deleteSafely(string $name): void
    {
        $linkedPages = Page::query()->where('translation_group', $name)->count();

        if ($linkedPages > 0) {
            throw new RuntimeException('This group is linked to pages and cannot be deleted.');
        }

        $this->manager->deleteGroup($name);

        if ($this->manager->groups() === []) {
            $this->manager->ensureGroup('common');
        }
    }
}
