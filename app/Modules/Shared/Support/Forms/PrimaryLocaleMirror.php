<?php

namespace App\Modules\Shared\Support\Forms;

use Closure;

class PrimaryLocaleMirror
{
    /**
     * Mirror the primary locale value into other locales when the source field changes.
     *
     * @param  callable(string): string  $targetPathResolver
     */
    public static function sync(
        ?string $state,
        ?string $old,
        string $sourceLocale,
        ?string $primaryLocale,
        array $locales,
        callable $get,
        callable $set,
        Closure $targetPathResolver,
    ): void {
        if ($primaryLocale === null || $sourceLocale !== $primaryLocale) {
            return;
        }

        $state = self::normalize($state);
        $old = self::normalize($old);

        foreach ($locales as $locale) {
            if ($locale === $sourceLocale) {
                continue;
            }

            $targetPath = $targetPathResolver($locale);
            $currentTarget = self::normalize($get($targetPath));
            $previousMirror = self::decorate($old, $locale);

            if ($state === null) {
                if ($currentTarget === null || $currentTarget === $previousMirror) {
                    $set($targetPath, null);
                }

                continue;
            }

            if ($currentTarget === null || $currentTarget === $previousMirror) {
                $set($targetPath, self::decorate($state, $locale));
            }
        }
    }

    public static function decorate(?string $value, string $locale): ?string
    {
        $value = self::normalize($value);

        if ($value === null) {
            return null;
        }

        return $value . ' (' . strtoupper($locale) . ')';
    }

    /**
     * Mirror a primary locale payload into other locales only when those locales are empty.
     *
     * Useful for save-time mirroring of locale arrays and nested translation payloads.
     *
     * @param  array<string, mixed>  $payloadByLocale
     * @param  array<int, string>  $locales
     * @return array<string, mixed>
     */
    public static function mirrorMissingLocales(array $payloadByLocale, array $locales, string $primaryLocale): array
    {
        $primaryPayload = $payloadByLocale[$primaryLocale] ?? null;

        if (self::isMissing($primaryPayload)) {
            return $payloadByLocale;
        }

        foreach ($locales as $locale) {
            if ($locale === $primaryLocale) {
                continue;
            }

            $currentPayload = $payloadByLocale[$locale] ?? null;
            $payloadByLocale[$locale] = self::mergeMissingValues($currentPayload, $primaryPayload);
        }

        return $payloadByLocale;
    }

    protected static function mergeMissingValues(mixed $current, mixed $primary): mixed
    {
        if (self::isMissing($current)) {
            return $primary;
        }

        if (! is_array($current) || ! is_array($primary)) {
            return $current;
        }

        foreach ($primary as $key => $value) {
            if (! array_key_exists($key, $current) || self::isMissing($current[$key])) {
                $current[$key] = $value;
                continue;
            }

            if (is_array($current[$key]) && is_array($value)) {
                $current[$key] = self::mergeMissingValues($current[$key], $value);
            }
        }

        return $current;
    }

    protected static function isMissing(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        if (! is_array($value)) {
            return false;
        }

        if ($value === []) {
            return true;
        }

        foreach ($value as $item) {
            if (! self::isMissing($item)) {
                return false;
            }
        }

        return true;
    }

    protected static function normalize(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
