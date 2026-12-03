<?php

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Storage;

if (! function_exists('getResizedImage')) {
    /**
     * Build an image URL for either the optimizer route or a direct asset path.
     */
    function getResizedImage(?string $path, ?int $width = null, ?int $height = null, string $format = 'webp'): string
    {
        if (! $path) {
            return asset('images/no-image.png');
        }

        $cleanPath = str_replace([url('storage/'), '/storage/', 'storage/'], '', $path);
        $cleanPath = ltrim($cleanPath, '/');

        if (filter_var($cleanPath, FILTER_VALIDATE_URL)) {
            return $cleanPath;
        }

        $useImageResizer = ! app()->environment('local');

        try {
            $storedFlag = Setting::query()->value('use_image_resizer');

            if ($storedFlag !== null) {
                $useImageResizer = (bool) $storedFlag;
            }
        } catch (\Throwable $e) {
            //
        }

        $publicFilePath = public_path($cleanPath);
        $publicFileExists = is_file($publicFilePath);

        if (! $useImageResizer) {
            if ($publicFileExists) {
                return asset($cleanPath);
            }

            return Storage::disk('public')->url($cleanPath);
        }

        if ($publicFileExists) {
            return asset($cleanPath);
        }

        $params = ['format' => $format];

        if ($width) {
            $params['w'] = $width;
        }

        if ($height) {
            $params['h'] = $height;
        }

        return route('image.resize', ['path' => $cleanPath] + $params);
    }
}
