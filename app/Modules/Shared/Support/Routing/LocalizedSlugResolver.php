<?php

namespace App\Modules\Shared\Support\Routing;

use Illuminate\Database\Eloquent\Model;

class LocalizedSlugResolver
{
    public function resolveTranslation(string $translationModelClass, string $slug, string $relationName, ?string $locale = null): ?Model
    {
        $locale ??= app()->getLocale();
        $priority = $this->localePriority($locale);

        $query = $translationModelClass::query()
            ->where('slug', $slug)
            ->with($relationName);

        if ($priority !== []) {
            $placeholders = implode(',', array_fill(0, count($priority), '?'));
            $caseParts = [];

            foreach (array_values($priority) as $index => $item) {
                $caseParts[] = "WHEN locale = ? THEN {$index}";
            }

            $query->orderByRaw(
                'CASE ' . implode(' ', $caseParts) . " ELSE " . count($priority) . ' END',
                $priority
            );
        }

        return $query->first();
    }

    protected function localePriority(string $locale): array
    {
        return array_values(array_unique(array_filter([
            $locale,
            config('app.fallback_locale'),
            config('app.locale'),
        ])));
    }
}
