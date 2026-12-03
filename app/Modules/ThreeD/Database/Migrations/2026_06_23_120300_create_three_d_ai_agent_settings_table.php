<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('three_d_ai_agent_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->text('api_key')->nullable();
            $table->string('model')->default('claude-sonnet-4-20250514');
            $table->decimal('temperature', 4, 2)->default(0.2);
            $table->unsignedInteger('timeout_seconds')->default(20);
            $table->longText('system_prompt')->nullable();
            $table->longText('sitemap_json')->nullable();
            $table->string('accent_color_1', 20)->default('#4f46e5');
            $table->string('accent_color_2', 20)->default('#2365f3');
            $table->string('voice_lang', 20)->default('uk-UA');
            $table->string('analytics_url')->nullable();
            $table->text('analytics_token')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('three_d_ai_agent_settings');
    }
};
