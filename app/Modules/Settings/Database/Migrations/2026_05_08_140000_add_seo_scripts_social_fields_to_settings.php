<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('settings', 'social_instagram_url')) {
                $table->string('social_instagram_url')->nullable()->after('social_links');
            }

            if (! Schema::hasColumn('settings', 'social_telegram_url')) {
                $table->string('social_telegram_url')->nullable()->after('social_instagram_url');
            }

            if (! Schema::hasColumn('settings', 'social_facebook_url')) {
                $table->string('social_facebook_url')->nullable()->after('social_telegram_url');
            }

            if (! Schema::hasColumn('settings', 'seo_title_separator')) {
                $table->string('seo_title_separator', 20)->default('-')->after('social_facebook_url');
            }

            if (! Schema::hasColumn('settings', 'google_site_verification')) {
                $table->string('google_site_verification')->nullable()->after('seo_title_separator');
            }

            if (! Schema::hasColumn('settings', 'robots_content')) {
                $table->longText('robots_content')->nullable()->after('google_site_verification');
            }

            if (! Schema::hasColumn('settings', 'script_head_end')) {
                $table->longText('script_head_end')->nullable()->after('robots_content');
            }

            if (! Schema::hasColumn('settings', 'script_body_start')) {
                $table->longText('script_body_start')->nullable()->after('script_head_end');
            }

            if (! Schema::hasColumn('settings', 'script_body_end')) {
                $table->longText('script_body_end')->nullable()->after('script_body_start');
            }

            if (! Schema::hasColumn('settings', 'sitemap_generated_at')) {
                $table->timestamp('sitemap_generated_at')->nullable()->after('script_body_end');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            if (Schema::hasColumn('settings', 'sitemap_generated_at')) {
                $table->dropColumn('sitemap_generated_at');
            }

            if (Schema::hasColumn('settings', 'script_body_end')) {
                $table->dropColumn('script_body_end');
            }

            if (Schema::hasColumn('settings', 'script_body_start')) {
                $table->dropColumn('script_body_start');
            }

            if (Schema::hasColumn('settings', 'script_head_end')) {
                $table->dropColumn('script_head_end');
            }

            if (Schema::hasColumn('settings', 'robots_content')) {
                $table->dropColumn('robots_content');
            }

            if (Schema::hasColumn('settings', 'google_site_verification')) {
                $table->dropColumn('google_site_verification');
            }

            if (Schema::hasColumn('settings', 'seo_title_separator')) {
                $table->dropColumn('seo_title_separator');
            }

            if (Schema::hasColumn('settings', 'social_facebook_url')) {
                $table->dropColumn('social_facebook_url');
            }

            if (Schema::hasColumn('settings', 'social_telegram_url')) {
                $table->dropColumn('social_telegram_url');
            }

            if (Schema::hasColumn('settings', 'social_instagram_url')) {
                $table->dropColumn('social_instagram_url');
            }
        });
    }
};
