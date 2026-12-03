<?php

namespace Tests\Feature;

use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\ConstructionProgress\Models\ConstructionProgressEntryTranslation;
use App\Modules\Constructions\Models\Construction;
use App\Modules\Constructions\Models\ConstructionTranslation;
use App\Modules\Shared\Enums\ContentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConstructionProgressApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeConstruction(string $status = 'published'): Construction
    {
        $construction = Construction::create([
            'slug' => 'test-project',
            'status' => $status,
            'position' => 0,
        ]);

        ConstructionTranslation::create([
            'construction_id' => $construction->id,
            'locale' => 'uk',
            'title' => 'ЖК Тест',
        ]);

        return $construction;
    }

    private function makeEntry(Construction $construction, string $status = 'published'): ConstructionProgressEntry
    {
        $entry = ConstructionProgressEntry::create([
            'construction_id' => $construction->id,
            'entry_date' => '2026-01-15',
            'status' => $status,
            'position' => 0,
        ]);

        ConstructionProgressEntryTranslation::create([
            'entry_id' => $entry->id,
            'locale' => 'uk',
            'title' => 'Тестовий запис',
            'heading' => '15 січня 2026',
            'intro' => 'Вступний текст.',
            'list_title' => 'Список робіт:',
            'list' => [
                ['row_text' => 'Пункт перший.'],
                ['row_text' => 'Пункт другий.'],
            ],
            'outro' => 'Підсумок.',
        ]);

        return $entry;
    }

    public function test_returns_full_detail_for_a_published_entry(): void
    {
        $entry = $this->makeEntry($this->makeConstruction());

        $this->getJson("/api/v1/construction-progress/{$entry->id}")
            ->assertOk()
            ->assertJson([
                'id' => $entry->id,
                'title' => 'Тестовий запис',
                'heading' => '15 січня 2026',
                'intro' => 'Вступний текст.',
                'list_title' => 'Список робіт:',
                'outro' => 'Підсумок.',
                'project' => 'ЖК Тест',
            ])
            // list — плаский масив рядків (row_text), а не масив обʼєктів,
            // саме в такому вигляді його чекає constructionPopup.js
            ->assertJson([
                'list' => ['Пункт перший.', 'Пункт другий.'],
            ]);
    }

    public function test_returns_json_404_for_a_missing_entry(): void
    {
        // Без Accept: application/json навмисно — саме так його кличе
        // fetch() у попапі, і відповідь має лишатися JSON у будь-якому разі.
        $this->call('GET', '/api/v1/construction-progress/999999')
            ->assertStatus(404)
            ->assertJson(['message' => 'Not found.']);
    }

    public function test_returns_404_for_a_draft_entry_without_preview(): void
    {
        $entry = $this->makeEntry($this->makeConstruction(), status: ContentStatus::Draft->value);

        $this->getJson("/api/v1/construction-progress/{$entry->id}")
            ->assertStatus(404);
    }

    public function test_returns_404_when_the_parent_construction_is_hidden(): void
    {
        // Сам запис published, але проєкт, до якого він належить, — ні:
        // деталь ходу будівництва не повинна протікати повз видимість проєкту.
        $entry = $this->makeEntry($this->makeConstruction(status: ContentStatus::Hidden->value));

        $this->getJson("/api/v1/construction-progress/{$entry->id}")
            ->assertStatus(404);
    }
}
