<?php

use App\Modules\Shared\Support\Routing\SlugGenerator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hadParentSlug = Schema::hasColumn('constructions', 'slug');

        if (! $hadParentSlug) {
            Schema::table('constructions', function (Blueprint $table): void {
                $table->string('slug')->nullable()->after('id');
            });
        }

        $this->backfillSlugs();

        if (Schema::hasColumn('construction_translations', 'slug')) {
            Schema::table('construction_translations', function (Blueprint $table): void {
                $table->dropUnique('construction_translations_locale_slug_unique');
                $table->dropColumn('slug');
            });
        }

        if (! $hadParentSlug) {
            Schema::table('constructions', function (Blueprint $table): void {
                $table->unique('slug', 'constructions_slug_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('construction_translations', 'slug')) {
            Schema::table('construction_translations', function (Blueprint $table): void {
                $table->string('slug')->nullable()->after('title');
            });
        }

        foreach (DB::table('constructions')->select(['id', 'slug'])->get() as $construction) {
            DB::table('construction_translations')
                ->where('construction_id', $construction->id)
                ->whereNull('slug')
                ->update(['slug' => $construction->slug]);
        }

        Schema::table('constructions', function (Blueprint $table): void {
            $table->dropUnique('constructions_slug_unique');
            $table->dropColumn('slug');
        });

        Schema::table('construction_translations', function (Blueprint $table): void {
            $table->unique(['locale', 'slug'], 'construction_translations_locale_slug_unique');
        });
    }

    protected function backfillSlugs(): void
    {
        $slugger = app(SlugGenerator::class);
        $used = [];

        foreach (DB::table('constructions')->select(['id', 'slug'])->orderBy('id')->get() as $construction) {
            $baseSlug = $slugger->make($construction->slug);

            if (! $baseSlug) {
                $translation = DB::table('construction_translations')
                    ->where('construction_id', $construction->id)
                    ->orderByRaw("CASE WHEN locale = ? THEN 0 WHEN locale = ? THEN 1 ELSE 2 END", [
                        config('app.locale', 'uk'),
                        config('app.fallback_locale', 'en'),
                    ])
                    ->first();

                $baseSlug = $slugger->make(data_get($translation, 'slug'))
                    ?? $slugger->make(data_get($translation, 'title'))
                    ?? 'construction-' . $construction->id;
            }

            $slug = $baseSlug;
            $suffix = 2;

            while (isset($used[$slug])) {
                $slug = $baseSlug . '-' . $suffix++;
            }

            $used[$slug] = true;

            DB::table('constructions')->where('id', $construction->id)->update(['slug' => $slug]);
        }
    }
};
