<?php

namespace App\Modules\Pages\Filament\Resources\PageResource\Pages;

use App\Modules\Pages\Filament\Resources\PageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate_sitemap')
                ->label(__('admin.pages.generate_sitemap'))
                ->icon('heroicon-o-globe-alt')
                ->requiresConfirmation()
                ->action(fn () => app(\App\Modules\Shared\Support\Sitemap\SitemapGenerationService::class)->generate()),
            Actions\CreateAction::make()->label(__('admin.shared.create')),
        ];
    }
}
