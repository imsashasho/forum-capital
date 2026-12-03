<?php

namespace App\Modules\Shared\Support\Media;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

class MediaUploadFactory
{
    public static function make(string $field, string $collection, ?string $label = null, bool $multiple = false): SpatieMediaLibraryFileUpload
    {
        $rules = MediaCollectionRules::for($collection);
        $isSmallSingleAsset = ! $multiple && in_array($collection, [
                MediaCollections::SETTINGS_LOGO,
                MediaCollections::SETTINGS_FAVICON,
            ], true);
        $smallPanelAspectRatio = $collection === MediaCollections::SETTINGS_FAVICON ? '1:1' : '3:1';

        // Перевіряємо, чи поточні правила для колекції дозволяють завантаження відео
        $hasVideo = collect($rules['mime_types'])->contains(fn ($type) => str_starts_with($type, 'video/'));

        $upload = SpatieMediaLibraryFileUpload::make($field)
            ->collection($collection)
            ->acceptedFileTypes($rules['mime_types'])
            ->maxSize((int) $rules['max_size_kb'])
            ->maxFiles((int) $rules['max_files'])
            ->openable()
            ->downloadable()
            ->imagePreviewHeight($isSmallSingleAsset ? '56' : ($multiple ? '140' : '180'))
            ->panelLayout($multiple ? 'grid' : 'integrated')
            ->panelAspectRatio($isSmallSingleAsset ? $smallPanelAspectRatio : null)
            ->itemPanelAspectRatio($multiple ? (16 / 9) : null); // Передаємо як float, щоб не було TypeError

        if ($label) {
            $upload->label($label);
        }

        if ($multiple) {
            $upload
                ->multiple()
                ->reorderable()
                ->appendFiles();
        }

        // Застосовуємо ресайз та image-валідацію тільки якщо в колекції немає PDF та ВІДЕО
        $hasPdf = in_array('application/pdf', $rules['mime_types'], true);

        if (! $hasPdf && ! $hasVideo) {
            $upload
                ->image()
                ->imageResizeMode('contain')
                ->imageResizeTargetWidth('1600')
                ->imageResizeTargetHeight('1200')
                ->imageResizeUpscale(false);
        }

        return $upload;
    }
}
