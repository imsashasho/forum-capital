<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDGalleryImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GalleryLibraryService
{
    public function all(): array
    {
        return ThreeDGalleryImage::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ThreeDGalleryImage $image): array => [
                'path' => $image->path,
                'file_name' => $image->file_name,
                'url' => Storage::disk('public')->url($image->path),
                'size' => $image->size,
                'mime_type' => $image->mime_type,
                'is_active' => $image->is_active,
            ])
            ->all();
    }

    public function store(UploadedFile $file): array
    {
        $baseDir = 'devbase/gallery';
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $fileName = now()->format('YmdHis') . '-' . Str::random(8) . '.' . $extension;
        $path = $baseDir . '/' . $fileName;

        Storage::disk('public')->putFileAs($baseDir, $file, $fileName);

        $record = ThreeDGalleryImage::query()->create([
            'path' => $path,
            'file_name' => $fileName,
            'mime_type' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'sort_order' => (int) ThreeDGalleryImage::query()->max('sort_order') + 1,
            'is_active' => true,
        ]);

        return [
            'path' => $record->path,
            'file_name' => $record->file_name,
            'url' => Storage::disk('public')->url($record->path),
            'size' => $record->size,
            'mime_type' => $record->mime_type,
            'is_active' => $record->is_active,
        ];
    }

    public function delete(string $path): bool
    {
        $record = ThreeDGalleryImage::query()->where('path', $path)->first();

        if (! $record) {
            return false;
        }

        Storage::disk('public')->delete($record->path);
        $record->delete();

        return true;
    }

    public function reorder(array $paths): void
    {
        foreach (array_values($paths) as $index => $path) {
            ThreeDGalleryImage::query()
                ->where('path', $path)
                ->update(['sort_order' => $index + 1]);
        }
    }
}
