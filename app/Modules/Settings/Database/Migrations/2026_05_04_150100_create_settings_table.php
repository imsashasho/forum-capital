<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->json('site_name')->nullable();
            $table->json('site_description')->nullable();
            $table->json('phones')->nullable();
            $table->json('emails')->nullable();
            $table->json('social_links')->nullable();
            $table->longText('header_scripts')->nullable();
            $table->string('message_type', 50)->default('email');
            $table->json('message_settings')->nullable();
            $table->json('integrations')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
