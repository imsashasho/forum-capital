<?php

namespace App\Modules\Constructions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConstructionTranslation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'construction_id',
        'locale',
        'title',
        'excerpt',
        'tagline',
        'class_label',
        'location',
        'infrastructure_text',
        'stats',
        'specs',
        'purchase_terms',
        'seo_title',
        'seo_description',
        'canonical',
        'robots',
    ];

    protected $casts = [
        'stats' => 'array',
        'specs' => 'array',
        'purchase_terms' => 'array',
    ];

    public function construction(): BelongsTo
    {
        return $this->belongsTo(Construction::class);
    }
}
