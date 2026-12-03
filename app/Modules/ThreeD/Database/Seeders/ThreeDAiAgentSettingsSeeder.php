<?php

namespace App\Modules\ThreeD\Database\Seeders;

use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use Illuminate\Database\Seeder;

class ThreeDAiAgentSettingsSeeder extends Seeder
{
    public function run(): void
    {
        ThreeDAiAgentSetting::query()->updateOrCreate(
            ['id' => 1],
            ThreeDAiAgentSetting::defaultAttributes()
        );
    }
}
