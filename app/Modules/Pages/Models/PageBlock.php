<?php

namespace App\Modules\Pages\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageBlock extends Model
{
    protected $fillable = [
        'page_id',
        'type',
        'label',
        'key',
        'position',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'position' => 'integer',
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PageBlockTranslation::class)->orderBy('locale');
    }

    public function translationForLocale(string $locale): ?PageBlockTranslation
    {
        if (! in_array($locale, app_supported_locales(), true)) {
            return null;
        }

        return $this->translations->firstWhere('locale', $locale);
    }
}
