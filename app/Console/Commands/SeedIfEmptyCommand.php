<?php

namespace App\Console\Commands;

use App\Modules\Pages\Models\Page;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SeedIfEmptyCommand extends Command
{
    protected $signature = 'cms:seed-if-empty';

    protected $description = 'Run the database seeders, but only if the database looks empty (first boot)';

    public function handle(): int
    {
        if (Schema::hasTable('pages') && Page::query()->exists()) {
            $this->info('Pages already exist — skipping seed.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--force' => true]);

        return self::SUCCESS;
    }
}
