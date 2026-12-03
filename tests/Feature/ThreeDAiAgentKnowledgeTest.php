<?php

namespace Tests\Feature;

use App\Modules\ThreeD\Filament\Resources\ThreeDAiAgentKnowledgeResource\Pages\CreateThreeDAiAgentKnowledgeEntry;
use App\Modules\ThreeD\Models\ThreeDAiAgentKnowledgeEntry;
use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use App\Modules\ThreeD\Models\ThreeDSetting;
use App\Modules\Users\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ThreeDAiAgentKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_syncs_translations_for_every_locale(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'kb-admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateThreeDAiAgentKnowledgeEntry::class)
            ->fillForm([
                'topic' => 'delivery_date',
                'category' => 'building',
                'always_escalate' => false,
                'is_active' => true,
                'sort_order' => 10,
                'translations' => [
                    'uk' => ['question_examples' => 'Коли здача?', 'answer' => 'Q4 2026.'],
                    'en' => ['question_examples' => 'When is delivery?', 'answer' => 'Q4 2026.'],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $entry = ThreeDAiAgentKnowledgeEntry::query()->where('topic', 'delivery_date')->firstOrFail();

        $this->assertSame('Q4 2026.', $entry->translation('uk')->answer);
        $this->assertSame('Q4 2026.', $entry->translation('en')->answer);
    }

    public function test_empty_locale_mirrors_the_primary_locale_answer_on_save(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'kb-admin2@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Only the primary locale (uk, per config/app.php) is filled in — the
        // secondary locale should be mirrored rather than left empty, per
        // PrimaryLocaleMirror::mirrorMissingLocales() (same helper News/Constructions use).
        Livewire::test(CreateThreeDAiAgentKnowledgeEntry::class)
            ->fillForm([
                'topic' => 'total_units',
                'category' => 'building',
                'always_escalate' => false,
                'is_active' => true,
                'sort_order' => 20,
                'translations' => [
                    'uk' => ['question_examples' => 'Скільки юнітів?', 'answer' => '120 квартир.'],
                    'en' => ['question_examples' => '', 'answer' => ''],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $entry = ThreeDAiAgentKnowledgeEntry::query()->where('topic', 'total_units')->firstOrFail();

        $this->assertSame('120 квартир.', $entry->translation('en')->answer);
    }

    public function test_chat_context_includes_active_knowledge_base_answers_and_supported_locales(): void
    {
        ThreeDSetting::query()->create([
            ...ThreeDSetting::defaultAttributes(),
            'enabled' => true,
            'api_url' => 'https://devbase.test',
            'img_url' => 'https://devbase.test/img',
            'api_key' => 'secret',
            'project_id' => 99,
            'manager_id' => 5,
        ]);

        ThreeDAiAgentSetting::query()->create([
            ...ThreeDAiAgentSetting::defaultAttributes(),
            'enabled' => true,
            'api_key' => 'anthropic-secret',
        ]);

        $active = ThreeDAiAgentKnowledgeEntry::query()->create([
            'topic' => 'delivery_date',
            'category' => 'building',
            'always_escalate' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $active->translations()->create(['locale' => 'uk', 'question_examples' => 'Коли здача?', 'answer' => 'Здача — Q4 2026.']);

        // Inactive and empty-answer entries must NOT leak into the LLM context.
        $inactive = ThreeDAiAgentKnowledgeEntry::query()->create([
            'topic' => 'inactive_topic',
            'category' => 'building',
            'is_active' => false,
            'sort_order' => 2,
        ]);
        $inactive->translations()->create(['locale' => 'uk', 'question_examples' => 'X?', 'answer' => 'Should not appear.']);

        $emptyAnswer = ThreeDAiAgentKnowledgeEntry::query()->create([
            'topic' => 'empty_topic',
            'category' => 'building',
            'is_active' => true,
            'sort_order' => 3,
        ]);
        $emptyAnswer->translations()->create(['locale' => 'uk', 'question_examples' => 'Y?', 'answer' => '']);

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response(['access_token' => 'token-123'], 200),
            'https://devbase.test/v1/apartments*' => Http::response(['data' => []], 200),
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [
                    ['text' => '{"intent":"ask_question","entities":{"topic":"delivery_date"},"message":"Q4 2026."}'],
                ],
            ], 200),
        ]);

        $this->withSession([])
            ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->postJson('/api/v1/ai-agent/chat', [
                'message' => 'Коли здача?',
                'session_id' => 'session-kb',
            ])
            ->assertOk();

        Http::assertSent(function ($request): bool {
            if ($request->url() !== 'https://api.anthropic.com/v1/messages') {
                return true;
            }

            $contextMessage = data_get($request->data(), 'messages.0.content.0.text', '');
            $context = json_decode((string) str($contextMessage)->after('Context:'), true);

            $knowledgeBase = collect($context['knowledge_base'] ?? []);

            return $knowledgeBase->firstWhere('topic', 'delivery_date')['answer'] === 'Здача — Q4 2026.'
                && $knowledgeBase->firstWhere('topic', 'inactive_topic') === null
                && $knowledgeBase->firstWhere('topic', 'empty_topic') === null
                && ($context['supported_locales'] ?? null) === ['uk', 'en'];
        });
    }

    public function test_reseeding_never_overwrites_an_answer_written_in_admin(): void
    {
        $this->seed(\Database\Seeders\ThreeDAiAgentKnowledgeSeeder::class);

        $entry = ThreeDAiAgentKnowledgeEntry::query()->where('topic', 'delivery_date')->firstOrFail();
        $entry->translations()->where('locale', 'uk')->update(['answer' => 'Q4 2027, за словами клієнта.']);

        // The seeder is registered in DatabaseSeeder, so this is what any
        // `php artisan db:seed` or a redeploy does. It used to run
        // `updateOrCreate([...], ['answer' => null])`, which reset every answer
        // the content team had written.
        $this->seed(\Database\Seeders\ThreeDAiAgentKnowledgeSeeder::class);

        $this->assertSame(
            'Q4 2027, за словами клієнта.',
            $entry->fresh()->translations()->where('locale', 'uk')->value('answer'),
        );

        // A seeded escalation draft the client has since rewritten must survive too.
        $escalation = ThreeDAiAgentKnowledgeEntry::query()->where('topic', 'escrow_info')->firstOrFail();
        $escalation->translations()->where('locale', 'uk')->update(['answer' => 'Власний текст клієнта.']);
        $this->seed(\Database\Seeders\ThreeDAiAgentKnowledgeSeeder::class);

        $this->assertSame(
            'Власний текст клієнта.',
            $escalation->fresh()->translations()->where('locale', 'uk')->value('answer'),
        );
    }

    public function test_the_seeder_ships_answers_only_for_escalation_topics(): void
    {
        $this->seed(\Database\Seeders\ThreeDAiAgentKnowledgeSeeder::class);

        $answered = ThreeDAiAgentKnowledgeEntry::query()
            ->whereHas('translations', fn ($q) => $q->whereNotNull('answer')->where('answer', '<>', ''))
            ->pluck('always_escalate', 'topic');

        $this->assertCount(10, $answered);
        // Every seeded answer is a policy statement, never a project fact — so
        // the set must be exactly the always_escalate topics and nothing else.
        $this->assertEmpty($answered->filter(fn ($escalate) => ! $escalate));

        $this->assertSame(
            59,
            ThreeDAiAgentKnowledgeEntry::query()->count(),
            'The other 49 topics stay empty on purpose: they need facts only the client has.',
        );
    }

    public function test_a_seeded_escalation_answer_reaches_the_model_and_asks_for_escalation(): void
    {
        ThreeDSetting::query()->create([
            ...ThreeDSetting::defaultAttributes(),
            'enabled' => true,
            'api_url' => 'https://devbase.test',
            'img_url' => 'https://devbase.test/img',
            'api_key' => 'secret',
            'project_id' => 99,
            'manager_id' => 5,
        ]);

        ThreeDAiAgentSetting::query()->create([
            ...ThreeDAiAgentSetting::defaultAttributes(),
            'enabled' => true,
            'api_key' => 'anthropic-secret',
        ]);

        $this->seed(\Database\Seeders\ThreeDAiAgentKnowledgeSeeder::class);

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response(['access_token' => 'token-123'], 200),
            'https://devbase.test/v1/apartments*' => Http::response(['data' => []], 200),
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [
                    ['text' => '{"intent":"ask_question","entities":{"topic":"escrow_info","need_contact":true},"message":"..."}'],
                ],
            ], 200),
        ]);

        $this->withSession([])
            ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->postJson('/api/v1/ai-agent/chat', [
                'message' => 'Де зберігається мій депозит?',
                'session_id' => 'session-escrow',
            ])
            ->assertOk();

        Http::assertSent(function ($request): bool {
            if ($request->url() !== 'https://api.anthropic.com/v1/messages') {
                return true;
            }

            $contextMessage = data_get($request->data(), 'messages.0.content.0.text', '');
            $context = json_decode((string) str($contextMessage)->after('Context:'), true);
            $knowledgeBase = collect($context['knowledge_base'] ?? []);

            $escrow = $knowledgeBase->firstWhere('topic', 'escrow_info');

            return $escrow !== null
                // Present at all: an empty answer is dropped by the context
                // builder, which is exactly what these drafts fix.
                && $escrow['answer'] !== ''
                && $escrow['always_escalate'] === true
                // A topic nobody has filled in must still be absent, so the
                // model keeps treating it as unknown (§12 of the prompt).
                && $knowledgeBase->firstWhere('topic', 'delivery_date') === null;
        });
    }
}
