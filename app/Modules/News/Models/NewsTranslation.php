<?php

namespace App\Modules\News\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsTranslation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'news_id',
        'locale',
        'title',
        'excerpt',
        'content',
        'seo_title',
        'seo_description',
        'canonical',
        'robots',
    ];

    public function getContentHtmlAttribute(): string
    {
        $raw = (string) ($this->attributes['content'] ?? '');
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^\s*<pre>(.*)<\/pre>\s*$/s', $raw, $matches)) {
            return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $raw;
    }

    public function news(): BelongsTo
    {
        return $this->belongsTo(News::class);
    }
}
