<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table): void {
            $table->string('type', 30)->default('news')->after('slug');
        });

        DB::table('news')
            ->whereNull('type')
            ->orWhere('type', 'promotion')
            ->update(['type' => 'promotions']);
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }
};
