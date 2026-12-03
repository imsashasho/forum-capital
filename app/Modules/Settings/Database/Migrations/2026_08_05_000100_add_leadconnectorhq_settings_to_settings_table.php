<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'leadconnectorhq_source')) {
                $table->string('leadconnectorhq_source', 255)->nullable()->after('g_plus_adv_id');
            }

            if (! Schema::hasColumn('settings', 'leadconnectorhq_location_id')) {
                $table->string('leadconnectorhq_location_id', 120)->nullable()->after('leadconnectorhq_source');
            }

            if (! Schema::hasColumn('settings', 'leadconnectorhq_token')) {
                $table->text('leadconnectorhq_token')->nullable()->after('leadconnectorhq_location_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'leadconnectorhq_source')) {
                $table->dropColumn('leadconnectorhq_source');
            }

            if (Schema::hasColumn('settings', 'leadconnectorhq_token')) {
                $table->dropColumn('leadconnectorhq_token');
            }

            if (Schema::hasColumn('settings', 'leadconnectorhq_location_id')) {
                $table->dropColumn('leadconnectorhq_location_id');
            }
        });
    }
};
