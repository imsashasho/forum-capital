<?php

namespace App\Modules\Users\Filament\Resources\UserResource\Pages;

use App\Modules\Users\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label(__('admin.shared.create')),
        ];
    }
}
