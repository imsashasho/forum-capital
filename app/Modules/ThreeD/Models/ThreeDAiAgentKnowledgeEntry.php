<?php

namespace App\Modules\ThreeD\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ThreeDAiAgentKnowledgeEntry extends Model
{
    protected $table = 'three_d_ai_agent_knowledge_entries';

    protected $fillable = [
        'topic',
        'category',
        'always_escalate',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'always_escalate' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(ThreeDAiAgentKnowledgeEntryTranslation::class, 'knowledge_entry_id');
    }

    public function translation(?string $locale = null): ?ThreeDAiAgentKnowledgeEntryTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', app_primary_locale())
            ?? $this->translations->first();
    }
}
