<?php

namespace App\Modules\Users\Filament\Resources\UserResource\Pages;

use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use App\Modules\Users\Filament\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    use SaveNotificationSupport;

    protected static string $resource = UserResource::class;
}
