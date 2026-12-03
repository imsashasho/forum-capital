<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'lead_channel')) {
                $table->string('lead_channel', 50)->default('email')->after('header_scripts');
            }

            if (! Schema::hasColumn('settings', 'lead_emails')) {
                $table->json('lead_emails')->nullable()->after('lead_channel');
            }
        });

        DB::table('settings')->orderBy('id')->get()->each(function (object $setting): void {
            $emails = json_decode((string) ($setting->lead_emails ?? ''), true);

            if (! is_array($emails) || $emails === []) {
                $emails = json_decode((string) ($setting->emails ?? ''), true);
            }

            if (! is_array($emails)) {
                $emails = [];
            }

            $channel = $setting->lead_channel ?? $setting->message_type ?? 'email';
            $channel = $channel === 'email' ? 'email' : 'email';

            DB::table('settings')->where('id', $setting->id)->update([
                'lead_channel' => $channel,
                'lead_emails' => json_encode(array_values(array_unique(array_filter($emails, fn ($v) => is_string($v) && trim($v) !== '')))),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'lead_emails')) {
                $table->dropColumn('lead_emails');
            }

            if (Schema::hasColumn('settings', 'lead_channel')) {
                $table->dropColumn('lead_channel');
            }
        });
    }
};
