<?php

namespace App\Modules\Shared\Support\Translations;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

class LangFileManager
{
    public function groups(): array
    {
        $groups = [];

        foreach ($this->supportedLocales() as $locale) {
            $path = lang_path($locale);

            if (! File::isDirectory($path)) {
                continue;
            }

            foreach (File::files($path) as $file) {
                $groups[] = str_replace('.php', '', $file->getFilename());
            }
        }

        $groups = array_unique($groups);
        sort($groups);

        return $groups;
    }

    public function groupExists(string $group): bool
    {
        $group = $this->normalizeGroup($group);

        foreach ($this->supportedLocales() as $locale) {
            if (File::exists($this->localeFilePath($locale, $group))) {
                return true;
            }
        }

        return false;
    }

    public function loadGroup(string $group): array
    {
        $group = $this->normalizeGroup($group);

        $result = [];
        $allKeys = [];
        $groupData = [];

        foreach ($this->supportedLocales() as $locale) {
            $filePath = $this->localeFilePath($locale, $group);
            $data = File::exists($filePath) ? include $filePath : [];

            $groupData[$locale] = is_array($data) ? Arr::dot($data) : [];
            $allKeys = array_merge($allKeys, array_keys($groupData[$locale]));
        }

        $allKeys = array_values(array_unique($allKeys));
        sort($allKeys);

        foreach ($allKeys as $key) {
            $row = ['key' => $key];

            foreach ($this->supportedLocales() as $locale) {
                $row[$locale] = $groupData[$locale][$key] ?? null;
            }

            $result[] = $row;
        }

        return $result;
    }

    public function saveGroup(string $group, array $rows): void
    {
        $group = $this->normalizeGroup($group);
        $rows = $this->normalizeRows($rows);

        foreach ($this->supportedLocales() as $locale) {
            $map = [];

            foreach ($rows as $row) {
                Arr::set($map, $row['key'], (string) ($row[$locale] ?? ''));
            }

            $this->writeLocaleFile($locale, $group, $map);
        }
    }

    public function createGroup(string $group, array $defaults = []): void
    {
        $group = $this->normalizeGroup($group);

        if ($this->groupExists($group)) {
            throw new RuntimeException("Translation group [{$group}] already exists.");
        }

        $this->ensureGroup($group, $defaults);
    }

    public function ensureGroup(string $group, array $defaults = []): void
    {
        $group = $this->normalizeGroup($group);

        foreach ($this->supportedLocales() as $locale) {
            $path = lang_path($locale);

            if (! File::isDirectory($path)) {
                File::makeDirectory($path, 0755, true);
            }

            $filePath = $this->localeFilePath($locale, $group);

            if (! File::exists($filePath)) {
                $this->writeLocaleFile($locale, $group, $defaults);
            }
        }
    }

    public function renameGroup(string $oldGroup, string $newGroup): void
    {
        $oldGroup = $this->normalizeGroup($oldGroup);
        $newGroup = $this->normalizeGroup($newGroup);

        if ($oldGroup === $newGroup) {
            return;
        }

        if (! $this->groupExists($oldGroup)) {
            throw new RuntimeException("Translation group [{$oldGroup}] does not exist.");
        }

        if ($this->groupExists($newGroup)) {
            throw new RuntimeException("Translation group [{$newGroup}] already exists.");
        }

        foreach ($this->supportedLocales() as $locale) {
            $oldPath = $this->localeFilePath($locale, $oldGroup);
            $newPath = $this->localeFilePath($locale, $newGroup);

            if (File::exists($oldPath)) {
                File::move($oldPath, $newPath);
                continue;
            }

            $this->writeLocaleFile($locale, $newGroup, []);
        }
    }

    public function deleteGroup(string $group): void
    {
        $group = $this->normalizeGroup($group);

        foreach ($this->supportedLocales() as $locale) {
            $filePath = $this->localeFilePath($locale, $group);

            if (File::exists($filePath)) {
                File::delete($filePath);
            }
        }
    }

    protected function writeLocaleFile(string $locale, string $group, array $data): void
    {
        $path = lang_path($locale);

        if (! File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }

        ksort($data);

        $content = "<?php\n\nreturn " . var_export($data, true) . ";\n";
        File::put($this->localeFilePath($locale, $group), $content);
    }

    protected function supportedLocales(): array
    {
        return app_supported_locales();
    }

    protected function localeFilePath(string $locale, string $group): string
    {
        return lang_path("{$locale}/{$group}.php");
    }

    protected function normalizeGroup(string $group): string
    {
        $group = trim(mb_strtolower($group, 'UTF-8'));

        if ($group === '' || ! preg_match('/^[\pL\pN_-]+$/u', $group)) {
            throw new InvalidArgumentException('Group name must contain only letters, numbers, underscores, and hyphens.');
        }

        return $group;
    }

    protected function normalizeRows(array $rows): array
    {
        $result = [];

        foreach ($rows as $row) {
            $key = trim((string) ($row['key'] ?? ''));

            if ($key === '') {
                continue;
            }

            $result[$key] = array_merge(['key' => $key], $row);
        }

        ksort($result);

        return array_values($result);
    }
}
