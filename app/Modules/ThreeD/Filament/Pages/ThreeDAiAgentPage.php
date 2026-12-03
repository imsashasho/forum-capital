<?php

namespace App\Modules\ThreeD\Filament\Pages;

use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ThreeDAiAgentPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $navigationGroup = '3D';
    protected static ?int $navigationSort = 4;
    protected static string $view = 'filament.pages.three-d-ai-agent-page';
    protected static ?string $title = '3D AI Agent';

    public ?array $data = [];
    public ?ThreeDAiAgentSetting $setting = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessAdminOnlyCms() ?? false;
    }

    public function boot(): void
    {
        $this->setting ??= ThreeDAiAgentSetting::current();
        $this->form->model($this->setting);
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.three_d.ai.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.three_d.nav.group');
    }

    public function mount(): void
    {
        $this->setting = ThreeDAiAgentSetting::current();
        $this->form->model($this->setting)->fill($this->setting->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->model($this->setting ?? ThreeDAiAgentSetting::class)
            ->schema([
                Forms\Components\Toggle::make('enabled')->label(__('admin.three_d.ai.enabled')),
                Forms\Components\TextInput::make('api_key')->label(__('admin.three_d.ai.api_key'))->password(),
                Forms\Components\Select::make('model')->label(__('admin.three_d.ai.model'))->options($this->modelOptions()),
                Forms\Components\TextInput::make('temperature')->label(__('admin.three_d.ai.temperature'))->numeric(),
                Forms\Components\TextInput::make('timeout_seconds')->label(__('admin.three_d.ai.timeout_seconds'))->numeric(),
                Forms\Components\Textarea::make('system_prompt')->label(__('admin.three_d.ai.system_prompt'))->rows(10),
                Forms\Components\Textarea::make('sitemap_json')->label(__('admin.three_d.ai.sitemap_json'))->rows(10),
                Forms\Components\TextInput::make('accent_color_1')->label(__('admin.three_d.ai.accent_color_1')),
                Forms\Components\TextInput::make('accent_color_2')->label(__('admin.three_d.ai.accent_color_2')),
                Forms\Components\TextInput::make('voice_lang')->label(__('admin.three_d.ai.voice_lang')),
                Forms\Components\TextInput::make('analytics_url')->label(__('admin.three_d.ai.analytics_url'))->url(),
                Forms\Components\TextInput::make('analytics_token')->label(__('admin.three_d.ai.analytics_token'))->password(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $state['enabled'] = (bool) ($state['enabled'] ?? false);
        $state['temperature'] = (float) ($state['temperature'] ?? 0.2);
        $state['timeout_seconds'] = (int) ($state['timeout_seconds'] ?? 20);
        $state['accent_color_1'] = (string) ($state['accent_color_1'] ?: '#4f46e5');
        $state['accent_color_2'] = (string) ($state['accent_color_2'] ?: '#2365f3');
        $state['voice_lang'] = (string) ($state['voice_lang'] ?: 'uk-UA');

        if (! empty($state['sitemap_json'])) {
            json_decode((string) $state['sitemap_json'], true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Notification::make()
                    ->title(__('admin.three_d.ai.invalid_sitemap'))
                    ->danger()
                    ->send();

                return;
            }
        }

        if (! empty($state['api_key'])) {
            $this->setting->api_key = (string) $state['api_key'];
        }

        if (! empty($state['analytics_token'])) {
            $this->setting->analytics_token = (string) $state['analytics_token'];
        }

        $this->setting->fill($state);
        $this->setting->save();

        Notification::make()->title(__('admin.three_d.ai.saved'))->success()->send();
    }

    /**
     * Overwrites the stored prompt with the one in `defaultSystemPrompt()`.
     *
     * Needed because `defaultAttributes()` seeds the prompt text into the row
     * at creation and `ThreeDAiAgentService` only falls back to the code
     * default when the column is empty — so shipping a new capability (a new
     * intent, say) has no effect on an existing project until the stored copy
     * is replaced. Deliberately a manual action rather than a migration: this
     * field is admin-editable and per-project tuning must not be overwritten
     * behind the operator's back.
     */
    public function resetSystemPrompt(): void
    {
        $this->setting->system_prompt = ThreeDAiAgentSetting::defaultSystemPrompt();
        $this->setting->save();

        $this->form->fill($this->setting->toArray());

        Notification::make()->title(__('admin.three_d.ai.reset_prompt_done'))->success()->send();
    }

    protected function modelOptions(): array
    {
        return [
            'claude-opus-4-6' => 'Claude Opus 4.6 ($5 / $25 per MTok)',
            'claude-sonnet-4-6' => 'Claude Sonnet 4.6 ($3 / $15 per MTok)',
            'claude-opus-4-5-20251101' => 'Claude Opus 4.5 ($5 / $25 per MTok)',
            'claude-sonnet-4-20250514' => 'Claude Sonnet 4 ($3 / $15 per MTok)',
            'claude-opus-4-20250514' => 'Claude Opus 4 ($15 / $75 per MTok)',
            'claude-sonnet-4-5-20250929' => 'Claude Sonnet 4.5 ($3 / $15 per MTok)',
            'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5 ($1 / $5 per MTok)',
            'claude-opus-4-1-20250805' => 'Claude Opus 4.1 ($15 / $75 per MTok)',
        ];
    }
}
