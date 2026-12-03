<?php

namespace App\Modules\Shared\Support\Pages;

use App\Modules\Pages\Models\Page;
use App\Modules\Shared\Support\Translations\LangFileManager;
use Illuminate\Support\Facades\File;
use RuntimeException;

class PageRemovalService
{
    public function __construct(private readonly LangFileManager $langFileManager)
    {
    }

    public function remove(Page $page): void
    {
        if (! $page->is_deletable) {
            throw new RuntimeException('This system page cannot be deleted.');
        }

        if ($page->view_path) {
            $path = resource_path('views/' . $page->view_path);
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        $this->langFileManager->deleteGroup($page->translation_group);
        $page->delete();
    }
}
