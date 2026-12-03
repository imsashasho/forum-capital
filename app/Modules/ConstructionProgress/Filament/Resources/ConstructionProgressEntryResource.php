<?php

namespace App\Modules\ConstructionProgress\Filament\Resources;

use App\Modules\ConstructionProgress\Filament\Resources\ConstructionProgressEntryResource\Pages;
use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\Constructions\Support\ConstructionOptionsField;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use App\Modules\Shared\Support\Media\MediaCollections;
use App\Modules\Shared\Support\Media\MediaUploadFactory;
use App\Modules\Shared\Support\Routing\AdminPreviewUrl;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;

class ConstructionProgressEntryResource extends Resource
{
    protected static ?string $model = ConstructionProgressEntry::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Content';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.content');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.construction_progress_plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.construction_progress_single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.construction_progress_plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessContentCms() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'translations',
            'media',
            'construction.translations',
        ]);
    }

    public static function form(Form $form): Form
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
            Grid::make(12)->schema([
                Group::make([
                    TranslatableTabs::make($schemaByLocale),
                ])->columnSpan(['default' => 12, 'lg' => 9]),
                Group::make([
                    Forms\Components\Section::make(__('admin.shared.publishing'))->schema([
                        ConstructionOptionsField::make('construction_id')
                            ->label(__('admin.resources.construction_single'))
                            ->required(),
                        Forms\Components\Select::make('status')->options(ContentStatus::options())->default(ContentStatus::Draft->value)->required(),
                        Forms\Components\DatePicker::make('entry_date')->required(),
                        Forms\Components\TextInput::make('position')->numeric()->default(0),
                        MediaUploadFactory::make('image', MediaCollections::CONSTRUCTION_PROGRESS_IMAGE, __('admin.shared.preview'), multiple: true),
                    ]),
                ])->columnSpan(['default' => 12, 'lg' => 3]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('entry_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.shared.id'))->sortable(),
                SpatieMediaLibraryImageColumn::make('preview')
                    ->collection(MediaCollections::CONSTRUCTION_PROGRESS_IMAGE)
                    ->circular(),
                Tables\Columns\TextColumn::make('construction')
                    ->label(__('admin.resources.construction_single'))
                    ->getStateUsing(fn (ConstructionProgressEntry $record): string => (string) optional($record->construction?->translation())->title),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('admin.shared.title'))
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('translations', fn ($q) => $q->where('title', 'like', '%' . $search . '%'));
                    })
                    ->getStateUsing(fn (ConstructionProgressEntry $record): string => (string) optional($record->translation())->title),
                Tables\Columns\IconColumn::make('status')
                    ->label(__('admin.shared.active'))
                    ->boolean()
                    ->getStateUsing(fn (ConstructionProgressEntry $record): bool => $record->status === ContentStatus::Published->value),
                Tables\Columns\TextColumn::make('entry_date')->label(__('admin.shared.report_date'))->date()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(ContentStatus::options()),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label(__('admin.pages.open_on_site'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->button()
                    ->outlined()
                    ->size('xs')
                    ->url(fn (ConstructionProgressEntry $record): string => AdminPreviewUrl::make('projects.show', $record->construction?->slug))
                    ->visible(fn (ConstructionProgressEntry $record): bool => filled($record->construction?->slug))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                ...((auth()->user()?->canDeleteContentCms() ?? false)
                    ? [Tables\Actions\DeleteBulkAction::make()]
                    : []),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConstructionProgressEntries::route('/'),
            'create' => Pages\CreateConstructionProgressEntry::route('/create'),
            'edit' => Pages\EditConstructionProgressEntry::route('/{record}/edit'),
        ];
    }
}
