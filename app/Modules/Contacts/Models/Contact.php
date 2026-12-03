<?php

namespace App\Modules\Contacts\Models;

use App\Modules\Shared\Support\Media\MediaCollectionConfigurator;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Contact extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'contacts';

    protected $fillable = [
        'phones',
        'emails',
        'social_links',
        'sales_address',
        'sales_map_url',
        'office_latitude',
        'office_longitude',
        'complex_address',
        'complex_map_url',
        'work_schedule',
    ];

    protected $casts = [
        'phones' => 'array',
        'emails' => 'array',
        'social_links' => 'array',
        'sales_address' => 'array',
        'sales_map_url' => 'array',
        'office_latitude' => 'decimal:7',
        'office_longitude' => 'decimal:7',
        'complex_address' => 'array',
        'complex_map_url' => 'array',
        'work_schedule' => 'array',
    ];

    public static function current(): self
    {
        $contact = static::query()->first();

        if ($contact) {
            return $contact;
        }

        return static::query()->create(static::defaultAttributes());
    }

    public static function defaultAttributes(): array
    {
        return [
            'phones' => [],
            'emails' => [],
            'social_links' => [],
            'sales_address' => static::defaultLocalizedText(),
            'sales_map_url' => static::defaultLocalizedText(),
            'complex_address' => static::defaultLocalizedText(),
            'complex_map_url' => static::defaultLocalizedText(),
            'work_schedule' => [],
        ];
    }

    protected static function defaultLocalizedText(): array
    {
        $defaults = [];

        foreach (app_supported_locales() ?: [app_primary_locale()] as $locale) {
            $defaults[$locale] = null;
        }

        return $defaults;
    }

    public function registerMediaCollections(): void
    {
        $configurator = app(MediaCollectionConfigurator::class);

        $configurator->apply($this->addMediaCollection(MediaCollections::CONTACT_OFFICE_PHOTO), MediaCollections::CONTACT_OFFICE_PHOTO);
    }
}
