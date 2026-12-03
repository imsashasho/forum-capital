<?php

namespace App\Modules\ConstructionProgress\Filament\Resources\ConstructionProgressEntryResource\Pages;

use App\Modules\ConstructionProgress\Filament\Resources\ConstructionProgressEntryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListConstructionProgressEntries extends ListRecords
{
    protected static string $resource = ConstructionProgressEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label(__('admin.shared.create')),
        ];
    }
}
