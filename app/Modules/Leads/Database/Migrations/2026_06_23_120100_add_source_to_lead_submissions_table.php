<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('lead_submissions', 'source')) {
                $table->string('source', 120)->nullable()->after('form_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lead_submissions', function (Blueprint $table): void {
            if (Schema::hasColumn('lead_submissions', 'source')) {
                $table->dropColumn('source');
            }
        });
    }
};
