<?php

namespace App\Modules\Pages\Filament\Resources;

use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Filament\Resources\PageResource\Pages;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Support\PageBlocks\PageBlockTypes;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use App\Modules\Shared\Support\Pages\PageGeneratorService;
use App\Modules\Shared\Support\Pages\PageRemovalService;
use App\Modules\Shared\Support\Seo\SeoTranslationFields;
use Filament\Forms;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Content';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.content');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.pages');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.page');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.pages');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessContentCms() ?? false;
    }

    public static function blockLocales(): array
    {
        $primary = app(\App\Modules\Pages\Support\PageBlocks\PageBlockLocaleResolver::class)->primaryLocale();
        $supported = app_supported_locales();

        return array_values(array_unique(array_merge([$primary], $supported)));
    }

    public static function form(Form $form): Form
    {
        $operation = $form->getOperation();
        $titleSchemaByLocale = [];

        foreach (static::supportedLocales() as $locale) {
            $titleField = Forms\Components\TextInput::make("title.$locale")
                ->label(__('admin.shared.title'))
                ->required($locale === app_primary_locale())
                ->maxLength(255);

            $titleSchemaByLocale[$locale] = [$titleField];
        }

        return $form->schema([
            Forms\Components\Grid::make(12)->schema([
                Forms\Components\Group::make([
                    Forms\Components\Section::make(__('admin.pages.page_titles'))
                        ->schema([
                            TranslatableTabs::make($titleSchemaByLocale),
                        ]),
                    Forms\Components\Section::make(__('admin.shared.seo'))
                        ->schema([
                            static::localeTabs('seo_translations', fn (string $locale): array => SeoTranslationFields::make("seo.$locale", $operation)),
                        ])
                        ->collapsible()
                        ->collapsed(),
                    Forms\Components\Section::make(__('admin.pages.page_content'))
                        ->description(__('admin.pages.page_content_desc'))
                        ->schema([
                            static::localeTabs('content_translations', fn (string $locale): array => [
                                Forms\Components\KeyValue::make("content.$locale")
                                    ->label(__('admin.pages.content_fields'))
                                    ->keyLabel(__('admin.shared.key'))
                                    ->valueLabel(__('admin.shared.value'))
                                    ->addButtonLabel(__('admin.pages.add_content_field'))
                                    ->columnSpanFull(),
                            ]),
                        ])
                        ->collapsible()
                        ->collapsed(),
                    Forms\Components\Section::make(__('admin.pages.blocks_title'))
                        ->description(__('admin.pages.blocks_desc'))
                        ->schema([
                            Forms\Components\ViewField::make('blocks_manager')
                                ->label('')
                                ->view('filament.pages.blocks-manager')
                                ->registerActions(static::blockManagerActions())
                                ->hiddenOn('create'),
                        ]),
                ])->columnSpan(['default' => 12, 'lg' => 9]),
                Forms\Components\Group::make([
                    Forms\Components\Section::make(__('admin.shared.publishing'))->schema([
                        Forms\Components\TextInput::make('key')->label(__('admin.shared.key'))->required()->maxLength(120)->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('slug')->label(__('admin.shared.slug'))->required()->maxLength(120)->unique(ignoreRecord: true),
                        Forms\Components\Select::make('render_mode')
                            ->label(__('admin.pages.render_mode'))
                            ->options(PageRenderMode::options())
                            ->helperText(__('admin.pages.render_mode_help'))
                            ->default(PageRenderMode::Template->value)
                            ->required()
                            ->native(false),
                        Forms\Components\Toggle::make('is_active')->label(__('admin.shared.is_active'))->default(true),
                        Forms\Components\Toggle::make('is_deletable')->label(__('admin.shared.is_deletable'))->default(true),
                        Forms\Components\TextInput::make('position')->label(__('admin.shared.position'))->numeric()->default(0),
                    ]),
                ])->columnSpan(['default' => 12, 'lg' => 3]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('position')
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('position')->label(__('admin.shared.position'))->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('admin.shared.title'))
                    ->formatStateUsing(fn (Page $record): string => $record->getTitleForLocale() ?? '-')
                    ->searchable(query: function ($query, string $search): void {
                        $query->where('title', 'like', "%{$search}%");
                    }),
                Tables\Columns\TextColumn::make('key')->label(__('admin.shared.key'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->label(__('admin.shared.slug'))->searchable(),
                Tables\Columns\BadgeColumn::make('render_mode')
                    ->label(__('admin.pages.render_mode'))
                    ->colors([
                        'primary' => PageRenderMode::Builder->value,
                        'success' => PageRenderMode::Template->value,
                        'warning' => PageRenderMode::Hybrid->value,
                    ]),
                Tables\Columns\IconColumn::make('is_active')->label(__('admin.shared.is_active'))->boolean(),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label(__('admin.pages.open_on_site'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->button()
                    ->outlined()
                    ->size('xs')
                    ->url(fn (Page $record): string => url('/' . ($record->slug === 'home' ? '' : $record->slug)) . '?lang=' . app()->getLocale())
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make()->label(__('admin.shared.edit')),
                Tables\Actions\ActionGroup::make([
                    ...((auth()->user()?->canDeleteContentCms() ?? false)
                        ? [
                            Tables\Actions\Action::make('remove')
                                ->label(__('admin.shared.remove'))
                                ->color('danger')
                                ->requiresConfirmation()
                                ->visible(fn (Page $record): bool => $record->is_deletable)
                                ->action(function (Page $record): void {
                                    app(PageRemovalService::class)->remove($record);
                                    Notification::make()->title(__('admin.pages.page_removed'))->success()->send();
                                }),
                        ]
                        : []),
                ])->label(__('admin.shared.actions')),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('publish')
                    ->label(__('admin.pages.quick_publish'))
                    ->action(fn ($records) => $records->each->update(['is_active' => true])),
                Tables\Actions\BulkAction::make('hide')
                    ->label(__('admin.pages.quick_hide'))
                    ->action(fn ($records) => $records->each->update(['is_active' => false])),
                ...((auth()->user()?->canDeleteContentCms() ?? false)
                    ? [Tables\Actions\DeleteBulkAction::make()]
                    : []),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, \Filament\Forms\Components\Actions\Action>
     */
    protected static function blockManagerActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('addBlock')
                ->label(__('admin.pages.add_block'))
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->modalHeading(__('admin.pages.add_block'))
                ->modalWidth('7xl')
                ->closeModalByClickingAway(false)
                ->closeModalByEscaping(false)
                ->modalSubmitActionLabel(__('admin.shared.save'))
                ->form(function (Forms\Form $form, Forms\Components\Actions\Action $action): Forms\Form {
                    $livewire = $action->getLivewire();
                    $isMounted = in_array($action->getName(), $livewire->mountedFormComponentActions ?? [], true);
                    if (! $isMounted) {
                        return $form->schema([]);
                    }

                    return $form->schema(static::blockEditorSchema(false));
                })
                ->mountUsing(function (Forms\Form $form): void {
                    $form->fill(
                        app(\App\Modules\Pages\Support\PageBlocks\PageBlockEditorService::class)->makeEmptyFormData()
                    );
                })
                ->action(function (array $data, \Illuminate\Database\Eloquent\Model $record, object $livewire): void {
                    try {
                        app(\App\Modules\Pages\Support\PageBlocks\PageBlockEditorService::class)->saveBlock(
                            $record,
                            $data
                        );

                        Notification::make()->title(__('admin.saved'))->success()->send();

                        static::refreshBlockSummaries($livewire);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title(__('admin.not_saved'))
                            ->danger()
                            ->body(collect($exception->errors())->flatten()->first() ?: __('admin.error'))
                            ->send();

                        throw $exception;
                    }
                }),
            Forms\Components\Actions\Action::make('editBlock')
                ->label(__('admin.shared.edit'))
                ->icon('heroicon-o-pencil-square')
                ->color('warning')
                ->modalHeading(__('admin.shared.edit'))
                ->modalWidth('7xl')
                ->closeModalByClickingAway(false)
                ->closeModalByEscaping(false)
                ->modalSubmitActionLabel(__('admin.shared.save'))
                ->form(function (Forms\Form $form, Forms\Components\Actions\Action $action, array $arguments): Forms\Form {
                    $livewire = $action->getLivewire();
                    $isMounted = in_array($action->getName(), $livewire->mountedFormComponentActions ?? [], true);
                    if (! $isMounted) {
                        return $form->schema([]);
                    }

                    $blockId = (int) ($arguments['block'] ?? 0);
                    $type = (string) ($arguments['type'] ?? '');

                    if ($type === '' && $blockId > 0) {
                        $type = (string) \App\Modules\Pages\Models\PageBlock::query()->where('id', $blockId)->value('type');
                    }

                    return $form->schema(static::blockEditorSchema(true, $type));
                })
                ->mountUsing(function (Forms\Form $form, array $arguments, \Illuminate\Database\Eloquent\Model $record): void {
                    $blockId = (int) ($arguments['block'] ?? 0);
                    $formData = app(\App\Modules\Pages\Support\PageBlocks\PageBlockEditorService::class)->getBlockFormData($record, $blockId);

                    if (filled($arguments['type'] ?? null)) {
                        $formData['type'] = (string) $arguments['type'];
                    }

                    $form->fill($formData);
                })
                ->action(function (array $data, array $arguments, \Illuminate\Database\Eloquent\Model $record, object $livewire): void {
                    $blockId = (int) ($arguments['block'] ?? 0);

                    try {
                        app(\App\Modules\Pages\Support\PageBlocks\PageBlockEditorService::class)->saveBlock(
                            $record,
                            $data,
                            $blockId
                        );

                        Notification::make()->title(__('admin.saved'))->success()->send();

                        static::refreshBlockSummaries($livewire);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title(__('admin.not_saved'))
                            ->danger()
                            ->body(collect($exception->errors())->flatten()->first() ?: __('admin.error'))
                            ->send();

                        throw $exception;
                    }
                }),
            Forms\Components\Actions\Action::make('deleteBlock')
                ->label(__('admin.shared.remove'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->canDeleteContentCms() ?? false)
                ->action(function (array $arguments, \Illuminate\Database\Eloquent\Model $record, object $livewire): void {
                    $blockId = (int) ($arguments['block'] ?? 0);

                    app(\App\Modules\Pages\Support\PageBlocks\PageBlockEditorService::class)->deleteBlock($record, $blockId);

                    static::refreshBlockSummaries($livewire);
                }),
            Forms\Components\Actions\Action::make('moveBlockUp')
                ->label(__('admin.pages.move_block_up'))
                ->color('gray')
                ->action(function (array $arguments, \Illuminate\Database\Eloquent\Model $record, object $livewire): void {
                    $blockId = (int) ($arguments['block'] ?? 0);

                    app(\App\Modules\Pages\Support\PageBlocks\PageBlockEditorService::class)->moveBlock(
                        $record,
                        $blockId,
                        -1
                    );

                    static::refreshBlockSummaries($livewire);
                }),
            Forms\Components\Actions\Action::make('moveBlockDown')
                ->label(__('admin.pages.move_block_down'))
                ->color('gray')
                ->action(function (array $arguments, \Illuminate\Database\Eloquent\Model $record, object $livewire): void {
                    $blockId = (int) ($arguments['block'] ?? 0);

                    app(\App\Modules\Pages\Support\PageBlocks\PageBlockEditorService::class)->moveBlock(
                        $record,
                        $blockId,
                        1
                    );

                    static::refreshBlockSummaries($livewire);
                }),
        ];
    }

    /**
     * @return array<int, \Filament\Forms\Components\Component>
     */
    protected static function blockEditorSchema(bool $isEditing = false, ?string $blockType = null): array
    {
        return static::blockFormSchema($isEditing, $blockType);
    }

    protected static function refreshBlockSummaries(object $livewire): void
    {
        if (! method_exists($livewire, 'getRecord')) {
            return;
        }

        $livewire->getRecord()->refresh()->load([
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

    protected static function blockFormSchema(bool $isEditing = false, string $blockType = ''): array
    {
        if ($isEditing && $blockType !== '') {
            return [
                Forms\Components\Hidden::make('id'),
                Forms\Components\Hidden::make('type')->default($blockType),
                Forms\Components\Grid::make(3)->schema([
                    Forms\Components\TextInput::make('type_label')
                        ->label(__('admin.pages.block_type'))
                        ->default(PageBlockTypes::options()[$blockType] ?? $blockType)
                        ->disabled(),
                    Forms\Components\TextInput::make('label')
                        ->label(__("admin.pages.block_label"))
                        ->helperText(__("admin.pages.block_label_help"))
                        ->maxLength(120),
                    Forms\Components\TextInput::make('key')
                        ->label(__('admin.pages.block_key'))
                        ->maxLength(120),
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('admin.pages.block_active'))
                        ->default(true),
                ]),
                ...static::blockTypeSchema($blockType),
            ];
        }

        return [
            Forms\Components\Hidden::make('id'),
            Forms\Components\Grid::make(3)->schema([
                Forms\Components\Select::make('type')
                    ->label(__('admin.pages.block_type'))
                    ->options(PageBlockTypes::options())
                    ->required()
                    ->live(! $isEditing)
                    ->disabled($isEditing || fn (Get $get): bool => filled($get('id')))
                    ->native(false),
                Forms\Components\TextInput::make('label')
                    ->label(__("admin.pages.block_label"))
                    ->helperText(__("admin.pages.block_label_help"))
                    ->maxLength(120),
                Forms\Components\TextInput::make('key')
                    ->label(__('admin.pages.block_key'))
                    ->maxLength(120),
                Forms\Components\Toggle::make('is_active')
                    ->label(__('admin.pages.block_active'))
                    ->default(true),
            ]),
            Forms\Components\Group::make()
                ->schema(fn (Get $get): array => static::blockTypeSchema((string) $get('type')))
                ->columnSpanFull(),
        ];
    }

    protected static function blockTypeSchema(string $type): array
    {
        return match ($type) {
            PageBlockTypes::HERO => [
                static::mediaUpload(
                    'translations.' . app_primary_locale() . '.image',
                    'pages/blocks/hero'
                )
                    ->label(__('admin.shared.preview'))
                    ->columnSpanFull(),
                ...static::localeTabsWithSwitcher('hero_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title"),
                    Forms\Components\Textarea::make("translations.$locale.subtitle"),
                    Forms\Components\Repeater::make("translations.$locale.ctas")
                        ->label(__('admin.pages.ctas'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('text'),
                            Forms\Components\TextInput::make('url'),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::HERO_REPEATER => [
                static::mediaUpload(
                    'translations.' . app_primary_locale() . '.image',
                    'pages/blocks/hero-repeater'
                )
                    ->label(__('admin.shared.preview'))
                    ->columnSpanFull(),
                ...static::localeTabsWithSwitcher('hero_repeater_translations', fn (string $locale): array => [
                    Forms\Components\Repeater::make("translations.$locale.slides")
                        ->label(__('admin.pages.block_rows'))
                        ->addActionLabel(__('admin.pages.block_add_row'))
                        ->default([])
                        ->simple(
                            Forms\Components\TextInput::make('text')
                                ->label(__('admin.pages.block_row_text'))
                                ->maxLength(5000)
                                ->helperText(__("admin.pages.block_row_max_help"))
                                    ->validationMessages([
                                        'max' => __("admin.pages.block_row_max_error"),
                                    ]),
                            )
                            ->columnSpanFull(),
                    ]),
                ],
            PageBlockTypes::RICH_TEXT => [
                ...static::localeTabsWithSwitcher('rich_text_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")
                        ->label(__('admin.shared.title')),
                    Forms\Components\RichEditor::make("translations.$locale.content_html")
                        ->label(__('admin.pages.block_content'))
                        ->default('')
                        ->columnSpanFull()
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'underline',
                            'blockquote',
                            'bulletList',
                            'orderedList',
                            'link',
                            'undo',
                            'redo',
                        ]),
                    Forms\Components\Repeater::make("translations.$locale.ctas")
                        ->label(__('admin.pages.ctas'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('text')
                                ->label(__('admin.pages.block_cta_text')),
                            Forms\Components\TextInput::make('url')
                                ->label(__('admin.pages.block_cta_url')),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::ADVANTAGES_CARDS => [
                ...static::localeTabsWithSwitcher('advantages_translations', fn (string $locale): array => [
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label(__('admin.pages.cards'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('title'),
                            Forms\Components\Textarea::make('text'),
                            static::mediaUpload('image_icon', 'pages/blocks/advantages'),
                        ])
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::METRICS_LIST => [
                ...static::localeTabsWithSwitcher('metrics_translations', fn (string $locale): array => [
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label(__('admin.pages.metrics'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('label'),
                            Forms\Components\TextInput::make('value'),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::LOCATION_MAP => [
                ...static::localeTabsWithSwitcher('location_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title"),
                    Forms\Components\Textarea::make("translations.$locale.text"),
                    Forms\Components\Textarea::make("translations.$locale.embed")
                        ->rows(4)
                        ->helperText(__('admin.pages.block_embed_help')),
                    Forms\Components\TextInput::make("translations.$locale.map_link"),
                    Forms\Components\Repeater::make("translations.$locale.ctas")
                        ->label(__('admin.pages.links_ctas'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('text'),
                            Forms\Components\TextInput::make('url'),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::GALLERY => [
                ...static::localeTabsWithSwitcher('gallery_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title"),
                    static::mediaUpload("translations.$locale.images", 'pages/blocks/gallery', true)
                        ->multiple()
                        ->reorderable()
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::DOCUMENTS_LIST => [
                ...static::localeTabsWithSwitcher('documents_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title"),
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('title'),
                            Forms\Components\Textarea::make('description'),
                            Forms\Components\FileUpload::make('file')
                                ->disk('public')
                                ->directory('pages/blocks/documents')
                                ->visibility('public')
                                ->acceptedFileTypes(config('pages.documents.allowed_mime_types', []))
                                ->rules(['mimes:' . implode(',', config('pages.documents.allowed_extensions', []))]),
                        ])
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::DEVELOPER_INFO => [
                ...static::localeTabsWithSwitcher('developer_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title"),
                    Forms\Components\Textarea::make("translations.$locale.text"),
                    static::mediaUpload("translations.$locale.image_logo", 'pages/blocks/developer'),
                    Forms\Components\Repeater::make("translations.$locale.links")
                        ->label(__('admin.pages.links'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('text'),
                            Forms\Components\TextInput::make('url'),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::CONTACT_CTA => [
                ...static::localeTabsWithSwitcher('contact_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title"),
                    Forms\Components\Textarea::make("translations.$locale.text"),
                    Forms\Components\TextInput::make("translations.$locale.phone"),
                    Forms\Components\TextInput::make("translations.$locale.address"),
                    Forms\Components\Repeater::make("translations.$locale.messengers")
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('label'),
                            Forms\Components\TextInput::make('url'),
                        ])
                        ->columns(2),
                    Forms\Components\Repeater::make("translations.$locale.ctas")
                        ->label(__('admin.pages.ctas'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('text'),
                            Forms\Components\TextInput::make('url'),
                    ])
                        ->columns(2)
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make("translations.$locale.form_title"),
                ]),
            ],
            PageBlockTypes::HOUSES_TYPE => [
                ...static::localeTabsWithSwitcher('houses_type_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title_top")
                        ->label(__("admin.pages.block_houses_title_top")),
                    Forms\Components\TextInput::make("translations.$locale.title_bottom")
                        ->label(__("admin.pages.block_houses_title_bottom")),
                    Forms\Components\Textarea::make("translations.$locale.subtitle")
                        ->label(__("admin.pages.block_houses_subtitle"))
                        ->rows(3)
                        ->columnSpanFull(),
                    Forms\Components\Repeater::make("translations.$locale.houses")
                        ->label(__("admin.pages.block_houses"))
                        ->default([])
                        ->addActionLabel(__("admin.pages.block_add_house"))
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                        ->schema([
                            Forms\Components\TextInput::make("title")
                                ->label(__("admin.pages.block_house_title")),
                            Forms\Components\Textarea::make("text")
                                ->label(__("admin.pages.block_house_short_description"))
                                ->rows(4)
                                ->columnSpanFull(),
                            static::mediaUpload('image', 'pages/blocks/houses-type')
                                ->label(__("admin.pages.block_house_main_photo"))
                                ->image()
                                ->columnSpanFull(),
                            Forms\Components\KeyValue::make('specs')
                                ->label(__("admin.pages.block_house_specs"))
                                ->keyLabel(__("admin.pages.block_house_param"))
                                ->valueLabel(__("admin.pages.block_house_value"))
                                ->addButtonLabel(__("admin.pages.block_add_spec"))
                                ->columnSpanFull(),
                            static::mediaUpload('floor_plan_gallery', 'pages/blocks/houses-type/floor-plans', true)
                                ->label(__("admin.pages.block_house_floor_plan_gallery"))
                                ->image()
                                ->columnSpanFull(),
                            static::mediaUpload('interior_gallery', 'pages/blocks/houses-type/interiors', true)
                                ->label(__("admin.pages.block_house_interior_gallery"))
                                ->image()
                                ->columnSpanFull(),
                        ])
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::FAQ => [
                ...static::localeTabsWithSwitcher('faq_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")
                        ->label(__('admin.shared.title')),
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label(__('admin.pages.block_faq_items'))
                        ->addActionLabel(__('admin.pages.block_faq_add_item'))
                        ->default([])
                        ->schema([
                            Forms\Components\TextInput::make('question')
                                ->label(__('admin.pages.block_faq_question')),
                            Forms\Components\Textarea::make('answer')
                                ->label(__('admin.pages.block_faq_answer'))
                                ->rows(4)
                                ->columnSpanFull(),
                        ])
                        ->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::HOME_HERO => [
                static::mediaUpload('translations.' . app_primary_locale() . '.image', 'pages/blocks/home-hero')
                    ->label('Фонове зображення (постер)'),
                static::mediaUpload('translations.' . app_primary_locale() . '.video', 'pages/blocks/home-hero')
                    ->label('Фонове відео (MP4)'),
                ...static::localeTabsWithSwitcher('home_hero_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок'),
                    Forms\Components\Textarea::make("translations.$locale.subtitle")->label('Підзаголовок'),
                    Forms\Components\Repeater::make("translations.$locale.ctas")
                        ->label('Кнопки')
                        ->schema([
                            Forms\Components\TextInput::make('text')->label('Текст'),
                            Forms\Components\TextInput::make('url')->label('Посилання'),
                        ])->columns(2)->columnSpanFull(),
                    Forms\Components\Repeater::make("translations.$locale.stats")
                        ->label('Статистика')
                        ->schema([
                            Forms\Components\TextInput::make('value')->label('Значення (напр. 25+)'),
                            Forms\Components\TextInput::make('unit')->label('Одиниця виміру (т, млн, км)'),
                            Forms\Components\TextInput::make('label')->label('Опис'),
                        ])->columns(3)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::HOME_PROJECTS => [
                ...static::localeTabsWithSwitcher('home_projects_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок'),
                    Forms\Components\Repeater::make("translations.$locale.ctas")
                        ->label('Кнопки')
                        ->schema([
                            Forms\Components\TextInput::make('text')->label('Текст'),
                            Forms\Components\TextInput::make('url')->label('Посилання'),
                        ])->columns(2)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::HOME_ABOUT => [
                static::mediaUpload('translations.' . app_primary_locale() . '.image', 'pages/blocks/home-about')
                    ->label('Водяний знак'),
                ...static::localeTabsWithSwitcher('home_about_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title_top")->label('Заголовок (Верхній)'),
                    Forms\Components\TextInput::make("translations.$locale.title_bottom")->label('Заголовок (Нижній)'),
                    Forms\Components\Textarea::make("translations.$locale.text_1")->label('Вступний текст (абзац 1)'),
                    Forms\Components\Textarea::make("translations.$locale.text_2")->label('Вступний текст (абзац 2)'),
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label('Елементи сітки')
                        ->schema([
                            Forms\Components\Select::make('type')
                                ->label('Тип')
                                ->options([
                                    'card' => 'Об\'єкт (Картка)',
                                    'label' => 'Текстовий Заголовок',
                                    'empty' => 'Пустий простір',
                                ])->live()->required(),
                            Forms\Components\TextInput::make('text')->label('Текст / Назва')
                                ->visible(fn (Forms\Get $get) => $get('type') !== 'empty'),
                            static::mediaUpload('image', 'pages/blocks/home-about')
                                ->label('Зображення')
                                ->visible(fn (Forms\Get $get) => $get('type') === 'card'),
                        ])->columns(2)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::HOME_PARTNERS => [
                ...static::localeTabsWithSwitcher('home_partners_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок'),
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label('Партнери')
                        ->schema([
                            static::mediaUpload('image', 'pages/blocks/home-partners')->label('Логотип (SVG/PNG)'),
                        ])->columns(1)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::HOME_NEWS => [
                ...static::localeTabsWithSwitcher('home_news_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок'),
                    Forms\Components\Repeater::make("translations.$locale.ctas")
                        ->label('Кнопки')
                        ->schema([
                            Forms\Components\TextInput::make('text')->label('Текст'),
                            Forms\Components\TextInput::make('url')->label('Посилання'),
                        ])->columns(2)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::ABOUT_HERO => [
                static::mediaUpload('translations.' . app_primary_locale() . '.poster', 'pages/blocks/about-hero')
                    ->label('Постер відео (Poster)'),
                static::mediaUpload('translations.' . app_primary_locale() . '.video', 'pages/blocks/about-hero')
                    ->label('Фонове відео (MP4)'),
                ...static::localeTabsWithSwitcher('about_hero_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок'),
                    Forms\Components\Textarea::make("translations.$locale.text")->label('Підзаголовок'),
                ]),
            ],
            PageBlockTypes::ABOUT_GRID => [
                ...static::localeTabsWithSwitcher('about_grid_translations', fn (string $locale): array => [
                    Forms\Components\Textarea::make("translations.$locale.intro_text_1")->label('Вступний абзац 1'),
                    Forms\Components\Textarea::make("translations.$locale.intro_text_2")->label('Вступний абзац 2'),
                    Forms\Components\Textarea::make("translations.$locale.intro_text_3")->label('Вступний абзац 3'),
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label('Мозаїка об\'єктів')
                        ->schema([
                            Forms\Components\Select::make('type')
                                ->label('Тип елемента')
                                ->options([
                                    'card' => 'Об\'єкт (Картка)',
                                    'label' => 'Текстовий Заголовок',
                                    'empty' => 'Пустий простір',
                                ])->live()->required(),
                            Forms\Components\TextInput::make('text')->label('Назва / Заголовок')
                                ->visible(fn (Forms\Get $get) => $get('type') !== 'empty'),
                            static::mediaUpload('image', 'pages/blocks/about-grid')
                                ->label('Зображення')
                                ->visible(fn (Forms\Get $get) => $get('type') === 'card'),
                        ])->columns(2)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::ABOUT_PRIORITIES => [
                ...static::localeTabsWithSwitcher('about_priorities_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок секції'),
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label('Пріоритети')
                        ->schema([
                            Forms\Components\TextInput::make('title')->label('Назва пріоритету'),
                            Forms\Components\TextInput::make('text')->label('Опис пріоритету'),
                            static::mediaUpload('image', 'pages/blocks/about-priorities')->label('Зображення (Фон)'),
                        ])->columns(2)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::ABOUT_EVOLUTION => [
                ...static::localeTabsWithSwitcher('about_evolution_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок'),
                    Forms\Components\TextInput::make("translations.$locale.subtitle")->label('Підзаголовок'),
                    Forms\Components\Repeater::make("translations.$locale.items")
                        ->label('Етапи еволюції')
                        ->schema([
                            Forms\Components\TextInput::make('year')->label('Рік / Період (напр. 2001 р.)'),
                            Forms\Components\Textarea::make('desc')->label('Опис етапу'),
                            static::mediaUpload('image', 'pages/blocks/about-evolution')->label('Зображення'),
                        ])->columns(2)->columnSpanFull(),
                ]),
            ],
            PageBlockTypes::ABOUT_TODAY => [
                ...static::localeTabsWithSwitcher('about_today_translations', fn (string $locale): array => [
                    Forms\Components\TextInput::make("translations.$locale.title")->label('Заголовок'),
                    Forms\Components\Textarea::make("translations.$locale.text")->label('Опис / Вступний текст'),
                ]),
            ],
            default => [
                Forms\Components\Placeholder::make('block_type_hint')
                    ->label(__('admin.pages.block_type'))
                    ->content(__("admin.pages.block_choose_type")),
            ],
        };
    }

    /**
     * @param  callable(string): array<int, \Filament\Forms\Components\Component>  $schemaResolver
     */
    protected static function localeTabs(string $name, callable $schemaResolver): Forms\Components\Tabs
    {
        $tabs = [];

        foreach (static::supportedLocales() as $locale) {
            $tabs[] = Tab::make(strtoupper((string) $locale))
                ->schema($schemaResolver((string) $locale));
        }

        return Forms\Components\Tabs::make($name)
            ->tabs($tabs)
            ->columnSpanFull();
    }

    /**
     * @param  callable(string): array<int, \Filament\Forms\Components\Component>  $schemaResolver
     * @return array<int, \Filament\Forms\Components\Component>
     */
    protected static function localeTabsWithSwitcher(string $name, callable $schemaResolver): array
    {
        return [
            static::localeTabs($name, $schemaResolver),
            Forms\Components\ViewField::make($name . '_switcher')
                ->label('')
                ->view('filament.pages.block-locale-switcher')
                ->columnSpanFull(),
        ];
    }

    /**
     * Keep the primary locale first and ignore unsupported locales.
     *
     * @return array<int, string>
     */
    protected static function supportedLocales(): array
    {
        $locales = app_supported_locales();
        $primaryLocale = app_primary_locale();
        $ordered = [];

        if (in_array($primaryLocale, $locales, true)) {
            $ordered[] = $primaryLocale;
        }

        foreach ($locales as $locale) {
            if ($locale === $primaryLocale) {
                continue;
            }

            $ordered[] = $locale;
        }

        return array_values(array_unique(array_filter($ordered)));
    }

    protected static function mediaUpload(string $field, string $directory, bool $multiple = false): Forms\Components\FileUpload
    {
        $acceptedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/svg+xml',
            'video/mp4',
            'video/quicktime',
            'video/webm',
        ];

        $upload = Forms\Components\FileUpload::make($field)
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes($acceptedTypes);

        if ($multiple) {
            $upload->multiple()->default([]);
        }

        return $upload;
    }
}
