<?php

namespace App\Modules\ThreeD\Models;

use Illuminate\Database\Eloquent\Model;

class ThreeDAiAgentChatMessage extends Model
{
    protected $table = 'three_d_ai_agent_chat_messages';

    protected $fillable = [
        'session_hash',
        'role',
        'text',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
}
