<?php

namespace App\Modules\Pages\Filament\Resources\PageResource\Pages;

use App\Modules\Pages\Filament\Resources\PageResource;
use App\Modules\Shared\Support\Pages\PageGeneratorService;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    use SaveNotificationSupport;

    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $locales = app_supported_locales();
        $primaryLocale = app_primary_locale();

        $data['title'] = PrimaryLocaleMirror::mirrorMissingLocales(
            $this->filterSupportedLocales(is_array($data['title'] ?? null) ? $data['title'] : [], $locales),
            $locales,
            $primaryLocale
        );

        $data['seo'] = PrimaryLocaleMirror::mirrorMissingLocales(
            $this->filterSupportedLocales(is_array($data['seo'] ?? null) ? $data['seo'] : [], $locales),
            $locales,
            $primaryLocale
        );

        return $data;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $locales
     * @return array<string, mixed>
     */
    protected function filterSupportedLocales(array $payload, array $locales): array
    {
        if ($locales === []) {
            return [];
        }

        return array_intersect_key($payload, array_flip($locales));
    }

    protected function afterCreate(): void
    {
        app(PageGeneratorService::class)->generate($this->record);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('admin.saved');
    }
}
