<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'use_image_resizer')) {
                $table->boolean('use_image_resizer')
                    ->default(! app()->environment('local'))
                    ->after('public_locale_in_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'use_image_resizer')) {
                $table->dropColumn('use_image_resizer');
            }
        });
    }
};
