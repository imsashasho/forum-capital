<?php

namespace App\Modules\Constructions\Filament\Resources\ConstructionResource\Pages;

use App\Modules\Constructions\Filament\Resources\ConstructionResource;
use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Routing\SlugGenerator;
use App\Modules\Shared\Support\Translations\ModelTranslationSyncService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

class CreateConstruction extends CreateRecord
{
    use SaveNotificationSupport;

    protected static string $resource = ConstructionResource::class;

    protected array $translations = [];

    protected function mutateFormDataBeforeCreate(array $data): array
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
            ?? 'construction-' . uniqid();
    }
}
