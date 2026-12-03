<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class ImageController extends Controller
{
    public function show(Request $request, string $path)
    {
        $path = ltrim($path, '/');
        $sourcePath = $this->resolveSourcePath($path);

        if ($sourcePath === null) {
            abort(404);
        }

        $width = $request->integer('w');
        $height = $request->integer('h');
        $format = $request->input('format', 'webp');

        if (! in_array($format, ['webp', 'jpg', 'jpeg', 'png'], true)) {
            $format = 'webp';
        }

        $cacheFilename = md5($path . '_' . $width . '_' . $height . '_' . $format) . '.' . $format;
        $cachePath = 'cache/img/' . $cacheFilename;

        if ($disk->exists($cachePath)) {
            return response()->file($disk->path($cachePath), [
                'Content-Type' => 'image/' . $format,
                'Cache-Control' => 'max-age=31536000, public',
            ]);
        }

        try {
            $image = Image::make($sourcePath);

            if ($width && ! $height) {
                $image->resize($width, null, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            } elseif (! $width && $height) {
                $image->resize(null, $height, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            } elseif ($width && $height) {
                $image->fit($width, $height);
            }

            $encoded = $image->encode($format, 80);

            $disk->put($cachePath, (string) $encoded);

            return response()->file($disk->path($cachePath), [
                'Content-Type' => 'image/' . $format,
                'Cache-Control' => 'max-age=31536000, public',
            ]);
        } catch (\Throwable $e) {
            return response()->file($sourcePath);
        }
    }

    protected function resolveSourcePath(string $path): ?string
    {
        $disk = Storage::disk('public');
        $publicRoot = $disk->path('');
        $allowedRoots = array_values(array_filter([
            $this->normalizePath(realpath($publicRoot) ?: $publicRoot),
            $this->normalizePath(realpath(public_path()) ?: public_path()),
        ]));

        foreach ([
            rtrim($publicRoot, '\\/') . DIRECTORY_SEPARATOR . ltrim($path, '\\/'),
            public_path($path),
        ] as $candidatePath) {
            if (! is_string($candidatePath)) {
                continue;
            }

            $resolvedPath = realpath($candidatePath);

            if (! is_string($resolvedPath) || ! is_file($resolvedPath)) {
                continue;
            }

            if ($this->isAllowedPath($resolvedPath, $allowedRoots)) {
                return $resolvedPath;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $allowedRoots
     */
    protected function isAllowedPath(string $path, array $allowedRoots): bool
    {
        $normalizedPath = $this->normalizePath($path);

        foreach ($allowedRoots as $allowedRoot) {
            $normalizedRoot = $this->normalizePath($allowedRoot);

            if ($normalizedPath === $normalizedRoot || str_starts_with($normalizedPath, $normalizedRoot . '/')) {
                return true;
            }
        }

        return false;
    }

    protected function normalizePath(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}
