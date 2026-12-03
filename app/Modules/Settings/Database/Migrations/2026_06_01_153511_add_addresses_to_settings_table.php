<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->string('sales_address')->nullable();
            $table->text('sales_map_url')->nullable();
            $table->string('complex_address')->nullable();
            $table->text('complex_map_url')->nullable();

            // Додаємо графік сюди ж (text підійде для JSON-масиву)
            $table->text('work_schedule')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn([
                'sales_address',
                'sales_map_url',
                'complex_address',
                'complex_map_url',
                'work_schedule' // Не забуваємо видалити при відкоті
            ]);
        });
    }
};
