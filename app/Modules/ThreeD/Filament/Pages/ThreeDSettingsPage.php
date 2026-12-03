<?php

namespace App\Modules\ThreeD\Filament\Pages;

use App\Modules\ThreeD\Models\ThreeDSetting;
use App\Modules\ThreeD\Support\DevbaseCrmService;
use App\Modules\ThreeD\Support\ThreeDImageImportService;
use App\Modules\ThreeD\Support\ThreeDService;
use App\Modules\ThreeD\Support\ThreeDTokenService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ThreeDSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cube-transparent';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.three-d-settings-page';
    protected static ?string $title = '3D';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.three_d.nav.group');
    }

    public ?array $data = [];
    public ?array $tokenStatus = null;
    public ?array $lastActionResult = null;
    public ?ThreeDSetting $setting = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessAdminOnlyCms() ?? false;
    }

    public function boot(): void
    {
        $this->setting ??= ThreeDSetting::current();
        $this->form->model($this->setting);
    }

    public function mount(): void
    {
        $this->setting = ThreeDSetting::current();
        $this->form->model($this->setting)->fill($this->setting->toArray());
        $this->syncTokenStatus();
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.three_d.title');
    }

    public function form(Form $form): Form
    {
        return $form
            ->model($this->setting ?? ThreeDSetting::class)
            ->schema([
                Forms\Components\Toggle::make('enabled')
                    ->label(__('admin.three_d.fields.enabled'))
                    ->helperText(__('admin.three_d.fields.enabled_help'))
                    ->default(true),
                Forms\Components\TextInput::make('api_url')
                    ->label(__('admin.three_d.fields.api_url'))
                    ->required()
                    ->url()
                    ->maxLength(255),
                Forms\Components\TextInput::make('img_url')
                    ->label(__('admin.three_d.fields.img_url'))
                    ->required()
                    ->url()
                    ->maxLength(255),
                Forms\Components\TextInput::make('api_key')
                    ->label(__('admin.three_d.fields.api_key'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('project_id')
                    ->label(__('admin.three_d.fields.project_id'))
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('manager_id')
                    ->label(__('admin.three_d.fields.manager_id'))
                    ->numeric(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $this->form->model($this->setting);

        $state = $this->form->getState();
        $state['enabled'] = (bool) ($state['enabled'] ?? false);
        $state['project_id'] = (int) ($state['project_id'] ?? 0);
        $state['manager_id'] = $state['manager_id'] !== '' && $state['manager_id'] !== null ? (int) $state['manager_id'] : null;

        $this->setting->update($state);
        $this->setting->refresh();
        $this->syncTokenStatus();
        $this->setActionResult('save', 'Налаштування збережено', [
            'API URL: ' . (string) ($this->setting->api_url ?? ''),
            'Project ID: ' . (string) ($this->setting->project_id ?? ''),
            'Manager ID: ' . (string) ($this->setting->manager_id ?? 'null'),
        ]);

        Notification::make()
            ->title(__('admin.three_d.labels.saved'))
            ->success()
            ->send();
    }

    public function testConnection(): void
    {
        $service = app(ThreeDService::class);

        try {
            $service->getStructure(true);
            $this->syncTokenStatus();
            $this->setActionResult('connection', 'Підключення до DevBase успішне', [
                'Endpoint: markup3d',
                'Project ID: ' . (string) ($this->setting?->project_id ?? ''),
                'Token active: ' . (($this->tokenStatus['is_expired'] ?? false) ? 'no' : 'yes'),
            ]);

            Notification::make()
                ->title(__('admin.three_d.labels.connection_ok'))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->setActionResult('connection', 'Помилка перевірки підключення', [
                $e->getMessage(),
            ]);

            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function testCrmForm(): void
    {
        try {
            $response = app(DevbaseCrmService::class)->sendLead([
                'form' => 'three-d-settings-test',
                'source' => '3d-admin',
                'name' => '3D Test Lead',
                'phone' => '+380000000000',
                'email' => 'test@example.com',
                'message' => 'Test lead generated from 3D settings page.',
                'tracking' => [],
            ], [
                'source' => '3d-admin',
                'title' => '3D settings test lead',
            ]);

            $this->syncTokenStatus();
            $this->setActionResult('crm', 'Тестовий лід у CRM відправлено', $this->readableResponseLines($response, [
                'status',
                'error',
                'code_error',
            ]));

            Notification::make()
                ->title(__('admin.three_d.labels.crm_test_ok'))
                ->body((string) data_get($response, 'status', 'OK'))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->setActionResult('crm', 'Помилка відправки тестового ліда', [
                $e->getMessage(),
            ]);

            Notification::make()
                ->title(__('admin.three_d.labels.crm_test_fail'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function import3D(): void
    {
        try {
            $stats = app(ThreeDImageImportService::class)->run();
            $this->setActionResult('import', 'Імпорт 3D завершено', $this->readableResponseLines($stats));

            Notification::make()
                ->title(__('admin.three_d.labels.import_finished'))
                ->body(implode(', ', array_map(
                    static fn (string $key, mixed $value): string => $key . ': ' . (string) $value,
                    array_keys($stats),
                    $stats
                )))
                ->success()
                ->send();
            $this->syncTokenStatus();
        } catch (\Throwable $e) {
            $this->setActionResult('import', 'Помилка імпорту 3D', [
                $e->getMessage(),
            ]);

            Notification::make()
                ->title(__('admin.three_d.labels.import_failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function refreshCache(): void
    {
        $service = app(ThreeDService::class);

        try {
            $result = $service->refreshAll();
            $this->syncTokenStatus();
            $this->setActionResult('refresh_cache', 'Кеш оновлено', $this->readableResponseLines($result));

            Notification::make()
                ->title(__('admin.three_d.labels.cache_cleared'))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->setActionResult('refresh_cache', 'Помилка оновлення кешу', [
                $e->getMessage(),
            ]);

            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function refreshKeys(): void
    {
        $service = app(ThreeDService::class);

        try {
            $result = $service->refreshKeys();
            $this->syncTokenStatus();
            $this->setActionResult('refresh_keys', 'Ключі оновлено', $this->readableResponseLines($result));

            Notification::make()
                ->title('Ключі оновлено')
                ->body(
                    'Token оновлено. ' .
                    'Кеш версія: ' . (string) data_get($result, 'service_cache_version') . '. ' .
                    'HTTP кеш: ' . (string) data_get($result, 'http_cache_version') . '.'
                )
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->setActionResult('refresh_keys', 'Помилка оновлення ключів', [
                $e->getMessage(),
            ]);

            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }

    protected function syncTokenStatus(): void
    {
        $this->tokenStatus = app(ThreeDTokenService::class)->getTokenStatus();
    }

    protected function setActionResult(string $action, string $title, array $lines = []): void
    {
        $this->lastActionResult = [
            'action' => $action,
            'title' => $title,
            'lines' => $lines,
            'timestamp' => now()->format('d.m.Y H:i:s'),
        ];
    }

    /**
     * @param  array<int, string>  $preferredKeys
     * @return array<int, string>
     */
    protected function readableResponseLines(mixed $payload, array $preferredKeys = []): array
    {
        if (! is_array($payload)) {
            if (is_bool($payload)) {
                return [$payload ? 'true' : 'false'];
            }

            if ($payload === null) {
                return ['null'];
            }

            if (is_scalar($payload)) {
                return [(string) $payload];
            }

            return [json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''];
        }

        $lines = [];

        foreach ($preferredKeys as $key) {
            if (array_key_exists($key, $payload)) {
                $lines[] = $this->formatLabelValue($key, $payload[$key]);
            }
        }

        foreach ($payload as $key => $value) {
            if (in_array($key, $preferredKeys, true)) {
                continue;
            }

            $lines[] = $this->formatLabelValue((string) $key, $value);
        }

        return $lines;
    }

    protected function formatLabelValue(string $label, mixed $value): string
    {
        if (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        } elseif (is_array($value)) {
            $value = implode(', ', array_map(
                static fn (mixed $item): string => is_scalar($item) || $item === null
                    ? (string) $item
                    : (json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''),
                $value
            ));
        } elseif ($value === null) {
            $value = 'null';
        } elseif (! is_scalar($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        return ucfirst(str_replace(['_', '-'], ' ', $label)) . ': ' . (string) $value;
    }
}
