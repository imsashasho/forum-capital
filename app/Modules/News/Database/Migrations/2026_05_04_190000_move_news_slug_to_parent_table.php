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
        $hadParentSlug = Schema::hasColumn('news', 'slug');

        if (! $hadParentSlug) {
            Schema::table('news', function (Blueprint $table): void {
                $table->string('slug')->nullable()->after('id');
            });
        }

        $this->backfillSlugs();

        if (Schema::hasColumn('news_translations', 'slug')) {
            Schema::table('news_translations', function (Blueprint $table): void {
                $table->dropUnique('news_translations_locale_slug_unique');
                $table->dropColumn('slug');
            });
        }

        if (! $hadParentSlug) {
            Schema::table('news', function (Blueprint $table): void {
                $table->unique('slug', 'news_slug_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('news_translations', 'slug')) {
            Schema::table('news_translations', function (Blueprint $table): void {
                $table->string('slug')->nullable()->after('title');
            });
        }

        foreach (DB::table('news')->select(['id', 'slug'])->get() as $news) {
            DB::table('news_translations')
                ->where('news_id', $news->id)
                ->whereNull('slug')
                ->update(['slug' => $news->slug]);
        }

        Schema::table('news', function (Blueprint $table): void {
            $table->dropUnique('news_slug_unique');
            $table->dropColumn('slug');
        });

        Schema::table('news_translations', function (Blueprint $table): void {
            $table->unique(['locale', 'slug'], 'news_translations_locale_slug_unique');
        });
    }

    protected function backfillSlugs(): void
    {
        $slugger = app(SlugGenerator::class);
        $used = [];

        foreach (DB::table('news')->select(['id', 'slug'])->orderBy('id')->get() as $news) {
            $baseSlug = $slugger->make($news->slug);

            if (! $baseSlug) {
                $translation = DB::table('news_translations')
                    ->where('news_id', $news->id)
                    ->orderByRaw("CASE WHEN locale = ? THEN 0 WHEN locale = ? THEN 1 ELSE 2 END", [
                        config('app.locale', 'uk'),
                        config('app.fallback_locale', 'en'),
                    ])
                    ->first();

                $baseSlug = $slugger->make(data_get($translation, 'slug'))
                    ?? $slugger->make(data_get($translation, 'title'))
                    ?? 'news-' . $news->id;
            }

            $slug = $baseSlug;
            $suffix = 2;

            while (isset($used[$slug])) {
                $slug = $baseSlug . '-' . $suffix++;
            }

            $used[$slug] = true;

            DB::table('news')->where('id', $news->id)->update(['slug' => $slug]);
        }
    }
};
