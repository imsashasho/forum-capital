<?php

namespace App\Modules\News\Support;

use App\Modules\News\Models\News;

class NewsExportService
{
    public function headers(): array
    {
        return ['id', 'status', 'published_at', 'position', 'locale', 'title', 'slug', 'excerpt', 'content'];
    }

    public function rows(): array
    {
        $rows = [];

        $items = News::query()
            ->with('translations')
            ->orderBy('id')
            ->get();

        foreach ($items as $item) {
            foreach ($item->translations as $translation) {
                $rows[] = [
                    $item->id,
                    $item->status,
                    optional($item->published_at)?->toDateTimeString(),
                    $item->position,
                    $translation->locale,
                    $translation->title,
                    $item->slug,
                    $translation->excerpt,
                    strip_tags((string) $translation->content),
                ];
            }
        }

        return $rows;
    }
}
