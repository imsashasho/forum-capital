<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('constructions', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->date('report_date')->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('construction_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('construction_id')->constrained('constructions')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->string('canonical')->nullable();
            $table->string('robots', 40)->nullable();

            $table->unique(['construction_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('construction_translations');
        Schema::dropIfExists('constructions');
    }
};
