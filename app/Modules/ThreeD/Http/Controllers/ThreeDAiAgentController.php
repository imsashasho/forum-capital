<?php

namespace App\Modules\ThreeD\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use App\Modules\ThreeD\Support\ThreeDAiAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ThreeDAiAgentController extends Controller
{
    public function history(Request $request, ThreeDAiAgentService $service): JsonResponse
    {
        if (! Schema::hasTable('three_d_ai_agent_settings')) {
            return response()->json(['history' => []]);
        }

        $settings = ThreeDAiAgentSetting::current();
        if (! $settings->enabled) {
            return response()->json(['history' => []]);
        }

        $history = $request->session()->get('ai_agent_chat_history', []);
        if (! is_array($history)) {
            $history = [];
        }

        $service->ensureContextInHistory($settings, $history);
        $request->session()->put('ai_agent_chat_history', $history);

        return response()->json(['history' => $history]);
    }

    public function chat(Request $request, ThreeDAiAgentService $service): JsonResponse
    {
        if (! Schema::hasTable('three_d_ai_agent_settings')) {
            return response()->json([
                'error' => 'AI Agent module not installed',
                'message' => 'AI assistant is currently unavailable.',
            ], 503);
        }

        $settings = ThreeDAiAgentSetting::current();
        if (! $settings->enabled) {
            return response()->json([
                'error' => 'AI Agent disabled',
                'message' => 'AI assistant is currently disabled.',
            ], 403);
        }

        if (! $settings->hasOperationalApiKey()) {
            return response()->json([
                'error' => 'Missing API key',
                'message' => 'AI assistant API key is missing. Add it in admin settings or set AI_AGENT_API_KEY/ANTHROPIC_API_KEY in environment.',
            ], 503);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'locationContext' => ['nullable'],
        ]);

        $message = trim((string) $data['message']);
        if ($message === '') {
            return response()->json([
                'error' => 'Empty message',
            ], 400);
        }

        $history = $request->session()->get('ai_agent_chat_history', []);
        if (! is_array($history)) {
            $history = [];
        }

        $service->ensureContextInHistory($settings, $history);

        $response = $service->callLlm(
            $settings,
            $message,
            $history,
            $data['locationContext'] ?? null
        );

        if (! isset($response['error'])) {
            $history[] = ['role' => 'user', 'text' => $message];

            $assistantText = isset($response['intent_data'])
                ? json_encode($response['intent_data'], JSON_UNESCAPED_UNICODE)
                : (string) ($response['message'] ?? '');

            $history[] = ['role' => 'assistant', 'text' => $assistantText];

            if (count($history) > 50) {
                $history = array_slice($history, -50);
            }

            $request->session()->put('ai_agent_chat_history', $history);
        }

        return response()->json($response);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget('ai_agent_chat_history');

        return response()->json(['success' => true]);
    }

    public function feedback(Request $request): JsonResponse
    {
        if (! Schema::hasTable('three_d_ai_agent_settings')) {
            return response()->json(['success' => true]);
        }

        $settings = ThreeDAiAgentSetting::current();
        if (! $settings->enabled) {
            return response()->json(['success' => false, 'message' => 'disabled'], 403);
        }

        $data = $request->validate([
            'vote' => ['required', 'integer', 'in:1,-1'],
            'user_message' => ['nullable', 'string', 'max:2000'],
            'bot_message' => ['nullable', 'string', 'max:2000'],
            'intent' => ['nullable', 'string', 'max:120'],
            'page_type' => ['nullable', 'string', 'max:120'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        $analyticsUrl = trim((string) ($settings->analytics_url ?? ''));
        if ($analyticsUrl === '') {
            return response()->json(['success' => true]);
        }

        $payload = [
            'domain' => $request->getHost(),
            'session_id' => hash('sha256', $request->session()->getId() . config('app.key')),
            'vote' => (int) $data['vote'],
            'user_message' => (string) ($data['user_message'] ?? ''),
            'bot_message' => (string) ($data['bot_message'] ?? ''),
            'intent' => (string) ($data['intent'] ?? ''),
            'page_type' => (string) ($data['page_type'] ?? ''),
            'comment' => (string) ($data['comment'] ?? ''),
            'reason' => (string) ($data['reason'] ?? ''),
        ];

        $http = Http::timeout(10)->acceptJson();
        $token = (string) ($settings->analytics_token ?? '');
        if ($token !== '') {
            $http = $http->withToken($token);
        }

        try {
            $response = $http->post($analyticsUrl, $payload);
            if (! $response->successful()) {
                Log::warning('3D AI Agent analytics endpoint returned non-2xx', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('3D AI Agent analytics request failed', [
                'message' => $e->getMessage(),
            ]);
        }

        return response()->json(['success' => true]);
    }
}
