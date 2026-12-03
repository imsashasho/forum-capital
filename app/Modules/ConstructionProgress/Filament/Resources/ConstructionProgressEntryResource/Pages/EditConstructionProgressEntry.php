<?php

namespace App\Modules\ConstructionProgress\Filament\Resources\ConstructionProgressEntryResource\Pages;

use App\Modules\ConstructionProgress\Filament\Resources\ConstructionProgressEntryResource;
use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Routing\AdminPreviewUrl;
use App\Modules\Shared\Support\Translations\ModelTranslationSyncService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;

class EditConstructionProgressEntry extends EditRecord
{
    use SaveNotificationSupport;

    protected static string $resource = ConstructionProgressEntryResource::class;

    protected array $translations = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $translations = [];

        foreach ($this->record->translations as $translation) {
            $translations[$translation->locale] = $translation->only([
                'title', 'heading', 'intro', 'list_title', 'list', 'outro',
            ]);
        }

        $data['translations'] = $translations;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->translations = Arr::pull($data, 'translations', []);
        $this->translations = PrimaryLocaleMirror::mirrorMissingLocales(
            is_array($this->translations) ? $this->translations : [],
            app_supported_locales(),
            app_primary_locale()
        );

        return $data;
    }

    protected function afterSave(): void
    {
        try {
            app(ModelTranslationSyncService::class)->sync($this->record, 'translations', $this->translations);
        } catch (\Throwable $exception) {
            throw $this->validationExceptionFromThrowable($exception);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view_post')
                ->label(__('admin.shared.view_post'))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn (): string => AdminPreviewUrl::make('projects.show', $this->record->construction?->slug))
                ->visible(fn (): bool => filled($this->record->construction?->slug))
                ->openUrlInNewTab(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('admin.saved');
    }
}
