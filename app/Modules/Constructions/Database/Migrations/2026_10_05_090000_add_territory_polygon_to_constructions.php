<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('constructions', function (Blueprint $table): void {
            $table->json('territory_polygon')->nullable()->after('sales_office_longitude');
        });
    }

    public function down(): void
    {
        Schema::table('constructions', function (Blueprint $table): void {
            $table->dropColumn('territory_polygon');
        });
    }
};
