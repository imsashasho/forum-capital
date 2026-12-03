<?php

namespace App\Modules\ConstructionProgress\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConstructionProgressEntryTranslation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'entry_id',
        'locale',
        'title',
        'heading',
        'intro',
        'list_title',
        'list',
        'outro',
    ];

    protected $casts = [
        'list' => 'array',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ConstructionProgressEntry::class, 'entry_id');
    }
}
