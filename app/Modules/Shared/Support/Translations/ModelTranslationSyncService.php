<?php

namespace App\Modules\Shared\Support\Translations;

use Illuminate\Database\Eloquent\Model;

class ModelTranslationSyncService
{
    public function sync(Model $model, string $relation, array $translations): void
    {
        $normalized = [];

        foreach ($translations as $locale => $payload) {
            if (! is_array($payload)) {
                continue;
            }

            $payload = $this->normalizePayload($payload);
            $payload['locale'] = $locale;
            $normalized[$locale] = $payload;
        }

        $existing = $model->{$relation}()->get()->keyBy('locale');

        foreach ($normalized as $locale => $payload) {
            $record = $existing->get($locale);
            if ($record) {
                $record->fill($payload)->save();
                continue;
            }

            $model->{$relation}()->create($payload);
        }

        $model->{$relation}()
            ->whereNotIn('locale', array_keys($normalized))
            ->delete();
    }

    protected function normalizePayload(array $payload): array
    {
        return $payload;
    }
}
