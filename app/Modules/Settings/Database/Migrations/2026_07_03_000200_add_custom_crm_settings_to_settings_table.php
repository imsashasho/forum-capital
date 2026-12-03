<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'custom_crm_subdomain')) {
                $table->string('custom_crm_subdomain', 120)->nullable()->after('lead_emails');
            }

            if (! Schema::hasColumn('settings', 'custom_crm_token')) {
                $table->text('custom_crm_token')->nullable()->after('custom_crm_subdomain');
            }

            if (! Schema::hasColumn('settings', 'custom_crm_pipeline_id')) {
                $table->unsignedBigInteger('custom_crm_pipeline_id')->nullable()->after('custom_crm_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'custom_crm_pipeline_id')) {
                $table->dropColumn('custom_crm_pipeline_id');
            }

            if (Schema::hasColumn('settings', 'custom_crm_token')) {
                $table->dropColumn('custom_crm_token');
            }

            if (Schema::hasColumn('settings', 'custom_crm_subdomain')) {
                $table->dropColumn('custom_crm_subdomain');
            }
        });
    }
};
