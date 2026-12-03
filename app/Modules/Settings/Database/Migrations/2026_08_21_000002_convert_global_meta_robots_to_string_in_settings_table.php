<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'global_meta_robots')) {
            return;
        }

        DB::table('settings')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('settings')
                        ->where('id', $row->id)
                        ->update([
                            'global_meta_robots' => $this->normalizeMetaRobotsValue($row->global_meta_robots ?? null),
                        ]);
                }
            });

        Schema::table('settings', function (Blueprint $table): void {
            $table->string('global_meta_robots', 20)->default('index,follow')->change();
        });

    }

    public function down(): void
    {
        if (! Schema::hasColumn('settings', 'global_meta_robots')) {
            return;
        }

        DB::table('settings')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $value = trim((string) ($row->global_meta_robots ?? 'index,follow')) ?: 'index,follow';

                    DB::table('settings')
                        ->where('id', $row->id)
                        ->update([
                            'global_meta_robots' => json_encode([
                                'uk' => $value,
                                'en' => $value,
                            ], JSON_UNESCAPED_UNICODE),
                        ]);
                }
            });

        Schema::table('settings', function (Blueprint $table): void {
            $table->json('global_meta_robots')->nullable()->default(null)->change();
        });
    }

    protected function normalizeMetaRobotsValue(mixed $value): string
    {
        $allowed = ['index,follow', 'noindex,follow', 'noindex,nofollow'];

        if (is_string($value) || is_numeric($value)) {
            $candidate = trim((string) $value);

            return in_array($candidate, $allowed, true) ? $candidate : 'index,follow';
        }

        if (is_array($value)) {
            $supportedLocales = app_supported_locales();
            $primaryLocale = app_primary_locale();

            $candidates = [
                $value[$primaryLocale] ?? null,
            ];

            foreach ($supportedLocales as $locale) {
                $candidates[] = $value[$locale] ?? null;
            }

            foreach ($value as $candidate) {
                $candidates[] = $candidate;
            }

            foreach ($candidates as $candidate) {
                if (! is_scalar($candidate)) {
                    continue;
                }

                $candidate = trim((string) $candidate);

                if (in_array($candidate, $allowed, true)) {
                    return $candidate;
                }
            }
        }

        if (is_object($value)) {
            $value = (array) $value;

            return $this->normalizeMetaRobotsValue($value);
        }

        if (is_string($value) && str_starts_with($value, '{')) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $this->normalizeMetaRobotsValue($decoded);
            }
        }

        return 'index,follow';
    }
};
