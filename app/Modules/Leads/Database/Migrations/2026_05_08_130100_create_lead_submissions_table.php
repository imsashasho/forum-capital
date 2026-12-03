<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('form_name', 120)->nullable();
            $table->string('name', 255)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('email')->nullable();
            $table->string('channel', 50)->default('email');
            $table->json('destination')->nullable();
            $table->boolean('is_sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->text('error_text')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['channel', 'is_sent']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_submissions');
    }
};
