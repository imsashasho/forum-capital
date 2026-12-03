<?php

namespace App\Modules\Constructions\Support;

use App\Modules\Constructions\Models\Construction;
use Filament\Forms\Components\Select;

class ConstructionOptionsField
{
    public static function make(string $name = 'construction_id'): Select
    {
        return Select::make($name)
            ->searchable()
            ->preload()
            ->options(fn (): array => static::options())
            ->getSearchResultsUsing(fn (string $search): array => static::options($search))
            ->getOptionLabelUsing(fn ($value): ?string => optional(Construction::find($value)?->translation())->title);
    }

    protected static function options(?string $search = null): array
    {
        return Construction::query()
            ->when(
                filled($search),
                fn ($query) => $query->whereHas('translations', fn ($q) => $q->where('title', 'like', '%' . $search . '%'))
            )
            ->with('translations')
            ->limit($search !== null ? 50 : 200)
            ->get()
            ->mapWithKeys(fn (Construction $construction): array => [
                $construction->id => (string) optional($construction->translation())->title ?: ('#' . $construction->id),
            ])
            ->all();
    }
}
