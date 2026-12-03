<?php

namespace App\Modules\Constructions\Filament\Resources\ConstructionResource\Pages;

use App\Modules\Constructions\Filament\Resources\ConstructionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListConstructions extends ListRecords
{
    protected static string $resource = ConstructionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label(__('admin.shared.create')),
        ];
    }
}
