<?php

namespace App\Modules\Constructions\Filament\Resources\ConstructionResource\Pages;

use App\Modules\Constructions\Filament\Resources\ConstructionResource;
use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Routing\AdminPreviewUrl;
use App\Modules\Shared\Support\Routing\SlugGenerator;
use App\Modules\Shared\Support\Translations\ModelTranslationSyncService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EditConstruction extends EditRecord
{
    use SaveNotificationSupport;

    protected static string $resource = ConstructionResource::class;

    protected array $translations = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $translations = [];

        foreach ($this->record->translations as $translation) {
            $translations[$translation->locale] = $translation->only([
                'title',
                'excerpt',
                'tagline',
                'class_label',
                'location',
                'infrastructure_text',
                'stats',
                'specs',
                'purchase_terms',
                'seo_title',
                'seo_description',
                'canonical',
                'robots',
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
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null);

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
                ->url(fn (): string => AdminPreviewUrl::make('projects.show', $this->previewSlug()))
                ->visible(fn (): bool => filled($this->previewSlug()))
                ->openUrlInNewTab(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function previewSlug(): ?string
    {
        return $this->record->slug;
    }

    protected function resolveSlug(?string $slug): string
    {
        $slugger = app(SlugGenerator::class);
        $currentLocale = (string) app()->getLocale();
        $primaryLocale = app_primary_locale();
        $currentTitle = $this->translations[$currentLocale]['title'] ?? null;
        $primaryTitle = $this->translations[$primaryLocale]['title'] ?? null;
        $fallbackPayload = collect($this->translations)->first(fn ($payload) => is_array($payload) && filled($payload['title'] ?? null));

        return $slugger->make($slug)
            ?? $slugger->make($currentTitle)
            ?? $slugger->make($primaryTitle)
            ?? $slugger->make(is_array($fallbackPayload) ? ($fallbackPayload['title'] ?? null) : null)
            ?? 'construction-' . $this->record->id;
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
