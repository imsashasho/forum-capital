<?php

namespace App\Modules\Shared\Support\Translations;

use Illuminate\Support\Facades\File;

class MissingTranslationScanner
{
    public function scan(): array
    {
        $missing = [];

        foreach ($this->scanUsedKeys() as $fullKey) {
            if (! str_contains($fullKey, '.')) {
                continue;
            }

            foreach (app_supported_locales() as $locale) {
                $value = __($fullKey, [], $locale);

                if ($value === $fullKey || $value === '') {
                    $missing[] = $fullKey;
                    break;
                }
            }
        }

        $missing = array_values(array_unique($missing));
        sort($missing);

        return $missing;
    }

    public function scanUsedKeys(): array
    {
        $keys = [];

        foreach ($this->pathsToScan() as $path) {
            if (! File::isDirectory($path)) {
                continue;
            }

            foreach (File::allFiles($path) as $file) {
                if (! in_array($file->getExtension(), ['php', 'blade.php'], true)) {
                    $name = $file->getFilename();
                    if (! str_ends_with($name, '.blade.php')) {
                        continue;
                    }
                }

                $content = File::get($file->getPathname());
                $keys = array_merge($keys, $this->extractKeys($content));
            }
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    protected function extractKeys(string $content): array
    {
        $patterns = [
            '/(?:__|_t|trans)\(\s*[\'\"]([^\'\"]+)[\'\"]/',
            '/@lang\(\s*[\'\"]([^\'\"]+)[\'\"]/',
        ];

        $keys = [];

        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $content, $matches);
            $keys = array_merge($keys, $matches[1] ?? []);
        }

        return array_values(array_filter($keys, fn (string $key): bool => $this->isStaticTranslationKey($key)));
    }

    protected function isStaticTranslationKey(string $key): bool
    {
        if (str_contains($key, '::') || str_contains($key, '$') || str_contains($key, '{') || str_contains($key, '}')) {
            return false;
        }

        if (! str_contains($key, '.')) {
            return false;
        }

        [$group] = explode('.', $key, 2);

        return (bool) preg_match('/^[\pL\pN_-]+$/u', $group);
    }

    protected function pathsToScan(): array
    {
        return [
            app_path(),
            resource_path('views'),
        ];
    }
}
