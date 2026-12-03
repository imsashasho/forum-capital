<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->json('phones')->nullable();
            $table->json('emails')->nullable();
            $table->json('social_links')->nullable();
            $table->string('sales_address')->nullable();
            $table->text('sales_map_url')->nullable();
            $table->string('complex_address')->nullable();
            $table->text('complex_map_url')->nullable();
            $table->json('work_schedule')->nullable();
            $table->timestamps();
        });

        $this->seedContactsFromSettings();
    }

    public function down(): void
    {
        $this->restoreSettingsFromContacts();

        Schema::dropIfExists('contacts');
    }

    private function seedContactsFromSettings(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        if (DB::table('contacts')->exists()) {
            return;
        }

        $source = DB::table('settings')->orderBy('id')->first();
        $now = now();

        DB::table('contacts')->insert([
            'phones' => $this->encodeJson($this->extractArray($source?->phones ?? [])),
            'emails' => $this->encodeJson($this->extractArray($source?->emails ?? [])),
            'social_links' => $this->encodeJson($this->extractArray($source?->social_links ?? [])),
            'sales_address' => $this->extractText($source?->sales_address ?? null),
            'sales_map_url' => $this->extractText($source?->sales_map_url ?? null),
            'complex_address' => $this->extractText($source?->complex_address ?? null),
            'complex_map_url' => $this->extractText($source?->complex_map_url ?? null),
            'work_schedule' => $this->encodeJson($this->extractArray($source?->work_schedule ?? [])),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function restoreSettingsFromContacts(): void
    {
        if (! Schema::hasTable('settings') || ! Schema::hasTable('contacts')) {
            return;
        }

        $contact = DB::table('contacts')->orderBy('id')->first();
        $settings = DB::table('settings')->orderBy('id')->first();

        if (! $contact || ! $settings) {
            return;
        }

        DB::table('settings')->where('id', $settings->id)->update([
            'phones' => $this->encodeJson($this->extractArray($contact->phones ?? [])),
            'emails' => $this->encodeJson($this->extractArray($contact->emails ?? [])),
            'social_links' => $this->encodeJson($this->extractArray($contact->social_links ?? [])),
            'sales_address' => $this->extractText($contact->sales_address ?? null),
            'sales_map_url' => $this->extractText($contact->sales_map_url ?? null),
            'complex_address' => $this->extractText($contact->complex_address ?? null),
            'complex_map_url' => $this->extractText($contact->complex_map_url ?? null),
            'work_schedule' => $this->encodeJson($this->extractArray($contact->work_schedule ?? [])),
            'updated_at' => now(),
        ]);
    }

    private function extractArray(mixed $value): array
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

    private function extractText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function encodeJson(array $value): string
    {
        return json_encode(array_values($value), JSON_UNESCAPED_UNICODE) ?: '[]';
    }
};
