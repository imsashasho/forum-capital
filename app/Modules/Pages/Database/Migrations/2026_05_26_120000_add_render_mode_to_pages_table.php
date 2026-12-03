<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->string('render_mode', 20)->default('template')->after('type');
        });

        $pageIdsWithActiveBlocks = DB::table('page_blocks')
            ->where('is_active', true)
            ->distinct()
            ->pluck('page_id');

        if ($pageIdsWithActiveBlocks->isNotEmpty()) {
            DB::table('pages')
                ->whereIn('id', $pageIdsWithActiveBlocks->all())
                ->update(['render_mode' => 'builder']);
        }
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropColumn('render_mode');
        });
    }
};

