<?php

namespace App\Modules\Shared\Support\Translations;

class TranslationSyncService
{
    public function __construct(
        private readonly LangFileManager $manager,
        private readonly MissingTranslationScanner $scanner,
    ) {
    }

    public function sync(): array
    {
        $groups = [];

        foreach ($this->scanner->scanUsedKeys() as $fullKey) {
            if (! str_contains($fullKey, '.')) {
                continue;
            }

            [$group, $key] = explode('.', $fullKey, 2);

            if (! preg_match('/^[\pL\pN_-]+$/u', $group)) {
                continue;
            }

            $groups[$group][] = $key;
        }

        $addedGroups = 0;
        $addedKeys = 0;
        $locales = app_supported_locales();

        foreach ($groups as $group => $keys) {
            $keys = array_values(array_unique($keys));
            sort($keys);

            if (! $this->manager->groupExists($group)) {
                $this->manager->createGroup($group, []);
                $addedGroups++;
            }

            $rows = $this->manager->loadGroup($group);
            $existing = collect($rows)->pluck('key')->all();

            foreach ($keys as $key) {
                if (in_array($key, $existing, true)) {
                    continue;
                }

                $row = ['key' => $key];

                foreach ($locales as $locale) {
                    $row[$locale] = '';
                }

                $rows[] = $row;
                $addedKeys++;
            }

            $this->manager->saveGroup($group, $rows);
        }

        return [
            'groups' => $addedGroups,
            'keys' => $addedKeys,
        ];
    }
}
