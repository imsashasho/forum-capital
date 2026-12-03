<?php

namespace App\Modules\Constructions\Filament\Resources\ConstructionResource\RelationManagers;

use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use App\Modules\Shared\Support\Media\MediaCollections;
use App\Modules\Shared\Support\Media\MediaUploadFactory;
use App\Modules\Shared\Support\Routing\AdminPreviewUrl;
use App\Modules\Shared\Support\Translations\ModelTranslationSyncService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class ProgressEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'progressEntries';

    protected array $pendingTranslations = [];

    protected static ?string $title = null;

    public function getTableHeading(): string
    {
        return __('admin.resources.construction_progress_plural');
    }

    public function form(Form $form): Form
    {
        $schemaByLocale = [];

        foreach (app_supported_locales() as $locale) {
            $schemaByLocale[$locale] = [
                Forms\Components\TextInput::make("translations.{$locale}.title")
                    ->label(__('admin.shared.title'))
                    ->required($locale === app_primary_locale())
                    ->maxLength(255),
                Forms\Components\TextInput::make("translations.{$locale}.heading")
                    ->label(__('admin.construction_progress.heading'))
                    ->maxLength(255),
                Forms\Components\Textarea::make("translations.{$locale}.intro")
                    ->label(__('admin.construction_progress.intro'))
                    ->rows(3),
                Forms\Components\TextInput::make("translations.{$locale}.list_title")
                    ->label(__('admin.construction_progress.list_title'))
                    ->maxLength(255),
                Forms\Components\Repeater::make("translations.{$locale}.list")
                    ->label(__('admin.construction_progress.list'))
                    ->default([])
                    ->collapsible()
                    ->addActionLabel(__('admin.construction_progress.list_add'))
                    ->itemLabel(fn (array $state): ?string => $state['row_text'] ?? null)
                    ->schema([
                        Forms\Components\TextInput::make('row_text')
                            ->label(__('admin.construction_progress.list_row'))
                            ->placeholder(__('admin.construction_progress.list_placeholder')),
                    ])
                    ->columnSpanFull(),
                Forms\Components\Textarea::make("translations.{$locale}.outro")
                    ->label(__('admin.construction_progress.outro'))
                    ->rows(3),
            ];
        }

        return $form->schema([
            TranslatableTabs::make($schemaByLocale),
            Forms\Components\Grid::make(3)->schema([
                Forms\Components\DatePicker::make('entry_date')->required(),
                Forms\Components\Select::make('status')->options(ContentStatus::options())->default(ContentStatus::Draft->value)->required(),
                Forms\Components\TextInput::make('position')->numeric()->default(0),
            ]),
            MediaUploadFactory::make('image', MediaCollections::CONSTRUCTION_PROGRESS_IMAGE, __('admin.shared.preview')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'media']))
            ->reorderable('position')
            ->defaultSort('position')
            ->columns([
                SpatieMediaLibraryImageColumn::make('preview')
                    ->collection(MediaCollections::CONSTRUCTION_PROGRESS_IMAGE)
                    ->circular(),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('admin.shared.title'))
                    ->getStateUsing(fn (ConstructionProgressEntry $record): string => (string) optional($record->translation())->title),
                Tables\Columns\TextColumn::make('entry_date')->label(__('admin.shared.report_date'))->date()->sortable(),
                Tables\Columns\IconColumn::make('status')
                    ->label(__('admin.shared.active'))
                    ->boolean()
                    ->getStateUsing(fn (ConstructionProgressEntry $record): bool => $record->status === ContentStatus::Published->value),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $this->pendingTranslations = PrimaryLocaleMirror::mirrorMissingLocales(
                            Arr::pull($data, 'translations', []),
                            app_supported_locales(),
                            app_primary_locale(),
                        );

                        return $data;
                    })
                    ->after(function (ConstructionProgressEntry $record): void {
                        app(ModelTranslationSyncService::class)->sync($record, 'translations', $this->pendingTranslations);
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label(__('admin.pages.open_on_site'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->button()
                    ->outlined()
                    ->size('xs')
                    ->url(fn (): string => AdminPreviewUrl::make('projects.show', $this->getOwnerRecord()->slug))
                    ->visible(fn (): bool => filled($this->getOwnerRecord()->slug))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make()
                    ->mutateRecordDataUsing(function (array $data, ConstructionProgressEntry $record): array {
                        $translations = [];

                        foreach ($record->translations as $translation) {
                            $translations[$translation->locale] = $translation->only([
                                'title', 'heading', 'intro', 'list_title', 'list', 'outro',
                            ]);
                        }

                        $data['translations'] = $translations;

                        return $data;
                    })
                    ->mutateFormDataUsing(function (array $data): array {
                        $this->pendingTranslations = PrimaryLocaleMirror::mirrorMissingLocales(
                            Arr::pull($data, 'translations', []),
                            app_supported_locales(),
                            app_primary_locale(),
                        );

                        return $data;
                    })
                    ->after(function (ConstructionProgressEntry $record): void {
                        app(ModelTranslationSyncService::class)->sync($record, 'translations', $this->pendingTranslations);
                    }),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => auth()->user()?->canDeleteContentCms() ?? false),
            ])
            ->bulkActions([
                ...((auth()->user()?->canDeleteContentCms() ?? false)
                    ? [Tables\Actions\DeleteBulkAction::make()]
                    : []),
            ]);
    }
}
