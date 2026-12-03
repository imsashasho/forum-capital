<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('construction_translations', 'slug')) {
            return;
        }

        Schema::table('construction_translations', function (Blueprint $table): void {
            $table->unique(['locale', 'slug'], 'construction_translations_locale_slug_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('construction_translations', 'slug')) {
            return;
        }

        Schema::table('construction_translations', function (Blueprint $table): void {
            $table->dropUnique('construction_translations_locale_slug_unique');
        });
    }
};
