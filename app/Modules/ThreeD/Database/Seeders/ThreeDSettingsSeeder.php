<?php

namespace App\Modules\ThreeD\Database\Seeders;

use App\Modules\ThreeD\Models\ThreeDSetting;
use Illuminate\Database\Seeder;

class ThreeDSettingsSeeder extends Seeder
{
    public function run(): void
    {
        ThreeDSetting::query()->updateOrCreate(
            ['id' => 1],
            ThreeDSetting::defaultAttributes()
        );
    }
}
