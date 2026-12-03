<?php

namespace App\Modules\Pages\Filament\Resources\PageResource\Pages;

use App\Modules\Pages\Filament\Resources\PageResource;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Support\PageBlocks\PageBlockQueryService;
use App\Modules\Shared\Support\Pages\PageGeneratorService;
use App\Modules\Shared\Support\Pages\PageRemovalService;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Filament\SaveNotificationSupport;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditPage extends EditRecord
{
    use SaveNotificationSupport;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view_page')
                ->label(__('admin.pages.open_on_site'))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('info')
                ->url(fn (): string => url('/' . ($this->record->slug === 'home' ? '' : $this->record->slug)) . '?lang=' . app()->getLocale())
                ->openUrlInNewTab(),
            Actions\Action::make('generate')
                ->label(__('admin.pages.regenerate_files'))
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading(__('admin.pages.regenerate_files'))
                ->modalDescription(__('admin.pages.regenerate_files_confirm'))
                ->action(function (): void {
                    $created = app(PageGeneratorService::class)->generate($this->record);
                    Notification::make()
                        ->title($created ? __('admin.pages.files_generated') : __('admin.pages.files_already_exist'))
                        ->success()
                        ->send();
                }),
            Actions\Action::make('remove')
                ->label(__('admin.pages.remove_page'))
                ->requiresConfirmation()
                ->color('danger')
                ->visible(fn (): bool => (bool) $this->record->is_deletable)
                ->action(function (): void {
                    app(PageRemovalService::class)->remove($this->record);
                    $this->redirect(PageResource::getUrl('index'));
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record->slug === 'about' || $this->record->key === 'about') {
            $hasNewBlocks = $this->record->blocks()->whereIn('type', [
                \App\Modules\Pages\Support\PageBlocks\PageBlockTypes::ABOUT_HERO,
                \App\Modules\Pages\Support\PageBlocks\PageBlockTypes::ABOUT_GRID,
            ])->exists();

            if (! $hasNewBlocks) {
                (new \Database\Seeders\AboutPageBlocksSeeder())->run();
                $this->record->refresh();
            }
        } elseif ($this->record->slug === 'home' || $this->record->key === 'home') {
            $hasNewBlocks = $this->record->blocks()->whereIn('type', [
                \App\Modules\Pages\Support\PageBlocks\PageBlockTypes::HOME_HERO,
            ])->exists();

            if (! $hasNewBlocks) {
                (new \Database\Seeders\HomepageBlocksSeeder())->run();
                $this->record->refresh();
            }
        }

        $this->record->load([
            'blocks' => function ($query): void {
                $query
                    ->select([
                        'id',
                        'page_id',
                        'type',
                        'label',
                        'key',
                        'position',
                        'is_active',
                    ])
                    ->orderBy('position');
            },
        ]);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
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

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update($data);

        app(PageBlockQueryService::class)->forgetForPage((int) $record->getKey());

        return $record->refresh()->load([
            'blocks' => function ($query): void {
                $query
                    ->select([
                        'id',
                        'page_id',
                        'type',
                        'label',
                        'key',
                        'position',
                        'is_active',
                    ])
                    ->orderBy('position');
            },
        ]);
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
        Notification::make()
            ->danger()
            ->title(__('admin.not_saved'))
            ->body($this->firstValidationErrorMessage($exception))
            ->send();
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
}
