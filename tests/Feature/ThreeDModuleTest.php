<?php

namespace Tests\Feature;

use App\Modules\Settings\Models\Setting;
use App\Modules\Leads\Models\LeadSubmission;
use App\Modules\Users\Models\User;
use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use App\Modules\ThreeD\Models\ThreeDSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ThreeDModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_d_route_returns_404_when_module_is_disabled(): void
    {
        ThreeDSetting::query()->create([
            ...ThreeDSetting::defaultAttributes(),
            'enabled' => false,
        ]);

        $this->get('/3d')->assertNotFound();
    }

    public function test_leads_are_routed_to_devbase_crm_with_source(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'lead_channel' => 'devbase_crm',
            'lead_emails' => [],
        ]);

        ThreeDSetting::query()->create([
            ...ThreeDSetting::defaultAttributes(),
            'enabled' => true,
            'api_url' => 'https://devbase.test',
            'img_url' => 'https://devbase.test/img',
            'api_key' => 'secret',
            'project_id' => 99,
            'manager_id' => 5,
        ]);

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response([
                'access_token' => 'token-123',
            ], 200),
            'https://devbase.test/v1/crm/leadAdd' => Http::response([
                'status' => 'ok',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/send-leads', [
            'form' => 'contact-form',
            'source' => '3d',
            'name' => 'Test User',
            'phone' => '+380501112233',
            'email' => 'test@example.com',
            'message' => 'Hello',
            'reason' => 'vip_list',
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'error' => 0,
            ]);

        $this->assertDatabaseHas('lead_submissions', [
            'form_name' => 'contact-form',
            'source' => '3d',
            'channel' => 'devbase_crm',
            'is_sent' => true,
        ]);

        // Escalation reason (ai-chat-upgrade-plan/06, Phase 4) — Devbase's leadAdd
        // API has no dedicated tag field, so it rides in the title instead.
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://devbase.test/v1/crm/leadAdd'
                && str_contains((string) data_get($request->data(), 'data.title'), '[vip_list]');
        });
    }

    public function test_lead_payload_keeps_only_allowed_forwarded_fields(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'lead_channel' => 'devbase_crm',
            'lead_emails' => [],
        ]);

        ThreeDSetting::query()->create([
            ...ThreeDSetting::defaultAttributes(),
            'enabled' => true,
            'api_url' => 'https://devbase.test',
            'img_url' => 'https://devbase.test/img',
            'api_key' => 'secret',
            'project_id' => 99,
            'manager_id' => 5,
        ]);

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response([
                'access_token' => 'token-123',
            ], 200),
            'https://devbase.test/v1/crm/leadAdd' => Http::response([
                'status' => 'ok',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/send-leads', [
            'form' => 'contact-form',
            'source' => 'website',
            'name' => 'Test User',
            'phone' => '+380501112233',
            'email' => 'test@example.com',
            'message' => 'Hello from the form',
            'url' => 'https://example.com/contact',
            'comment' => 'Please call back',
            'reason' => 'book_tour',
            'is_admin' => true,
        ]);

        $response->assertOk();

        $submission = LeadSubmission::query()->latest('id')->firstOrFail();

        $this->assertSame('https://example.com/contact', $submission->payload['url'] ?? null);
        $this->assertSame('Please call back', $submission->payload['comment'] ?? null);
        $this->assertSame('book_tour', $submission->payload['reason'] ?? null);
        $this->assertArrayNotHasKey('is_admin', $submission->payload ?? []);
    }

    public function test_leads_are_routed_to_custom_crm(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'lead_channel' => 'custom_crm',
            'lead_emails' => [],
            'custom_crm_subdomain' => 'lakeviewdevelopments',
            'custom_crm_token' => 'secret-token',
            'custom_crm_pipeline_id' => 13624543,
        ]);

        Http::fake([
            'https://lakeviewdevelopments.kommo.com/api/v4/leads/complex' => Http::response([
                'error' => 0,
                'code_error' => 'send_success',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/send-leads', [
            'form' => 'contact-form',
            'source' => 'website',
            'name' => 'Test User',
            'phone' => '+380501112233',
            'email' => 'test@example.com',
            'message' => 'Hello from the form',
            'url' => 'https://example.com/contact',
            'reason' => 'schedule_call',
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'error' => 0,
            ]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://lakeviewdevelopments.kommo.com/api/v4/leads/complex'
                && $request->hasHeader('Authorization', 'Bearer secret-token')
                && data_get($request->data(), '0.pipeline_id') === 13624543
                && str_contains((string) data_get($request->data(), '0._embedded.notes.0.params.text'), 'Reason: schedule_call');
        });

        $this->assertDatabaseHas('lead_submissions', [
            'form_name' => 'contact-form',
            'source' => 'website',
            'channel' => 'custom_crm',
            'is_sent' => true,
        ]);
    }

    public function test_leads_are_routed_to_g_plus_crm(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'lead_channel' => 'g_plus',
            'lead_emails' => [],
            'g_plus_partner_id' => 21152,
            'g_plus_token' => 'secret-token',
            'g_plus_building_id' => 26349,
            'g_plus_adv_id' => 'site-contact-form',
        ]);

        Http::fake([
            'https://crm.g-plus.app/api/actions' => Http::response([
                'success' => true,
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/send-leads', [
            'form' => 'contact-form',
            'source' => 'website',
            'name' => 'Test User',
            'phone' => '+380501112233',
            'email' => 'test@example.com',
            'message' => 'Hello from the form',
            'url' => 'https://example.com/contact',
            'reason' => 'send_documents',
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'error' => 0,
            ]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://crm.g-plus.app/api/actions'
                && data_get($request->data(), 'action') === 'partner-custom-form'
                && (int) data_get($request->data(), 'partner_id') === 21152
                && (int) data_get($request->data(), 'building_id') === 26349
                && data_get($request->data(), 'token') === 'secret-token'
                && data_get($request->data(), 'adv_id') === 'site-contact-form'
                && str_contains((string) data_get($request->data(), 'note'), 'Reason: send_documents');
        });

        $this->assertDatabaseHas('lead_submissions', [
            'form_name' => 'contact-form',
            'source' => 'website',
            'channel' => 'g_plus',
            'is_sent' => true,
        ]);
    }

    public function test_leads_are_routed_to_leadconnectorhq_crm(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'lead_channel' => 'leadconnectorhq',
            'lead_emails' => [],
            'leadconnectorhq_source' => 'Website Form Vexos',
            'leadconnectorhq_location_id' => 'loc_123',
            'leadconnectorhq_token' => 'secret-token',
        ]);

        Http::fake([
            'https://services.leadconnectorhq.com/contacts/' => Http::response([
                'id' => 'contact-1',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/send-leads', [
            'form' => 'contact-form',
            'source' => 'website',
            'name' => 'Test User',
            'phone' => '+380501112233',
            'email' => 'test@example.com',
            'message' => 'Hello from the form',
            'url' => 'https://example.com/contact',
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'error' => 0,
            ]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://services.leadconnectorhq.com/contacts/'
                && $request->hasHeader('Authorization', 'Bearer secret-token')
                && $request->hasHeader('Version', '2021-07-28')
                && data_get($request->data(), 'locationId') === 'loc_123'
                && data_get($request->data(), 'source') === 'Website Form Vexos'
                && data_get($request->data(), 'phone') === '+380501112233';
        });

        $this->assertDatabaseHas('lead_submissions', [
            'form_name' => 'contact-form',
            'source' => 'website',
            'channel' => 'leadconnectorhq',
            'is_sent' => true,
        ]);
    }

    public function test_three_d_ai_agent_chat_uses_session_history_and_intent_response(): void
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
            'analytics_url' => null,
            'analytics_token' => null,
        ]);

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response([
                'access_token' => 'token-123',
            ], 200),
            'https://devbase.test/v1/apartments*' => Http::response([
                'data' => [],
            ], 200),
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [
                    ['text' => '{"intent":"ask_question","entities":{},"message":"Test answer"}'],
                ],
            ], 200),
        ]);

        $response = $this->withSession([])
            ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->postJson('/api/v1/ai-agent/chat', [
                'message' => 'Hello AI',
                'session_id' => 'session-1',
            ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Test answer',
            ])
            ->assertJsonStructure([
                'message',
                'action',
                'page',
                'id',
                'intent_data' => [
                    'intent',
                    'entities',
                    'message',
                ],
            ]);

        $this->withSession([])
            ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->getJson('/api/v1/ai-agent/history?session_id=session-1')
            ->assertOk()
            ->assertJsonStructure([
                'history',
            ]);
    }

    public function test_three_d_ai_agent_feedback_posts_to_analytics_endpoint(): void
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
            'analytics_url' => 'https://analytics.test/collect',
            'analytics_token' => 'analytics-token',
        ]);

        Http::fake([
            'https://analytics.test/collect' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->withSession([])
            ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->postJson('/api/v1/ai-agent/feedback', [
                'vote' => 1,
                'session_id' => 'session-1',
                'user_message' => 'Hello AI',
                'bot_message' => 'Test answer',
                'intent' => 'ask_question',
                'page_type' => '3d',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://analytics.test/collect'
                && $request->hasHeader('Authorization', 'Bearer analytics-token')
                && data_get($request->data(), 'vote') === 1
                && data_get($request->data(), 'page_type') === '3d';
        });
    }

    public function test_three_d_structure_syncs_svg_assets_to_devbase_folder(): void
    {
        Storage::fake('public');

        ThreeDSetting::query()->create([
            ...ThreeDSetting::defaultAttributes(),
            'enabled' => true,
            'api_url' => 'https://devbase.test',
            'img_url' => 'https://devbase.test/img',
            'api_key' => 'secret',
            'project_id' => 99,
            'manager_id' => 5,
        ]);

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response([
                'access_token' => 'token-123',
            ], 200),
            'https://devbase.test/v1/markup3d*' => Http::response([
                'data' => [
                    'structure' => ['title' => 'Test structure'],
                    'linksSvg' => ['floor' => 'svg_1.svg'],
                    'uploadFiles' => [
                        [
                            'title' => 'svg_1.svg',
                            'file' => '<svg xmlns="http://www.w3.org/2000/svg"></svg>',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/three-d/structure?refresh=1');

        $response->assertOk();

        Storage::disk('public')->assertExists('devbase/svg3d/svg_1.svg');
    }

    public function test_three_d_page_renders_with_front_assets(): void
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

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response([
                'access_token' => 'token-123',
            ], 200),
            'https://devbase.test/v1/markup3d*' => Http::response([
                'data' => [
                    'structure' => [],
                    'linksSvg' => [],
                    'uploadFiles' => [],
                ],
            ], 200),
            'https://devbase.test/v1/apartments*' => Http::response([
                'data' => [],
            ], 200),
        ]);

        $response = $this->get('/3d');

        $response->assertOk()
            ->assertSee('id="js-s3d__wrapper"', false)
            // Стабільно і в dev (HMR, localhost:5173/.../index-app.js),
            // і в prod (assets/s3d/scripts/index-app.js).
            ->assertSee('index-app.js', false);
    }

    public function test_three_d_refresh_is_admin_only(): void
    {
        $user = User::query()->create([
            'name' => 'Regular User',
            'email' => 'regular-refresh@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/three-d/refresh')
            ->assertForbidden();
    }

    public function test_broker_event_trigger_is_admin_only(): void
    {
        $user = User::query()->create([
            'name' => 'Regular User',
            'email' => 'regular-broker@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/broker-event-trigger', [
                'token' => 'abc',
                'apartment_id' => '123',
            ])
            ->assertForbidden();
    }

    public function test_ai_agent_context_prefers_the_public_settings_override(): void
    {
        $this->withSettingsOverride([
            'menu_brochure_link' => '/s3d/docs/override-brochure.pdf',
            'currency_value' => 'USD',
            'filter' => [
                'ranges' => [
                    ['name' => 'override_only_range', 'type' => 'range'],
                ],
            ],
        ], function (): void {
            $this->fakeAiAgentChat();

            $this->withSession([])
                ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
                ->postJson('/api/v1/ai-agent/chat', ['message' => 'Hello AI'])
                ->assertOk();

            $context = $this->capturedAiAgentContext();

            // The override replaces the bundled config wholesale (same as the
            // frontend's `Config = serverConfig.data`), so both the project
            // subset and the live filter_bounds must come from it.
            $this->assertSame('/s3d/docs/override-brochure.pdf', $context['project']['menu_brochure_link']);
            $this->assertArrayHasKey('override_only_range', $context['filter_bounds']['ranges']);
        });
    }

    public function test_ai_agent_context_falls_back_to_bundled_settings_when_override_is_unusable(): void
    {
        $bundled = json_decode((string) file_get_contents(resource_path('s3d/static/settings.json')), true);

        // Valid JSON, but not an object — the frontend's `isObject()` guard
        // rejects this exact case and keeps the bundled config; so must we.
        $this->withSettingsOverride('not an object', function () use ($bundled): void {
            $this->fakeAiAgentChat();

            $this->withSession([])
                ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
                ->postJson('/api/v1/ai-agent/chat', ['message' => 'Hello AI'])
                ->assertOk();

            $context = $this->capturedAiAgentContext();

            $this->assertSame($bundled['menu_brochure_link'], $context['project']['menu_brochure_link']);
        });
    }

    public function test_chat_is_rate_limited_separately_from_the_cheap_endpoints(): void
    {
        $this->fakeAiAgentChat();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);

        // This exercises the **IP** ceiling (30/min), not the per-session one:
        // with SESSION_DRIVER=array every test request gets a fresh session id,
        // so the session bucket never accumulates. That is not a quirk of the
        // test — it is precisely the hole the IP limit exists to close, since a
        // script that ignores cookies behaves exactly like this.
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/v1/ai-agent/chat', ['message' => "Hello {$i}"])->assertOk();
        }

        // Answered in the shape the widget already understands, not Laravel's
        // HTML error page — which the widget's res.json() would choke on.
        $throttled = $this->postJson('/api/v1/ai-agent/chat', ['message' => 'One too many'])
            ->assertStatus(429)
            ->assertJson(['error' => 'rate_limited']);

        $this->assertNotEmpty($throttled->json('message'));

        // history/reset/feedback are cheap and stay on the shared `api` bucket,
        // so throttling the paid endpoint must not lock the visitor out of them.
        $this->getJson('/api/v1/ai-agent/history')->assertOk();
    }

    public function test_a_malformed_model_answer_is_retried_once_before_surfacing(): void
    {
        $this->fakeAiAgentChatSettings();

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response(['access_token' => 'token-123'], 200),
            'https://devbase.test/v1/apartments*' => Http::response(['data' => []], 200),
            'https://api.anthropic.com/v1/messages' => Http::sequence()
                ->push(['content' => [['text' => 'Sure! Here are some apartments…']]], 200)
                ->push(['content' => [['text' => '{"intent":"ask_question","entities":{},"message":"Recovered"}']]], 200),
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->postJson('/api/v1/ai-agent/chat', ['message' => 'Hello AI'])
            ->assertOk()
            ->assertJson(['message' => 'Recovered'])
            ->assertJsonMissingPath('error');

        $temperatures = $this->anthropicTemperatures();
        $this->assertCount(2, $temperatures, 'The unparseable answer should have been retried exactly once.');
        $this->assertSame(0.0, (float) $temperatures[1], 'The retry should drop the temperature to bias towards format compliance.');
    }

    public function test_a_transport_failure_is_not_retried(): void
    {
        $this->fakeAiAgentChatSettings();

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response(['access_token' => 'token-123'], 200),
            'https://devbase.test/v1/apartments*' => Http::response(['data' => []], 200),
            // A 401/429 from Anthropic only gets worse on an immediate second call.
            'https://api.anthropic.com/v1/messages' => Http::response('nope', 500),
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->postJson('/api/v1/ai-agent/chat', ['message' => 'Hello AI'])
            ->assertOk()
            ->assertJson(['error' => 'LLM request failed']);

        $this->assertCount(1, $this->anthropicTemperatures());
    }

    /** The `temperature` of every request that actually reached the Messages API, in order. */
    private function anthropicTemperatures(): array
    {
        $temperatures = [];

        Http::assertSent(function ($request) use (&$temperatures): bool {
            if ($request->url() === 'https://api.anthropic.com/v1/messages') {
                $temperatures[] = data_get($request->data(), 'temperature');
            }

            return true;
        });

        return $temperatures;
    }

    /**
     * Runs $callback with `public/s3d/static/settings.json` written to $contents,
     * then restores whatever was (or wasn't) there before. Real file on a real
     * path on purpose: the point of the code under test is which path it reads.
     */
    private function withSettingsOverride(mixed $contents, callable $callback): void
    {
        $path = public_path('s3d/static/settings.json');
        $existed = is_file($path);
        $previous = $existed ? file_get_contents($path) : null;

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, json_encode($contents, JSON_UNESCAPED_SLASHES));

        try {
            $callback();
        } finally {
            if ($existed) {
                file_put_contents($path, $previous);
            } else {
                @unlink($path);
            }
        }
    }

    private function fakeAiAgentChat(): void
    {
        $this->fakeAiAgentChatSettings();

        Http::fake([
            'https://devbase.test/v1/authentication' => Http::response(['access_token' => 'token-123'], 200),
            'https://devbase.test/v1/apartments*' => Http::response(['data' => []], 200),
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [
                    ['text' => '{"intent":"ask_question","entities":{},"message":"Test answer"}'],
                ],
            ], 200),
        ]);
    }

    /** Settings only — for tests that need to fake the Anthropic call themselves. */
    private function fakeAiAgentChatSettings(): void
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
    }

    /** The `Context:` block as it was actually sent to the LLM, decoded. */
    private function capturedAiAgentContext(): array
    {
        $context = null;

        Http::assertSent(function ($request) use (&$context): bool {
            if ($request->url() === 'https://api.anthropic.com/v1/messages') {
                $text = data_get($request->data(), 'messages.0.content.0.text', '');
                $context = json_decode((string) str($text)->after('Context:'), true);
            }

            return true;
        });

        $this->assertIsArray($context, 'No context message was sent to the LLM.');

        return $context;
    }
}
