<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('constructions', function (Blueprint $table): void {
            $table->string('stage', 20)->default('building')->after('status');
            $table->decimal('price_from', 10, 2)->nullable()->after('stage');
            $table->decimal('latitude', 10, 7)->nullable()->after('price_from');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('website_url')->nullable()->after('longitude');
            $table->string('video_url')->nullable()->after('website_url');
        });

        Schema::table('construction_translations', function (Blueprint $table): void {
            $table->string('tagline')->nullable()->after('excerpt');
            $table->string('class_label')->nullable()->after('tagline');
            $table->string('location')->nullable()->after('class_label');
            $table->text('infrastructure_text')->nullable()->after('location');
            $table->json('stats')->nullable()->after('infrastructure_text');
            $table->json('specs')->nullable()->after('stats');
            $table->json('purchase_terms')->nullable()->after('specs');
        });
    }

    public function down(): void
    {
        Schema::table('construction_translations', function (Blueprint $table): void {
            $table->dropColumn([
                'tagline',
                'class_label',
                'location',
                'infrastructure_text',
                'stats',
                'specs',
                'purchase_terms',
            ]);
        });

        Schema::table('constructions', function (Blueprint $table): void {
            $table->dropColumn([
                'stage',
                'price_from',
                'latitude',
                'longitude',
                'website_url',
                'video_url',
            ]);
        });
    }
};
