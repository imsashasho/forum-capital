<?php

namespace App\Http\Controllers\Admin;

use App\Modules\Shared\Support\Sitemap\SitemapGenerationService;
use App\Modules\Shared\Support\Translations\TranslationSyncService;
use Illuminate\Http\RedirectResponse;

class SystemActionController extends AdminController
{
    public function generateSitemap(SitemapGenerationService $service): RedirectResponse
    {
        $this->ensureAdmin();

        $service->generate();

        return back()->with('status', 'Sitemap generated.');
    }

    public function syncTranslations(TranslationSyncService $service): RedirectResponse
    {
        $this->ensureAdmin();

        $service->sync();

        return back()->with('status', 'Translations synchronized.');
    }
}
