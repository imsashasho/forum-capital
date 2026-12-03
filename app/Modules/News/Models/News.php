<?php

namespace App\Modules\News\Models;

use App\Modules\Constructions\Models\Construction;
use App\Modules\News\Enums\NewsType;
use App\Modules\Shared\Support\Media\MediaCollectionConfigurator;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class News extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'slug',
        'type',
        'status',
        'published_at',
        'position',
        'construction_id',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function typeLabel(): string
    {
        return NewsType::labelFor($this->type);
    }

    public function construction(): BelongsTo
    {
        return $this->belongsTo(Construction::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(NewsTranslation::class);
    }

    public function translation(?string $locale = null): ?NewsTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', config('app.fallback_locale'))
            ?? $this->translations->first();
    }

    public function registerMediaCollections(): void
    {
        $configurator = app(MediaCollectionConfigurator::class);

        $configurator->apply($this->addMediaCollection(MediaCollections::NEWS_THUMBNAIL), MediaCollections::NEWS_THUMBNAIL);
        $configurator->apply($this->addMediaCollection(MediaCollections::NEWS_GALLERY), MediaCollections::NEWS_GALLERY);
        $configurator->apply($this->addMediaCollection(MediaCollections::OG_IMAGE), MediaCollections::OG_IMAGE);
    }
}
