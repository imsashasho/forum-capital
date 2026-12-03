<?php

namespace Tests\Feature;

use App\Modules\Settings\Models\Setting;
use App\Modules\Shared\Support\Media\MediaCollections;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_seeder_creates_base_settings_with_default_media(): void
    {
        $this->seed(SettingsSeeder::class);

        $setting = Setting::query()->first();

        $this->assertNotNull($setting);
        $this->assertSame(1, Setting::query()->count());
        $this->assertNotEmpty($setting->getFirstMediaUrl(MediaCollections::SETTINGS_LOGO));
        $this->assertNotEmpty($setting->getFirstMediaUrl(MediaCollections::SETTINGS_FAVICON));
    }
}
