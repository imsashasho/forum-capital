<?php

namespace App\Modules\ThreeD\Filament\Resources\ThreeDAiAgentKnowledgeResource\Pages;

use App\Modules\ThreeD\Filament\Resources\ThreeDAiAgentKnowledgeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListThreeDAiAgentKnowledgeEntries extends ListRecords
{
    protected static string $resource = ThreeDAiAgentKnowledgeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label(__('admin.shared.create')),
        ];
    }
}
