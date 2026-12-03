<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Окрема мітка "Офіс продажу" на мапі проєкту (project-infrastructure)
        // — координати самого ЖК (latitude/longitude) лишаються як є, це
        // додаткова, необов'язкова точка. Порожня — фронт просто не додає
        // другий маркер, див. show.blade.php.
        Schema::table('constructions', function (Blueprint $table): void {
            $table->decimal('sales_office_latitude', 10, 7)->nullable()->after('longitude');
            $table->decimal('sales_office_longitude', 10, 7)->nullable()->after('sales_office_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('constructions', function (Blueprint $table): void {
            $table->dropColumn(['sales_office_latitude', 'sales_office_longitude']);
        });
    }
};
