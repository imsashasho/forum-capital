<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'g_plus_partner_id')) {
                $table->unsignedBigInteger('g_plus_partner_id')->nullable()->after('custom_crm_pipeline_id');
            }

            if (! Schema::hasColumn('settings', 'g_plus_token')) {
                $table->text('g_plus_token')->nullable()->after('g_plus_partner_id');
            }

            if (! Schema::hasColumn('settings', 'g_plus_building_id')) {
                $table->unsignedBigInteger('g_plus_building_id')->nullable()->after('g_plus_token');
            }

            if (! Schema::hasColumn('settings', 'g_plus_adv_id')) {
                $table->string('g_plus_adv_id', 120)->nullable()->after('g_plus_building_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'g_plus_adv_id')) {
                $table->dropColumn('g_plus_adv_id');
            }

            if (Schema::hasColumn('settings', 'g_plus_building_id')) {
                $table->dropColumn('g_plus_building_id');
            }

            if (Schema::hasColumn('settings', 'g_plus_token')) {
                $table->dropColumn('g_plus_token');
            }

            if (Schema::hasColumn('settings', 'g_plus_partner_id')) {
                $table->dropColumn('g_plus_partner_id');
            }
        });
    }
};
