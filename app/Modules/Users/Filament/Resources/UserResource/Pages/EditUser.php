<?php

namespace App\Modules\Users\Filament\Resources\UserResource\Pages;

use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use App\Modules\Users\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use SaveNotificationSupport;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
