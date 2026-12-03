<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table): void {
            $table->decimal('office_latitude', 10, 7)->nullable()->after('sales_map_url');
            $table->decimal('office_longitude', 10, 7)->nullable()->after('office_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table): void {
            $table->dropColumn(['office_latitude', 'office_longitude']);
        });
    }
};
