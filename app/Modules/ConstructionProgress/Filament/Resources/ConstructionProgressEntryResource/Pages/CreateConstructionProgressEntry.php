<?php

namespace App\Modules\ConstructionProgress\Filament\Resources\ConstructionProgressEntryResource\Pages;

use App\Modules\ConstructionProgress\Filament\Resources\ConstructionProgressEntryResource;
use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Translations\ModelTranslationSyncService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

class CreateConstructionProgressEntry extends CreateRecord
{
    use SaveNotificationSupport;

    protected static string $resource = ConstructionProgressEntryResource::class;

    protected array $translations = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->translations = Arr::pull($data, 'translations', []);
        $this->translations = PrimaryLocaleMirror::mirrorMissingLocales(
            is_array($this->translations) ? $this->translations : [],
            app_supported_locales(),
            app_primary_locale()
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        try {
            app(ModelTranslationSyncService::class)->sync($this->record, 'translations', $this->translations);
        } catch (\Throwable $exception) {
            throw $this->validationExceptionFromThrowable($exception);
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('admin.saved');
    }
}
