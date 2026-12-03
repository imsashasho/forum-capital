<?php

namespace App\Modules\Settings\Filament\Pages;

use App\Modules\Settings\Models\Setting;
use App\Modules\Shared\Support\Filament\TranslatableTabs;
use App\Modules\Shared\Support\Media\MediaCollections;
use App\Modules\Shared\Support\Media\MediaUploadFactory;
use App\Modules\Shared\Support\Sitemap\SitemapGenerationService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Get;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.settings-page';

    protected static ?string $title = 'Settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessAdminOnlyCms() ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.settings');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.system');
    }

    public function getTitle(): string
    {
        return __('admin.settings.title');
    }

    public ?array $data = [];

    public ?Setting $setting = null;

    public function boot(): void
    {
        $this->setting ??= Setting::current();
        $this->form->model($this->setting);
    }

    public function mount(): void
    {
        $this->setting = Setting::current();

        $state = $this->setting->toArray();

        foreach (['lead_emails'] as $arrayField) {
            if (! is_array($state[$arrayField] ?? null)) {
                $state[$arrayField] = [];
            }
        }

        $state['global_meta_robots'] = trim((string) ($state['global_meta_robots'] ?? 'index,follow')) ?: 'index,follow';

        $this->form->model($this->setting)->fill($state);
    }

    public function form(Form $form): Form
    {
        $schemaByLocale = [];
        $supportedLocales = app_supported_locales();

        foreach ($supportedLocales as $locale) {
            $schemaByLocale[$locale] = [
                Forms\Components\TextInput::make("site_name.{$locale}")
                    ->label((__('admin.settings.fields.site_name') ?: 'Назва сайту') . ' (' . strtoupper($locale) . ')'),
                Forms\Components\Textarea::make("site_description.{$locale}")
                    ->label((__('admin.settings.fields.site_description') ?: 'Опис сайту') . ' (' . strtoupper($locale) . ')')
                    ->rows(3),
                Forms\Components\TextInput::make("footer_rights_text.{$locale}")
                    ->label(__('admin.settings.fields.footer_rights_text') . ' (' . strtoupper($locale) . ')'),
            ];
        }

        return $form
            ->model($this->setting ?? Setting::class)
            ->schema([
                Forms\Components\Tabs::make('settings-tabs')->tabs([
                    Forms\Components\Tabs\Tab::make(__('admin.settings.tabs.general'))->schema([
                        TranslatableTabs::make($schemaByLocale),
                        Forms\Components\Select::make('content_primary_locale')
                            ->label(__('admin.settings.fields.primary_locale'))
                            ->helperText(__('admin.settings.fields.primary_locale_help'))
                            ->options(collect($supportedLocales)
                                ->mapWithKeys(fn (string $locale): array => [$locale => strtoupper($locale)])
                                ->all())
                            ->default(app_primary_locale())
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('public_locale_in_url')
                            ->label('Показувати мову в URL на публічному сайті')
                            ->helperText('Увімкнено: додає локаль у URL, canonical + hreflang + sitemap по мовах. Вимкнено: мова через сесію, URL без параметра lang.')
                            ->default(true)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('use_image_resizer')
                            ->label('Локальний режим зображень')
                            ->helperText('Увімкнено: зображення повертаються напряму зі storage / public assets, без /img. Вимкнено: на /img працює ImageController з оптимізацією.')
                            ->default(! app()->environment('local'))
                            ->columnSpanFull(),
                        Forms\Components\Section::make(__('admin.settings.sections.media'))
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        MediaUploadFactory::make('logo', MediaCollections::SETTINGS_LOGO, __('admin.settings.fields.logo')),
                                        MediaUploadFactory::make('favicon', MediaCollections::SETTINGS_FAVICON, __('admin.settings.fields.favicon')),
                                    ]),
                            ])
                            ->collapsible()
                            ->columnSpanFull(),
                    ])->columns(2),

                    Forms\Components\Tabs\Tab::make(__('admin.settings.tabs.seo'))->schema([
                        Forms\Components\Select::make('global_meta_robots')
                            ->label(__('admin.settings.fields.global_meta_robots'))
                            ->options([
                                'index,follow' => 'index,follow',
                                'noindex,follow' => 'noindex,follow',
                                'noindex,nofollow' => 'noindex,nofollow',
                            ])
                            ->default('index,follow')
                            ->helperText(__('admin.settings.fields.global_meta_robots_help'))
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('seo_title_separator')
                            ->label(__('admin.settings.fields.title_separator'))
                            ->maxLength(20)
                            ->helperText(__('admin.settings.fields.title_separator_help'))
                            ->default('-'),
                        Forms\Components\TextInput::make('google_site_verification')
                            ->label(__('admin.settings.fields.google_verification'))
                            ->helperText(__('admin.settings.fields.google_verification_help')),
                        Forms\Components\TextInput::make('google_maps_api_key')
                            ->label(__('admin.settings.fields.google_maps_api_key'))
                            ->helperText(__('admin.settings.fields.google_maps_api_key_help')),
                        Forms\Components\Textarea::make('robots_content')
                            ->label(__('admin.settings.fields.robots'))
                            ->rows(8)
                            ->helperText(__('admin.settings.fields.robots_help')),
                    ]),

                    Forms\Components\Tabs\Tab::make(__('admin.settings.tabs.scripts'))->schema([
                        Forms\Components\Textarea::make('script_head_end')
                            ->label(__('admin.settings.fields.script_head_end'))
                            ->rows(7),
                        Forms\Components\Textarea::make('script_body_start')
                            ->label(__('admin.settings.fields.script_body_start'))
                            ->rows(7),
                        Forms\Components\Textarea::make('script_body_end')
                            ->label(__('admin.settings.fields.script_body_end'))
                            ->rows(7),
                    ]),

                    Forms\Components\Tabs\Tab::make(__('admin.settings.tabs.integrations'))->schema([
                        Forms\Components\Select::make('lead_channel')
                            ->label(__('admin.settings.fields.lead_channel'))
                            ->live()
                            ->options([
                                'email' => 'Email',
                                'devbase_crm' => __('admin.settings.fields.lead_channel_devbase_crm'),
                                'custom_crm' => __('admin.settings.fields.lead_channel_custom_crm'),
                                'g_plus' => __('admin.settings.fields.lead_channel_g_plus'),
                                'leadconnectorhq' => __('admin.settings.fields.lead_channel_leadconnectorhq'),
                            ])
                            ->default('email')
                            ->helperText(__('admin.settings.fields.lead_channel_help'))
                            ->required(),
                        Forms\Components\TagsInput::make('lead_emails')
                            ->label(__('admin.settings.fields.lead_emails'))
                            ->placeholder(__('admin.settings.fields.lead_emails_placeholder'))
                            ->helperText(__('admin.settings.fields.lead_emails_help'))
                            ->nestedRecursiveRules(['email'])
                            ->visible(fn (Get $get): bool => $get('lead_channel') === 'email'),
                        Forms\Components\Section::make(__('admin.settings.sections.custom_crm'))
                            ->schema([
                                Forms\Components\TextInput::make('custom_crm_subdomain')
                                    ->label(__('admin.settings.fields.custom_crm_subdomain'))
                                    ->placeholder(__('admin.settings.fields.custom_crm_subdomain_placeholder'))
                                    ->helperText(__('admin.settings.fields.custom_crm_subdomain_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'custom_crm'),
                                Forms\Components\TextInput::make('custom_crm_token')
                                    ->label(__('admin.settings.fields.custom_crm_token'))
                                    ->password()
                                    ->revealable()
                                    ->autocomplete('off')
                                    ->helperText(__('admin.settings.fields.custom_crm_token_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'custom_crm'),
                                Forms\Components\TextInput::make('custom_crm_pipeline_id')
                                    ->label(__('admin.settings.fields.custom_crm_pipeline_id'))
                                    ->numeric()
                                    ->helperText(__('admin.settings.fields.custom_crm_pipeline_id_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'custom_crm'),
                            ])
                            ->columns(2)
                            ->columnSpanFull()
                            ->visible(fn (Get $get): bool => $get('lead_channel') === 'custom_crm' && static::hasCustomCrmColumns()),
                        Forms\Components\Section::make(__('admin.settings.sections.g_plus_crm'))
                            ->schema([
                                Forms\Components\TextInput::make('g_plus_partner_id')
                                    ->label(__('admin.settings.fields.g_plus_partner_id'))
                                    ->numeric()
                                    ->helperText(__('admin.settings.fields.g_plus_partner_id_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'g_plus'),
                                Forms\Components\TextInput::make('g_plus_token')
                                    ->label(__('admin.settings.fields.g_plus_token'))
                                    ->password()
                                    ->revealable()
                                    ->autocomplete('off')
                                    ->helperText(__('admin.settings.fields.g_plus_token_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'g_plus'),
                                Forms\Components\TextInput::make('g_plus_building_id')
                                    ->label(__('admin.settings.fields.g_plus_building_id'))
                                    ->numeric()
                                    ->helperText(__('admin.settings.fields.g_plus_building_id_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'g_plus'),
                                Forms\Components\TextInput::make('g_plus_adv_id')
                                    ->label(__('admin.settings.fields.g_plus_adv_id'))
                                    ->helperText(__('admin.settings.fields.g_plus_adv_id_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'g_plus'),
                            ])
                            ->columns(2)
                            ->columnSpanFull()
                            ->visible(fn (Get $get): bool => $get('lead_channel') === 'g_plus' && static::hasGPlusColumns()),
                        Forms\Components\Section::make(__('admin.settings.sections.leadconnectorhq_crm'))
                            ->schema([
                                Forms\Components\TextInput::make('leadconnectorhq_source')
                                    ->label(__('admin.settings.fields.leadconnectorhq_source'))
                                    ->helperText(__('admin.settings.fields.leadconnectorhq_source_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'leadconnectorhq'),
                                Forms\Components\TextInput::make('leadconnectorhq_location_id')
                                    ->label(__('admin.settings.fields.leadconnectorhq_location_id'))
                                    ->helperText(__('admin.settings.fields.leadconnectorhq_location_id_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'leadconnectorhq'),
                                Forms\Components\TextInput::make('leadconnectorhq_token')
                                    ->label(__('admin.settings.fields.leadconnectorhq_token'))
                                    ->password()
                                    ->revealable()
                                    ->autocomplete('off')
                                    ->helperText(__('admin.settings.fields.leadconnectorhq_token_help'))
                                    ->visible(fn (Get $get): bool => $get('lead_channel') === 'leadconnectorhq'),
                            ])
                            ->columns(2)
                            ->columnSpanFull()
                            ->visible(fn (Get $get): bool => $get('lead_channel') === 'leadconnectorhq' && static::hasLeadConnectorHqColumns()),
                    ]),
                ])->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $this->form->model($this->setting);

        $state = $this->form->getState();
        $state['lead_channel'] = in_array($state['lead_channel'] ?? null, ['email', 'devbase_crm', 'custom_crm', 'g_plus', 'leadconnectorhq'], true)
            ? (string) $state['lead_channel']
            : 'email';

        $state['lead_emails'] = $state['lead_channel'] === 'email'
            ? collect((array) ($state['lead_emails'] ?? []))
                ->map(fn ($email) => strtolower(trim((string) $email)))
                ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL))
                ->unique()
                ->values()
                ->all()
            : [];

        if (static::hasCustomCrmColumns()) {
            $state['custom_crm_subdomain'] = $state['lead_channel'] === 'custom_crm'
                ? trim((string) ($state['custom_crm_subdomain'] ?? '')) ?: null
                : null;
            $state['custom_crm_token'] = $state['lead_channel'] === 'custom_crm'
                ? trim((string) ($state['custom_crm_token'] ?? '')) ?: null
                : null;
            $state['custom_crm_pipeline_id'] = $state['lead_channel'] === 'custom_crm' && is_numeric($state['custom_crm_pipeline_id'] ?? null)
                ? (int) $state['custom_crm_pipeline_id']
                : null;
        } else {
            unset($state['custom_crm_subdomain'], $state['custom_crm_token'], $state['custom_crm_pipeline_id']);
        }

        if (static::hasGPlusColumns()) {
            $state['g_plus_partner_id'] = $state['lead_channel'] === 'g_plus' && is_numeric($state['g_plus_partner_id'] ?? null)
                ? (int) $state['g_plus_partner_id']
                : null;
            $state['g_plus_token'] = $state['lead_channel'] === 'g_plus'
                ? trim((string) ($state['g_plus_token'] ?? '')) ?: null
                : null;
            $state['g_plus_building_id'] = $state['lead_channel'] === 'g_plus' && is_numeric($state['g_plus_building_id'] ?? null)
                ? (int) $state['g_plus_building_id']
                : null;
            $state['g_plus_adv_id'] = $state['lead_channel'] === 'g_plus'
                ? trim((string) ($state['g_plus_adv_id'] ?? '')) ?: null
                : null;
        } else {
            unset($state['g_plus_partner_id'], $state['g_plus_token'], $state['g_plus_building_id'], $state['g_plus_adv_id']);
        }

        if (static::hasLeadConnectorHqColumns()) {
            $state['leadconnectorhq_source'] = $state['lead_channel'] === 'leadconnectorhq'
                ? trim((string) ($state['leadconnectorhq_source'] ?? '')) ?: null
                : null;
            $state['leadconnectorhq_location_id'] = $state['lead_channel'] === 'leadconnectorhq'
                ? trim((string) ($state['leadconnectorhq_location_id'] ?? '')) ?: null
                : null;
            $state['leadconnectorhq_token'] = $state['lead_channel'] === 'leadconnectorhq'
                ? trim((string) ($state['leadconnectorhq_token'] ?? '')) ?: null
                : null;
        } else {
            unset($state['leadconnectorhq_source'], $state['leadconnectorhq_location_id'], $state['leadconnectorhq_token']);
        }

        $state['seo_title_separator'] = trim((string) ($state['seo_title_separator'] ?? '-')) ?: '-';
        $supportedLocales = app_supported_locales();
        $state['content_primary_locale'] = in_array($state['content_primary_locale'] ?? null, $supportedLocales, true)
            ? (string) $state['content_primary_locale']
            : app_primary_locale();
        $state['public_locale_in_url'] = (bool) ($state['public_locale_in_url'] ?? true);
        $state['global_meta_robots'] = in_array(trim((string) ($state['global_meta_robots'] ?? 'index,follow')), ['index,follow', 'noindex,follow', 'noindex,nofollow'], true)
            ? trim((string) $state['global_meta_robots'])
            : 'index,follow';

        $this->setting->update($state);
        $this->setting->refresh();
        $this->form->model($this->setting)->fill($this->setting->toArray());
        $this->form->model($this->setting)->loadStateFromRelationships(andHydrate: true);

        $this->syncRobotsFile((string) ($state['robots_content'] ?? ''));

        Notification::make()
            ->title(__('admin.settings.labels.saved'))
            ->body(__('admin.shared.saved_body'))
            ->success()
            ->duration(6000)
            ->send();
    }

    public function generateSitemap(): void
    {
        $result = app(SitemapGenerationService::class)->generate();

        $this->setting->refresh();
        $this->form->model($this->setting)->fill($this->setting->toArray());
        $this->form->model($this->setting)->loadStateFromRelationships(andHydrate: true);

        Notification::make()
            ->title(__('admin.settings.labels.sitemap_generated', ['count' => $result['count']]))
            ->success()
            ->send();
    }

    public function fixImagePaths(): void
    {
        try {
            $storagePath = public_path('storage');

            if (is_link($storagePath)) {
                File::delete($storagePath);
            } elseif (File::exists($storagePath)) {
                File::deleteDirectory($storagePath);
            }

            Artisan::call('config:clear');
            Artisan::call('storage:link');

            Notification::make()
                ->title(__('admin.settings.labels.image_paths_fixed'))
                ->body(__('admin.settings.labels.image_paths_fixed_body'))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title(__('admin.settings.labels.image_paths_failed'))
                ->body(__('admin.settings.labels.image_paths_failed_body', ['message' => $e->getMessage()]))
                ->danger()
                ->send();
        }

        if (method_exists($this, 'skipRender')) {
            $this->skipRender();
        }
    }

    public function getSitemapGeneratedAtLabelProperty(): string
    {
        $value = $this->setting->sitemap_generated_at;

        return $value ? $value->format('d.m.Y H:i:s') : __('admin.settings.labels.not_generated');
    }

    protected function syncRobotsFile(string $content): void
    {
        $content = trim($content);

        // Без жодного «User-agent:» robots.txt невалідний — так на проді
        // опинилось «index,follow» (значення meta robots, а не robots.txt).
        // Тоді пишемо стандартний файл замість сміття.
        if ($content === '' || ! preg_match('/^\s*user-agent\s*:/im', $content)) {
            $defaultPath = public_path('robots-default.txt');
            $content = File::exists($defaultPath)
                ? trim((string) File::get($defaultPath))
                : "User-agent: *\nDisallow:";
        }

        // Адреса sitemap з поточного домену запиту, щоб Google знайшов карту.
        if (! preg_match('/^\s*sitemap\s*:/im', $content)) {
            $content .= "\n\nSitemap: " . url('/sitemap.xml');
        }

        File::put(public_path('robots.txt'), $content . "\n");
    }

    protected static function hasCustomCrmColumns(): bool
    {
        return Schema::hasColumn('settings', 'custom_crm_subdomain')
            && Schema::hasColumn('settings', 'custom_crm_token')
            && Schema::hasColumn('settings', 'custom_crm_pipeline_id');
    }

    protected static function hasGPlusColumns(): bool
    {
        return Schema::hasColumn('settings', 'g_plus_partner_id')
            && Schema::hasColumn('settings', 'g_plus_token')
            && Schema::hasColumn('settings', 'g_plus_building_id')
            && Schema::hasColumn('settings', 'g_plus_adv_id');
    }

    protected static function hasLeadConnectorHqColumns(): bool
    {
        return Schema::hasColumn('settings', 'leadconnectorhq_source')
            && Schema::hasColumn('settings', 'leadconnectorhq_location_id')
            && Schema::hasColumn('settings', 'leadconnectorhq_token');
    }
}
