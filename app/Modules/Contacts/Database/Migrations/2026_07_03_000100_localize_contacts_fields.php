<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        $contact = DB::table('contacts')->orderBy('id')->first();

        if (! $contact) {
            return;
        }

        $locales = app_supported_locales() ?: [app_primary_locale()];
        $primaryLocale = app_primary_locale();

        $localizedText = function (mixed $value) use ($locales, $primaryLocale): string {
            $text = $this->normalizeText($value);

            return json_encode(array_reduce($locales, function (array $carry, string $locale) use ($text, $primaryLocale): array {
                $carry[$locale] = $text !== null && ($locale === $primaryLocale || $text !== '')
                    ? $text
                    : null;

                return $carry;
            }, []), JSON_UNESCAPED_UNICODE) ?: '{}';
        };

        $localizedRows = function (mixed $value) use ($locales): string {
            $rows = $this->normalizeArray($value);

            return json_encode(array_reduce($locales, function (array $carry, string $locale) use ($rows): array {
                $carry[$locale] = $rows;

                return $carry;
            }, []), JSON_UNESCAPED_UNICODE) ?: '{}';
        };

        Schema::table('contacts', function (Blueprint $table): void {
            $table->json('sales_address')->nullable()->change();
            $table->json('sales_map_url')->nullable()->change();
            $table->json('complex_address')->nullable()->change();
            $table->json('complex_map_url')->nullable()->change();
            $table->json('work_schedule')->nullable()->change();
        });

        DB::table('contacts')->where('id', $contact->id)->update([
            'sales_address' => $localizedText($contact->sales_address ?? null),
            'sales_map_url' => $localizedText($contact->sales_map_url ?? null),
            'complex_address' => $localizedText($contact->complex_address ?? null),
            'complex_map_url' => $localizedText($contact->complex_map_url ?? null),
            'work_schedule' => $localizedRows($contact->work_schedule ?? []),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        $contact = DB::table('contacts')->orderBy('id')->first();

        if (! $contact) {
            return;
        }

        $primaryLocale = app_primary_locale();

        Schema::table('contacts', function (Blueprint $table): void {
            $table->string('sales_address')->nullable()->change();
            $table->string('sales_map_url')->nullable()->change();
            $table->string('complex_address')->nullable()->change();
            $table->string('complex_map_url')->nullable()->change();
            $table->json('work_schedule')->nullable()->change();
        });

        DB::table('contacts')->where('id', $contact->id)->update([
            'sales_address' => $this->normalizeText(data_get(json_decode((string) $contact->sales_address, true), $primaryLocale)),
            'sales_map_url' => $this->normalizeText(data_get(json_decode((string) $contact->sales_map_url, true), $primaryLocale)),
            'complex_address' => $this->normalizeText(data_get(json_decode((string) $contact->complex_address, true), $primaryLocale)),
            'complex_map_url' => $this->normalizeText(data_get(json_decode((string) $contact->complex_map_url, true), $primaryLocale)),
            'work_schedule' => json_encode((array) data_get(json_decode((string) $contact->work_schedule, true), $primaryLocale, []), JSON_UNESCAPED_UNICODE) ?: '[]',
            'updated_at' => now(),
        ]);
    }

    private function normalizeArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function normalizeText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
};
