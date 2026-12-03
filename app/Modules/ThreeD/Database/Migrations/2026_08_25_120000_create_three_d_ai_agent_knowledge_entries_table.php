<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('three_d_ai_agent_knowledge_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('topic')->unique();
            $table->string('category', 40);
            $table->boolean('always_escalate')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('three_d_ai_agent_knowledge_entry_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('knowledge_entry_id');
            $table->foreign('knowledge_entry_id', 'td_ai_kb_entry_tr_entry_fk')
                ->references('id')
                ->on('three_d_ai_agent_knowledge_entries')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('question_examples')->nullable();
            $table->text('answer')->nullable();

            $table->unique(['knowledge_entry_id', 'locale'], 'td_ai_kb_entry_tr_entry_locale_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('three_d_ai_agent_knowledge_entry_translations');
        Schema::dropIfExists('three_d_ai_agent_knowledge_entries');
    }
};
