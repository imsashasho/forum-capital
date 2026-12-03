<?php

namespace App\Modules\ThreeD\Filament\Resources\ThreeDAiAgentKnowledgeResource\Pages;

use App\Modules\ThreeD\Filament\Resources\ThreeDAiAgentKnowledgeResource;
use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Translations\ModelTranslationSyncService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EditThreeDAiAgentKnowledgeEntry extends EditRecord
{
    use SaveNotificationSupport;

    protected static string $resource = ThreeDAiAgentKnowledgeResource::class;

    protected array $translations = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $translations = [];

        foreach ($this->record->translations as $translation) {
            $translations[$translation->locale] = $translation->only([
                'question_examples',
                'answer',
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
            Actions\DeleteAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('admin.saved');
    }

    protected function onValidationError(ValidationException $exception): void
    {
        $this->sendValidationErrorNotification($exception);
    }

    protected function sendValidationErrorNotification(ValidationException $exception): void
    {
        \Filament\Notifications\Notification::make()
            ->danger()
            ->title(__('admin.not_saved'))
            ->body($this->firstValidationErrorMessage($exception))
            ->send();
    }
}
