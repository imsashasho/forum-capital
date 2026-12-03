<?php

namespace App\Modules\News\Filament\Resources;

use App\Modules\Constructions\Support\ConstructionOptionsField;
use App\Modules\News\Enums\NewsType;
use App\Modules\News\Filament\Resources\NewsResource\Pages;
use App\Modules\News\Models\News;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use App\Modules\Shared\Support\Forms\TranslatableContentSchema;
use App\Modules\Shared\Support\Media\MediaCollections;
use App\Modules\Shared\Support\Media\MediaUploadFactory;
use App\Modules\Shared\Support\Routing\AdminPreviewUrl;
use App\Modules\Shared\Support\Routing\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms;
use Filament\Forms\Set;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;

class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'Content';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.content');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.news_plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.news_single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.news_plural');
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
        ]);
    }

    public static function form(Form $form): Form
    {
        $schemaByLocale = [];
        $operation = $form->getOperation();

        foreach (app_supported_locales() as $locale) {
            $schemaByLocale[$locale] = TranslatableContentSchema::make(
                "translations.{$locale}",
                withExcerpt: true,
                withSlug: false,
                canonicalSlugPath: 'slug',
                operation: $operation,
            );
        }

        return $form->schema([
            Grid::make(12)->schema([
                Group::make([
                    TranslatableTabs::make($schemaByLocale),
                    Forms\Components\Section::make(__('admin.shared.gallery'))->schema([
                        MediaUploadFactory::make('gallery', MediaCollections::NEWS_GALLERY, __('admin.shared.gallery'), true),
                    ])->collapsible(),
                ])->columnSpan(['default' => 12, 'lg' => 9]),
                Group::make([
                    Forms\Components\Section::make(__('admin.shared.publishing'))->schema([
                        Forms\Components\Select::make('type')
                            ->label(__('admin.shared.type'))
                            ->options(NewsType::options())
                            ->default(NewsType::News->value)
                            ->required()
                            ->native(false),
                        ConstructionOptionsField::make('construction_id')
                            ->label(__('admin.resources.construction_single')),
                        Forms\Components\Select::make('status')->options(ContentStatus::options())->default(ContentStatus::Draft->value)->required(),
                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText(__('admin.shared.slug_help'))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $slug = app(SlugGenerator::class)->make($state);

                                if ($slug !== null && $slug !== $state) {
                                    $set('slug', $slug);
                                }
                            }),
                        Forms\Components\DateTimePicker::make('published_at'),
                        Forms\Components\TextInput::make('position')->numeric()->default(0),
                        MediaUploadFactory::make('thumbnail', MediaCollections::NEWS_THUMBNAIL, __('admin.shared.preview')),
                    ]),
                ])->columnSpan(['default' => 12, 'lg' => 3]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.shared.id'))->sortable(),
                SpatieMediaLibraryImageColumn::make('preview')
                    ->collection(MediaCollections::NEWS_THUMBNAIL)
                    ->circular(),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('admin.shared.title'))
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('translations', fn ($q) => $q->where('title', 'like', '%' . $search . '%'));
                    })
                    ->getStateUsing(fn (News $record): string => (string) optional($record->translation())->title),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('admin.shared.type'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => NewsType::labelFor($state))
                    ->color(fn (?string $state): string => $state === NewsType::Promotions->value || $state === 'promotion' ? 'warning' : 'primary'),
                Tables\Columns\IconColumn::make('status')
                    ->label(__('admin.shared.active'))
                    ->boolean()
                    ->getStateUsing(fn (News $record): bool => $record->status === ContentStatus::Published->value),
                Tables\Columns\TextColumn::make('published_at')->label(__('admin.shared.published_at'))->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(ContentStatus::options()),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label(__('admin.shared.view_post'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (News $record): string => AdminPreviewUrl::make('news.show', $record->slug))
                    ->visible(fn (News $record): bool => filled($record->slug))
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
            'index' => Pages\ListNews::route('/'),
            'create' => Pages\CreateNews::route('/create'),
            'edit' => Pages\EditNews::route('/{record}/edit'),
        ];
    }
}
