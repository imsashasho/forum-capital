<?php

namespace App\Modules\Constructions\Support;

use App\Modules\Constructions\Models\Construction;

class ConstructionExportService
{
    public function headers(): array
    {
        return ['id', 'status', 'report_date', 'position', 'locale', 'title', 'slug', 'excerpt'];
    }

    public function rows(): array
    {
        $rows = [];

        $items = Construction::query()
            ->with('translations')
            ->orderBy('id')
            ->get();

        foreach ($items as $item) {
            foreach ($item->translations as $translation) {
                $rows[] = [
                    $item->id,
                    $item->status,
                    optional($item->report_date)?->toDateString(),
                    $item->position,
                    $translation->locale,
                    $translation->title,
                    $item->slug,
                    (string) $translation->excerpt,
                ];
            }
        }

        return $rows;
    }
}
