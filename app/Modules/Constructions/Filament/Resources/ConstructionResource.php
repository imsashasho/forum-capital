<?php

namespace App\Modules\Constructions\Filament\Resources;

use App\Modules\Constructions\Enums\ConstructionStage;
use App\Modules\Constructions\Filament\Resources\ConstructionResource\Pages;
use App\Modules\Constructions\Filament\Resources\ConstructionResource\RelationManagers\ProgressEntriesRelationManager;
use App\Modules\Constructions\Models\Construction;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use App\Modules\Shared\Support\Forms\TranslatableContentSchema;
use App\Modules\Shared\Support\Media\MediaCollections;
use App\Modules\Shared\Support\Media\MediaUploadFactory;
use App\Modules\Shared\Support\Routing\AdminPreviewUrl;
use App\Modules\Shared\Support\Routing\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;

class ConstructionResource extends Resource
{
    protected static ?string $model = Construction::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Content';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.content');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.constructions_plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.construction_single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.constructions_plural');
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
            $baseSchema = TranslatableContentSchema::make(
                "translations.{$locale}",
                true,
                'none',
                false,
                'slug',
                __('admin.constructions.short_description'),
                $operation,
            );

            // TranslatableContentSchema::make() always appends the SEO Section last;
            // pop it off so the new fields land before it, then push it back on.
            $seoSection = array_pop($baseSchema);

            $schemaByLocale[$locale] = [
                ...$baseSchema,
                Forms\Components\TextInput::make("translations.{$locale}.tagline")
                    ->label(__('admin.constructions.tagline'))
                    ->maxLength(255),
                Forms\Components\TextInput::make("translations.{$locale}.class_label")
                    ->label(__('admin.constructions.class_label'))
                    ->maxLength(255),
                Forms\Components\TextInput::make("translations.{$locale}.location")
                    ->label(__('admin.constructions.location'))
                    ->maxLength(255),
                Forms\Components\Textarea::make("translations.{$locale}.infrastructure_text")
                    ->label(__('admin.constructions.infrastructure_text'))
                    ->rows(4),
                Forms\Components\Section::make(__('admin.constructions.stats'))
                    ->schema([
                        Forms\Components\Repeater::make("translations.{$locale}.stats")
                            ->label(__('admin.constructions.stats'))
                            ->default([])
                            ->collapsible()
                            ->addActionLabel(__('admin.constructions.stats_add'))
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label(__('admin.constructions.stat_label'))
                                    ->required(),
                                Forms\Components\TextInput::make('value')
                                    ->label(__('admin.constructions.stat_value'))
                                    ->required(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
                Forms\Components\Section::make(__('admin.constructions.specs'))
                    ->schema([
                        Forms\Components\Repeater::make("translations.{$locale}.specs")
                            ->label(__('admin.constructions.specs'))
                            ->default([])
                            ->collapsible()
                            ->addActionLabel(__('admin.constructions.specs_add'))
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label(__('admin.constructions.spec_label'))
                                    ->required(),
                                Forms\Components\TextInput::make('value')
                                    ->label(__('admin.constructions.spec_value'))
                                    ->required(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
                Forms\Components\Section::make(__('admin.constructions.purchase_terms'))
                    ->schema([
                        Forms\Components\Repeater::make("translations.{$locale}.purchase_terms")
                            ->label(__('admin.constructions.purchase_terms'))
                            ->default([])
                            ->collapsible()
                            ->addActionLabel(__('admin.constructions.purchase_terms_add'))
                            ->itemLabel(fn (array $state): ?string => $state['heading'] ?? null)
                            ->schema([
                                Forms\Components\TextInput::make('heading')
                                    ->label(__('admin.constructions.purchase_term_heading'))
                                    ->required(),
                                Forms\Components\Textarea::make('text')
                                    ->label(__('admin.constructions.purchase_term_text'))
                                    ->rows(2),
                                Forms\Components\TextInput::make('cta_label')
                                    ->label(__('admin.constructions.purchase_term_cta_label')),
                                // ->url() тут не підходить: правило `url` вимагає
                                // абсолютного посилання зі схемою, а кнопка умов
                                // придбання зазвичай веде на якір тієї ж сторінки
                                // (#contacts) — і збереження падало з помилкою.
                                // Тож дозволяємо якорі та внутрішні шляхи, але
                                // javascript: лишаємо забороненим: значення йде
                                // прямо в href на публічній сторінці.
                                Forms\Components\TextInput::make('cta_url')
                                    ->label(__('admin.constructions.purchase_term_cta_url'))
                                    ->helperText(__('admin.constructions.purchase_term_cta_url_helper'))
                                    ->maxLength(255)
                                    ->nullable()
                                    ->rules(['regex:/^(https?:\/\/[^\s]+|\/[^\s]*|#[^\s]+|mailto:[^\s]+|tel:[^\s]+)$/i']),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
                $seoSection,
            ];
        }

        return $form->schema([
            Grid::make(12)->schema([
                Group::make([
                    TranslatableTabs::make($schemaByLocale),
                    Forms\Components\Section::make(__('admin.constructions.hero_gallery'))
                        ->schema([
                            MediaUploadFactory::make('hero', MediaCollections::CONSTRUCTION_HERO, __('admin.constructions.hero_gallery'), true),
                        ])
                        ->description(__('admin.constructions.hero_gallery_help'))
                        ->collapsible(),
                    Forms\Components\Section::make(__('admin.shared.gallery'))->schema([
                        MediaUploadFactory::make('gallery', MediaCollections::CONSTRUCTION_GALLERY, __('admin.shared.gallery'), true),
                    ])->collapsible(),
                ])->columnSpan(['default' => 12, 'lg' => 9]),
                Group::make([
                    Forms\Components\Section::make(__('admin.shared.publishing'))->schema([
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
                        Forms\Components\DatePicker::make('report_date'),
                        Forms\Components\TextInput::make('position')->numeric()->default(0),
                        MediaUploadFactory::make('main_image', MediaCollections::CONSTRUCTION_MAIN, __('admin.shared.preview')),
                    ]),
                    Forms\Components\Section::make(__('admin.constructions.parameters'))->schema([
                        Forms\Components\Select::make('stage')
                            ->label(__('admin.constructions.stage'))
                            ->options(ConstructionStage::options())
                            ->default(ConstructionStage::Building->value)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('price_from')
                            ->label(__('admin.constructions.price_from'))
                            ->numeric()
                            ->minValue(0),
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('latitude')
                                ->label(__('admin.constructions.latitude'))
                                ->numeric()
                                ->minValue(-90)
                                ->maxValue(90),
                            Forms\Components\TextInput::make('longitude')
                                ->label(__('admin.constructions.longitude'))
                                ->numeric()
                                ->minValue(-180)
                                ->maxValue(180),
                        ]),
                        // Необов'язкова друга точка на тій самій мапі
                        // (project-infrastructure) — офіс продажу часто не
                        // на території ЖК. Порожні координати — фронт
                        // просто не додає другий маркер, див. show.blade.php.
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('sales_office_latitude')
                                ->label(__('admin.constructions.sales_office_latitude'))
                                ->helperText(__('admin.constructions.sales_office_helper'))
                                ->numeric()
                                ->minValue(-90)
                                ->maxValue(90),
                            Forms\Components\TextInput::make('sales_office_longitude')
                                ->label(__('admin.constructions.sales_office_longitude'))
                                ->numeric()
                                ->minValue(-180)
                                ->maxValue(180),
                        ]),
                        // Фото в мітці офісу продажу. Без нього мітка показує
                        // головне фото ЖК, тож поле необов'язкове.
                        MediaUploadFactory::make(
                            'sales_office_photo',
                            MediaCollections::CONSTRUCTION_SALES_OFFICE_PHOTO,
                            __('admin.constructions.sales_office_photo')
                        )->helperText(__('admin.constructions.sales_office_photo_helper')),
                        // Контур території ЖК на мапі project-infrastructure.
                        // Один рядок — одна точка "широта, довгота", у порядку
                        // обходу контуру. Текстове поле, а не Repeater: контур
                        // часто має 15-40+ точок, і їх зручніше вставити одним
                        // шматком (напр. з Google My Maps), ніж заповнювати
                        // по одній у десятках окремих полів.
                        Forms\Components\Textarea::make('territory_polygon')
                            ->label(__('admin.constructions.territory_polygon'))
                            ->helperText(__('admin.constructions.territory_polygon_helper'))
                            ->rows(6)
                            ->formatStateUsing(function ($state) {
                                if (! is_array($state)) {
                                    return $state;
                                }

                                return collect($state)
                                    ->map(fn ($point) => ($point['lat'] ?? '') . ', ' . ($point['lng'] ?? ''))
                                    ->implode("\n");
                            })
                            ->dehydrateStateUsing(function (?string $state) {
                                $points = collect(preg_split('/\r\n|\r|\n/', (string) $state))
                                    ->map(fn ($line) => trim($line))
                                    ->filter()
                                    ->map(function ($line) {
                                        $parts = array_map('trim', explode(',', $line));

                                        if (count($parts) !== 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
                                            return null;
                                        }

                                        return ['lat' => (float) $parts[0], 'lng' => (float) $parts[1]];
                                    })
                                    ->filter()
                                    ->values();

                                return $points->isEmpty() ? null : $points->all();
                            })
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('website_url')
                            ->label(__('admin.constructions.website_url'))
                            ->url()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('video_url')
                            ->label(__('admin.constructions.video_url'))
                            ->maxLength(255)
                            ->helperText(__('admin.constructions.video_url_help')),
                        MediaUploadFactory::make('logo', MediaCollections::CONSTRUCTION_LOGO, __('admin.constructions.logo')),
                    ])->collapsible(),
                ])->columnSpan(['default' => 12, 'lg' => 3]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Порядок відображення проєктів на сайті (публічні "Проєкти" й
            // блок на головній) керується полем position — reorderable дає
            // перетягувати рядки прямо в списку замість ручного правлення id.
            ->reorderable('position')
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.shared.id'))->sortable(),
                SpatieMediaLibraryImageColumn::make('preview')
                    ->collection(MediaCollections::CONSTRUCTION_MAIN)
                    ->circular(),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('admin.shared.title'))
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('translations', fn ($q) => $q->where('title', 'like', '%' . $search . '%'));
                    })
                    ->getStateUsing(fn (Construction $record): string => (string) optional($record->translation())->title),
                Tables\Columns\IconColumn::make('status')
                    ->label(__('admin.shared.active'))
                    ->boolean()
                    ->getStateUsing(fn (Construction $record): bool => $record->status === ContentStatus::Published->value),
                Tables\Columns\TextColumn::make('report_date')->label(__('admin.shared.report_date'))->date()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(ContentStatus::options()),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label(__('admin.shared.view_post'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Construction $record): string => AdminPreviewUrl::make('projects.show', $record->slug))
                    ->visible(fn (Construction $record): bool => filled($record->slug))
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
            'index' => Pages\ListConstructions::route('/'),
            'create' => Pages\CreateConstruction::route('/create'),
            'edit' => Pages\EditConstruction::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            ProgressEntriesRelationManager::class,
        ];
    }
}
