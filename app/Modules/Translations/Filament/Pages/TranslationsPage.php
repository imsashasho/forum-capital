<?php

namespace App\Modules\Translations\Filament\Pages;

use App\Modules\Shared\Support\Translations\LangFileManager;
use App\Modules\Shared\Support\Translations\MissingTranslationScanner;
use App\Modules\Shared\Support\Translations\TranslationGroupService;
use App\Modules\Shared\Support\Translations\TranslationSyncService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\WithPagination;
use Throwable;

class TranslationsPage extends Page
{
    use WithPagination;

    protected static ?string $navigationIcon = 'heroicon-o-language';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.translations-page';

    protected static ?string $title = 'Static translations';

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.static_translations');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.system');
    }

    public function getTitle(): string
    {
        return __('admin.translations.title');
    }

    public string $group = 'common';

    public string $search = '';

    public int $perPage = 15;

    public bool $isEditorOpen = false;

    public bool $isCreating = true;

    public array $editor = [];

    public ?string $originalGroup = null;

    public ?string $originalKey = null;

    public string $newGroup = '';

    public string $renameTo = '';

    public array $missingKeys = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessContentCms() ?? false;
    }

    public function mount(LangFileManager $langFileManager): void
    {
        if ($langFileManager->groups() === []) {
            $langFileManager->ensureGroup('common');
        }

        $this->group = $langFileManager->groups()[0] ?? 'common';
        $this->resetEditor();
    }

    public function getGroupsProperty(): array
    {
        return app(LangFileManager::class)->groups();
    }

    public function getLocalesProperty(): array
    {
        return app_supported_locales();
    }

    public function getRowsProperty(): LengthAwarePaginator
    {
        $rows = collect(app(LangFileManager::class)->loadGroup($this->group))
            ->map(function (array $row): array {
                $payload = [
                    'group' => $this->group,
                    'key' => (string) ($row['key'] ?? ''),
                ];

                foreach ($this->locales as $locale) {
                    $payload[$locale] = (string) ($row[$locale] ?? '');
                }

                return $payload;
            });

        if ($this->search !== '') {
            $needle = mb_strtolower($this->search);

            $rows = $rows->filter(function (array $row) use ($needle): bool {
                foreach ($row as $value) {
                    if (mb_stripos((string) $value, $needle) !== false) {
                        return true;
                    }
                }

                return false;
            });
        }

        $rows = $rows->sortBy('key', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $page = $this->getPage();
        $items = $rows->forPage($page, $this->perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $rows->count(),
            $this->perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );
    }

    public function updatedGroup(): void
    {
        $this->resetPage();
        $this->search = '';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function openCreateEditor(): void
    {
        $this->isCreating = true;
        $this->originalGroup = null;
        $this->originalKey = null;

        $this->resetEditor();
        $this->isEditorOpen = true;
    }

    public function openEditEditor(string $key): void
    {
        $row = collect(app(LangFileManager::class)->loadGroup($this->group))
            ->firstWhere('key', $key);

        if (! is_array($row)) {
            Notification::make()->title(__('admin.translations.not_found'))->danger()->send();
            return;
        }

        $this->isCreating = false;
        $this->originalGroup = $this->group;
        $this->originalKey = $key;
        $this->editor = [
            'group' => $this->group,
            'key' => $key,
        ];

        foreach ($this->locales as $locale) {
            $this->editor[$locale] = (string) ($row[$locale] ?? '');
        }

        $this->isEditorOpen = true;
    }

    public function closeEditor(): void
    {
        $this->isEditorOpen = false;
        $this->resetValidation();
    }

    public function saveEditor(): void
    {
        $rules = [
            'editor.group' => ['required', 'regex:/^[\pL\pN_-]+$/u'],
            'editor.key' => ['required', 'regex:/^[\pL\pN_.-]+$/u'],
        ];

        foreach ($this->locales as $locale) {
            $rules["editor.{$locale}"] = ['nullable', 'string'];
        }

        $this->validate($rules, [
            'editor.group.regex' => __('admin.translations.validation_group'),
            'editor.key.regex' => __('admin.translations.validation_key'),
        ]);

        $manager = app(LangFileManager::class);
        $targetGroup = trim((string) ($this->editor['group'] ?? ''));
        $targetKey = trim((string) ($this->editor['key'] ?? ''));

        if (! $manager->groupExists($targetGroup)) {
            app(TranslationGroupService::class)->create($targetGroup);
        }

        $targetRows = collect($manager->loadGroup($targetGroup))
            ->reject(fn (array $row): bool => ($row['key'] ?? null) === $targetKey)
            ->values();

        $newRow = ['key' => $targetKey];

        foreach ($this->locales as $locale) {
            $newRow[$locale] = (string) ($this->editor[$locale] ?? '');
        }

        $targetRows->push($newRow);

        $manager->saveGroup($targetGroup, $targetRows->all());

        if (! $this->isCreating && $this->originalGroup !== null && $this->originalKey !== null) {
            if ($this->originalGroup !== $targetGroup || $this->originalKey !== $targetKey) {
                $sourceRows = collect($manager->loadGroup($this->originalGroup))
                    ->reject(fn (array $row): bool => ($row['key'] ?? null) === $this->originalKey)
                    ->values();

                $manager->saveGroup($this->originalGroup, $sourceRows->all());
            }
        }

        $this->group = $targetGroup;
        $this->closeEditor();
        $this->resetPage();

        Notification::make()->title(__('admin.translations.saved'))->success()->send();
    }

    public function deleteKey(string $key): void
    {
        $manager = app(LangFileManager::class);

        $rows = collect($manager->loadGroup($this->group))
            ->reject(fn (array $row): bool => ($row['key'] ?? null) === $key)
            ->values();

        $manager->saveGroup($this->group, $rows->all());

        Notification::make()->title(__('admin.translations.deleted'))->success()->send();
    }

    public function createGroup(): void
    {
        $this->guardedAction(function (): void {
            $name = trim($this->newGroup);
            app(TranslationGroupService::class)->create($name);

            $this->group = $name;
            $this->newGroup = '';
            $this->resetPage();

            Notification::make()->title(__('admin.translations.group_created'))->success()->send();
        });
    }

    public function renameGroup(): void
    {
        $this->guardedAction(function (): void {
            $newName = trim($this->renameTo);
            app(TranslationGroupService::class)->renameSafely($this->group, $newName);

            $this->group = $newName;
            $this->renameTo = '';
            $this->resetPage();

            Notification::make()->title(__('admin.translations.group_renamed'))->success()->send();
        });
    }

    public function deleteGroup(): void
    {
        $this->guardedAction(function (): void {
            $manager = app(LangFileManager::class);
            app(TranslationGroupService::class)->deleteSafely($this->group);

            $groups = $manager->groups();

            if ($groups === []) {
                $manager->ensureGroup('common');
                $groups = $manager->groups();
            }

            $this->group = $groups[0] ?? 'common';
            $this->resetPage();

            Notification::make()->title(__('admin.translations.group_deleted'))->success()->send();
        });
    }

    public function scanMissingKeys(): void
    {
        $this->missingKeys = app(MissingTranslationScanner::class)->scan();
    }

    public function syncTranslations(): void
    {
        $this->guardedAction(function (): void {
            $result = app(TranslationSyncService::class)->sync();
            $this->scanMissingKeys();

            Notification::make()
                ->title(__('admin.translations.sync_done', ['groups' => $result['groups'], 'keys' => $result['keys']]))
                ->success()
                ->send();
        });
    }

    protected function resetEditor(): void
    {
        $this->editor = [
            'group' => $this->group,
            'key' => '',
        ];

        foreach ($this->locales as $locale) {
            $this->editor[$locale] = '';
        }
    }

    protected function guardedAction(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
