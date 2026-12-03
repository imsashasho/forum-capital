<?php

namespace App\Modules\Leads\Models;

use Illuminate\Database\Eloquent\Model;

class LeadSubmission extends Model
{
    protected $fillable = [
        'form_name',
        'source',
        'name',
        'phone',
        'email',
        'channel',
        'destination',
        'is_sent',
        'sent_at',
        'error_text',
        'payload',
    ];

    protected $casts = [
        'destination' => 'array',
        'payload' => 'array',
        'is_sent' => 'boolean',
        'sent_at' => 'datetime',
    ];
}
