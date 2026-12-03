<?php

namespace App\Modules\ThreeD\Filament\Pages;

use App\Modules\ThreeD\Support\GalleryLibraryService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\WithFileUploads;

class ThreeDGalleryPage extends Page
{
    use WithFileUploads;

    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationGroup = '3D';
    protected static ?int $navigationSort = 3;
    protected static string $view = 'filament.pages.three-d-gallery-page';
    protected static ?string $title = '3D Gallery';

    public ?array $items = [];

    /** @var array<int, mixed> */
    public array $uploads = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessAdminOnlyCms() ?? false;
    }

    public function mount(GalleryLibraryService $gallery): void
    {
        $this->reloadGallery($gallery);
    }

    public function updatedUploads(): void
    {
        if (empty($this->uploads)) {
            return;
        }

        $this->uploadImages(app(GalleryLibraryService::class));
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.three_d.gallery.nav');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.three_d.nav.group');
    }

    public function reloadGallery(GalleryLibraryService $gallery): void
    {
        $this->items = $gallery->all();
    }

    public function uploadImages(GalleryLibraryService $gallery): void
    {
        if (empty($this->uploads)) {
            return;
        }

        $this->validate([
            'uploads' => ['required', 'array', 'min:1'],
            'uploads.*' => ['required', 'image', 'max:10240'],
        ]);

        foreach ($this->uploads as $file) {
            $gallery->store($file);
        }

        $this->uploads = [];
        $this->reloadGallery($gallery);

        Notification::make()
            ->title(__('admin.three_d.gallery.saved'))
            ->success()
            ->send();
    }

    public function deleteImage(string $path, GalleryLibraryService $gallery): void
    {
        if (! $gallery->delete($path)) {
            Notification::make()
                ->title(__('admin.three_d.gallery.empty'))
                ->warning()
                ->send();

            return;
        }

        $this->reloadGallery($gallery);

        Notification::make()
            ->title(__('admin.three_d.gallery.saved'))
            ->success()
            ->send();
    }

    public function moveImage(string $path, string $direction, GalleryLibraryService $gallery): void
    {
        $paths = collect($this->items)->pluck('path')->values()->all();
        $index = array_search($path, $paths, true);

        if ($index === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if ($swapIndex < 0 || $swapIndex >= count($paths)) {
            return;
        }

        [$paths[$index], $paths[$swapIndex]] = [$paths[$swapIndex], $paths[$index]];
        $gallery->reorder($paths);
        $this->reloadGallery($gallery);
    }

    public function reorderGallery(array $paths, GalleryLibraryService $gallery): void
    {
        $normalized = collect($paths)
            ->filter(fn ($path): bool => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        if ($normalized === []) {
            return;
        }

        $gallery->reorder($normalized);
        $this->reloadGallery($gallery);
    }
}
