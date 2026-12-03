<?php

namespace App\Console\Commands;

use App\Modules\Shared\Support\Sitemap\SitemapGenerationService;
use Illuminate\Console\Command;

class GenerateSitemapCommand extends Command
{
    protected $signature = 'cms:generate-sitemap';

    protected $description = 'Generate public sitemap.xml';

    public function handle(SitemapGenerationService $service): int
    {
        $result = $service->generate();

        $this->info("Sitemap generated: {$result['path']} ({$result['count']} URLs)");

        return self::SUCCESS;
    }
}
