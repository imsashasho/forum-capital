<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('construction_progress_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('construction_id')->constrained('constructions')->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('construction_progress_entry_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('construction_progress_entries')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('title');
            $table->string('heading')->nullable();
            $table->text('intro')->nullable();
            $table->string('list_title')->nullable();
            $table->json('list')->nullable();
            $table->text('outro')->nullable();

            $table->unique(['entry_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('construction_progress_entry_translations');
        Schema::dropIfExists('construction_progress_entries');
    }
};
