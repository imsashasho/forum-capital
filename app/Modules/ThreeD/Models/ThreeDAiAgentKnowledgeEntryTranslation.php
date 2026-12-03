<?php

namespace App\Modules\ThreeD\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThreeDAiAgentKnowledgeEntryTranslation extends Model
{
    protected $table = 'three_d_ai_agent_knowledge_entry_translations';

    public $timestamps = false;

    protected $fillable = [
        'knowledge_entry_id',
        'locale',
        'question_examples',
        'answer',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ThreeDAiAgentKnowledgeEntry::class, 'knowledge_entry_id');
    }
}
