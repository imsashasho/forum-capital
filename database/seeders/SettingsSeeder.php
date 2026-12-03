<?php

namespace Database\Seeders;

use App\Modules\Settings\Models\Setting;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $attributes = [
            'site_name' => [
                'uk' => 'Forum Capital',
                'en' => 'Forum Capital',
            ],
            'site_description' => [
                'uk' => 'Київ ліга девелопменту. Створюємо проєкти для комфортного життя та інвестицій за найвищими стандартами ринку.',
                'en' => 'Kyiv league of development. We create projects for comfortable living and investment at the highest market standards.',
            ],
            'footer_rights_text' => [
                'uk' => 'Усі права захищено.',
                'en' => 'All rights reserved.',
            ],
            'content_primary_locale' => 'uk',
            'public_locale_in_url' => true,
            'use_image_resizer' => ! app()->environment('local'),
            'global_meta_robots' => 'index,follow',
            'seo_title_separator' => '—',
            'robots_content' => 'index,follow',
            'lead_channel' => 'email',
            'lead_emails' => ['info@forum-capital.ua'],
            'message_type' => 'email',
            'message_settings' => ['from' => 'info@forum-capital.ua'],
        ];

        $setting = Setting::query()->first();

        if ($setting) {
            $setting->update($attributes);
        } else {
            $setting = Setting::query()->create([
                ...Setting::defaultAttributes(),
                ...$attributes,
            ]);
        }

        $this->attachMediaIfMissing($setting, 'assets/images/logo.svg', MediaCollections::SETTINGS_LOGO);
        $this->attachMediaIfMissing($setting, 'assets/images/settings-favicon.svg', MediaCollections::SETTINGS_FAVICON);
    }

    protected function attachMediaIfMissing(Setting $setting, string $relativePath, string $collection): void
    {
        try {
            if ($setting->hasMedia($collection)) {
                return;
            }

            $path = public_path($relativePath);

            if (! is_file($path)) {
                return;
            }

            $setting
                ->addMedia($path)
                ->preservingOriginal()
                ->toMediaCollection($collection);
        } catch (\Throwable $e) {
            return;
        }
    }
}
