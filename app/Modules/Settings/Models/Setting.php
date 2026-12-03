<?php

namespace App\Modules\Settings\Models;

use App\Modules\Shared\Support\Media\MediaCollectionConfigurator;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Setting extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'site_name',
        'site_description',
        'footer_rights_text',
        'content_primary_locale',
        'public_locale_in_url',
        'use_image_resizer',
        'global_meta_robots',
        'social_instagram_url',
        'social_telegram_url',
        'social_facebook_url',
        'seo_title_separator',
        'google_site_verification',
        'google_maps_api_key',
        'robots_content',
        'script_head_end',
        'script_body_start',
        'script_body_end',
        'sitemap_generated_at',
        'header_scripts',
        'lead_channel',
        'lead_emails',
        'custom_crm_subdomain',
        'custom_crm_token',
        'custom_crm_pipeline_id',
        'g_plus_partner_id',
        'g_plus_token',
        'g_plus_building_id',
        'g_plus_adv_id',
        'leadconnectorhq_source',
        'leadconnectorhq_location_id',
        'leadconnectorhq_token',
        'message_type',
        'message_settings',
        'integrations',
    ];

    protected $casts = [
        'site_name' => 'array',
        'site_description' => 'array',
        'footer_rights_text' => 'array',
        'content_primary_locale' => 'string',
        'public_locale_in_url' => 'boolean',
        'use_image_resizer' => 'boolean',
        'global_meta_robots' => 'string',
        'phones' => 'array',
        'emails' => 'array',
        'social_links' => 'array',
        'lead_emails' => 'array',
        'custom_crm_pipeline_id' => 'integer',
        'g_plus_partner_id' => 'integer',
        'g_plus_building_id' => 'integer',
        'message_settings' => 'array',
        'integrations' => 'array',
        'sitemap_generated_at' => 'datetime',
        'work_schedule' => 'array',
    ];

    public static function current(): self
    {
        $setting = static::query()->first();

        if ($setting) {
            return $setting;
        }

        return static::create(static::defaultAttributes());
    }

    public static function defaultAttributes(): array
    {
        $locales = app_supported_locales();
        $siteName = [];
        $siteDescription = [];
        $footerRightsText = [];

        foreach ($locales !== [] ? $locales : [app_primary_locale()] as $locale) {
            $siteName[$locale] = 'Site';
            $siteDescription[$locale] = '';
            $footerRightsText[$locale] = $locale === 'en' ? 'All rights reserved.' : 'Усі права захищено.';
        }

        return [
            'site_name' => $siteName,
            'site_description' => $siteDescription,
            'footer_rights_text' => $footerRightsText,
            'content_primary_locale' => app_primary_locale(),
            'public_locale_in_url' => true,
            'use_image_resizer' => ! app()->environment('local'),
            'global_meta_robots' => 'index,follow',
            'social_facebook_url' => null,
            'social_instagram_url' => null,
            'social_telegram_url' => null,
            'seo_title_separator' => '-',
            'google_site_verification' => null,
            'robots_content' => null,
            'script_head_end' => null,
            'script_body_start' => null,
            'script_body_end' => null,
            'sitemap_generated_at' => null,
            'lead_channel' => 'email',
            'lead_emails' => [],
            'custom_crm_subdomain' => null,
            'custom_crm_token' => null,
            'custom_crm_pipeline_id' => null,
            'g_plus_partner_id' => null,
            'g_plus_token' => null,
            'g_plus_building_id' => null,
            'g_plus_adv_id' => null,
            'leadconnectorhq_source' => null,
            'leadconnectorhq_location_id' => null,
            'leadconnectorhq_token' => null,
            'message_type' => 'email',
            'message_settings' => [],
            'integrations' => [],
        ];
    }

    public function registerMediaCollections(): void
    {
        $configurator = app(MediaCollectionConfigurator::class);

        $configurator->apply($this->addMediaCollection(MediaCollections::SETTINGS_LOGO), MediaCollections::SETTINGS_LOGO);
        $configurator->apply($this->addMediaCollection(MediaCollections::SETTINGS_FAVICON), MediaCollections::SETTINGS_FAVICON);
    }
}
