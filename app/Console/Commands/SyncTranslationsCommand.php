<?php

namespace App\Console\Commands;

use App\Modules\Shared\Support\Translations\TranslationSyncService;
use Illuminate\Console\Command;

class SyncTranslationsCommand extends Command
{
    protected $signature = 'cms:translations-sync';

    protected $description = 'Sync translation keys from code into lang groups';

    public function handle(TranslationSyncService $service): int
    {
        $result = $service->sync();

        $this->info("Synced translations: +{$result['groups']} groups, +{$result['keys']} keys");

        return self::SUCCESS;
    }
}
