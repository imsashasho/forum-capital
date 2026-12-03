<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'public_locale_in_url')) {
                $table->boolean('public_locale_in_url')
                    ->default(true)
                    ->after('content_primary_locale');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'public_locale_in_url')) {
                $table->dropColumn('public_locale_in_url');
            }
        });
    }
};
