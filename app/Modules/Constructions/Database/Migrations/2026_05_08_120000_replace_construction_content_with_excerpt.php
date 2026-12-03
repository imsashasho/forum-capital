<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('construction_translations', 'excerpt')) {
            Schema::table('construction_translations', function (Blueprint $table): void {
                $table->text('excerpt')->nullable()->after('title');
            });
        }

        if (Schema::hasColumn('construction_translations', 'content')) {
            DB::table('construction_translations')
                ->select(['id', 'content', 'excerpt'])
                ->orderBy('id')
                ->chunkById(200, function ($rows): void {
                    foreach ($rows as $row) {
                        if (filled($row->excerpt)) {
                            continue;
                        }

                        $excerpt = trim(strip_tags((string) $row->content));

                        DB::table('construction_translations')
                            ->where('id', $row->id)
                            ->update(['excerpt' => $excerpt !== '' ? $excerpt : null]);
                    }
                });

            Schema::table('construction_translations', function (Blueprint $table): void {
                $table->dropColumn('content');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('construction_translations', 'content')) {
            Schema::table('construction_translations', function (Blueprint $table): void {
                $table->longText('content')->nullable()->after('excerpt');
            });
        }

        if (Schema::hasColumn('construction_translations', 'excerpt')) {
            DB::table('construction_translations')
                ->select(['id', 'content', 'excerpt'])
                ->orderBy('id')
                ->chunkById(200, function ($rows): void {
                    foreach ($rows as $row) {
                        if (filled($row->content) || ! filled($row->excerpt)) {
                            continue;
                        }

                        DB::table('construction_translations')
                            ->where('id', $row->id)
                            ->update(['content' => nl2br(htmlspecialchars((string) $row->excerpt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))]);
                    }
                });

            Schema::table('construction_translations', function (Blueprint $table): void {
                $table->dropColumn('excerpt');
            });
        }
    }
};
