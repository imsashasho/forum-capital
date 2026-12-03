<?php

namespace App\Modules\ConstructionProgress\Models;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Shared\Support\Media\MediaCollectionConfigurator;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class ConstructionProgressEntry extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'construction_id',
        'entry_date',
        'status',
        'position',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];

    public function construction(): BelongsTo
    {
        return $this->belongsTo(Construction::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ConstructionProgressEntryTranslation::class, 'entry_id');
    }

    public function translation(?string $locale = null): ?ConstructionProgressEntryTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', config('app.fallback_locale'))
            ?? $this->translations->first();
    }

    public function registerMediaCollections(): void
    {
        $configurator = app(MediaCollectionConfigurator::class);

        $configurator->apply($this->addMediaCollection(MediaCollections::CONSTRUCTION_PROGRESS_IMAGE), MediaCollections::CONSTRUCTION_PROGRESS_IMAGE);
    }
}
