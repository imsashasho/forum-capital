<?php

namespace App\Modules\Shared\Support\Media;

class MediaCollectionRules
{
    public static function for(string $collection): array
    {
        return match ($collection) {
            MediaCollections::SETTINGS_LOGO => [
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'],
                'max_size_kb' => 2048,
                'max_files' => 1,
                'single_file' => true,
            ],
            MediaCollections::SETTINGS_FAVICON => [
                'mime_types' => ['image/png', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'],
                'max_size_kb' => 1024,
                'max_files' => 1,
                'single_file' => true,
            ],
            MediaCollections::NEWS_THUMBNAIL => [
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
                'max_size_kb' => 4096,
                'max_files' => 1,
                'single_file' => true,
            ],
            MediaCollections::NEWS_GALLERY => [
                'mime_types' => [
                    'image/jpeg', 'image/png', 'image/webp',
                    'application/pdf',
                    'video/mp4', 'video/quicktime' // Додано відео (.mp4, .mov)
                ],
                'max_size_kb' => 102400, // Збільшено до 100 MB
                'max_files' => 20,
                'single_file' => false,
            ],
            MediaCollections::CONSTRUCTION_MAIN => [
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
                'max_size_kb' => 4096,
                'max_files' => 1,
                'single_file' => true,
            ],
            MediaCollections::CONSTRUCTION_GALLERY => [
                'mime_types' => [
                    'image/jpeg', 'image/png', 'image/webp',
                    'application/pdf',
                    'video/mp4', 'video/quicktime' // Додано відео (.mp4, .mov)
                ],
                'max_size_kb' => 102400, // Збільшено до 100 MB
                'max_files' => 50,
                'single_file' => false,
            ],
            MediaCollections::CONSTRUCTION_LOGO => [
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'],
                'max_size_kb' => 2048,
                'max_files' => 1,
                'single_file' => true,
            ],
            MediaCollections::CONSTRUCTION_PROGRESS_IMAGE => [
                // Один запис "Ходу будівництва" тепер — це місяць, а не день:
                // кілька фото за той самий місяць/рік групуються в один запис
                // (див. RealProjectProgressSeeder), тож колекція вже не single_file.
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
                'max_size_kb' => 4096,
                'max_files' => 12,
                'single_file' => false,
            ],
            MediaCollections::OG_IMAGE => [
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
                'max_size_kb' => 4096,
                'max_files' => 1,
                'single_file' => true,
            ],
            MediaCollections::CONSTRUCTION_SALES_OFFICE_PHOTO => [
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
                'max_size_kb' => 4096,
                'max_files' => 1,
                'single_file' => true,
            ],
            MediaCollections::CONTACT_OFFICE_PHOTO => [
                // Головний офіс на спільній мапі «Проєкти». Офіс продажу
                // окремого ЖК має власне фото — CONSTRUCTION_SALES_OFFICE_PHOTO.
                'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
                'max_size_kb' => 4096,
                'max_files' => 1,
                'single_file' => true,
            ],
            default => [
                'mime_types' => [
                    'image/jpeg', 'image/png', 'image/webp',
                    'application/pdf',
                    'video/mp4', 'video/quicktime' // Додано відео для дефолтних медіа-полів
                ],
                'max_size_kb' => 102400, // Збільшено до 100 MB
                'max_files' => 10,
                'single_file' => false,
            ],
        };
    }
}
