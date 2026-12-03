<?php

namespace App\Modules\Constructions\Models;

use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\Shared\Support\Media\MediaCollectionConfigurator;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Construction extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'slug',
        'report_date',
        'status',
        'position',
        'stage',
        'price_from',
        'latitude',
        'longitude',
        'sales_office_latitude',
        'sales_office_longitude',
        'territory_polygon',
        'website_url',
        'video_url',
    ];

    protected $casts = [
        'report_date' => 'date',
        'price_from' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'sales_office_latitude' => 'decimal:7',
        'sales_office_longitude' => 'decimal:7',
        'territory_polygon' => 'array',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(ConstructionTranslation::class);
    }

    public function progressEntries(): HasMany
    {
        return $this->hasMany(ConstructionProgressEntry::class)->orderByDesc('entry_date')->orderBy('position');
    }

    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        if (blank($this->video_url)) {
            return null;
        }

        $videoId = null;

        if (preg_match('/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:embed\/|watch\?v=|shorts\/))([A-Za-z0-9_-]{6,})/', (string) $this->video_url, $matches)) {
            $videoId = $matches[1];
        } elseif (preg_match('/^[A-Za-z0-9_-]{6,}$/', trim((string) $this->video_url))) {
            $videoId = trim((string) $this->video_url);
        }

        if ($videoId === null) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/' . $videoId;
    }

    public function translation(?string $locale = null): ?ConstructionTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', config('app.fallback_locale'))
            ?? $this->translations->first();
    }

    public function registerMediaCollections(): void
    {
        $configurator = app(MediaCollectionConfigurator::class);

        $configurator->apply($this->addMediaCollection(MediaCollections::CONSTRUCTION_MAIN), MediaCollections::CONSTRUCTION_MAIN);
        $configurator->apply($this->addMediaCollection(MediaCollections::CONSTRUCTION_HERO), MediaCollections::CONSTRUCTION_HERO);
        $configurator->apply($this->addMediaCollection(MediaCollections::CONSTRUCTION_GALLERY), MediaCollections::CONSTRUCTION_GALLERY);
        $configurator->apply($this->addMediaCollection(MediaCollections::CONSTRUCTION_LOGO), MediaCollections::CONSTRUCTION_LOGO);
        $configurator->apply($this->addMediaCollection(MediaCollections::CONSTRUCTION_SALES_OFFICE_PHOTO), MediaCollections::CONSTRUCTION_SALES_OFFICE_PHOTO);
        $configurator->apply($this->addMediaCollection(MediaCollections::OG_IMAGE), MediaCollections::OG_IMAGE);
    }
}
