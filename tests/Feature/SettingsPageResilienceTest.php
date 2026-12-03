<?php

namespace Tests\Feature;

use App\Modules\Settings\Models\Setting;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsPageResilienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_bootstraps_singleton_when_table_is_empty(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'settings-bootstrap@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->assertSame(0, Setting::query()->count());

        $this->actingAs($admin)
            ->get('/admin/settings-page')
            ->assertOk();

        $this->assertSame(1, Setting::query()->count());
    }

    public function test_settings_page_renders_with_malformed_contacts_payload(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'settings-resilience@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        Setting::query()->create([
            'site_name' => ['uk' => 'Site', 'en' => 'Site'],
            'site_description' => ['uk' => '', 'en' => ''],
            'phones' => null,
            'emails' => null,
            'social_links' => null,
            'lead_emails' => null,
            'lead_channel' => 'email',
        ]);

        $this->actingAs($admin)
            ->get('/admin/settings-page')
            ->assertOk();
    }
}
