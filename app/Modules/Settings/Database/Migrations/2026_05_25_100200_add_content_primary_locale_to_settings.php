<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'content_primary_locale')) {
                $table->string('content_primary_locale', 12)
                    ->default((string) config('app.locale', 'uk'))
                    ->after('site_description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'content_primary_locale')) {
                $table->dropColumn('content_primary_locale');
            }
        });
    }
};
