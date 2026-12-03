<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ThreeDAiAgentService
{
    public function __construct(
        private readonly ThreeDAiAgentContextBuilder $contextBuilder
    ) {
    }

    public function ensureContextInHistory(ThreeDAiAgentSetting $settings, array &$history): void
    {
        $hasContext = collect($history)->contains(static function (array $item): bool {
            return ($item['role'] ?? null) === 'context';
        });

        if (! $hasContext) {
            $history[] = [
                'role' => 'context',
                'text' => $this->contextBuilder->build($settings),
            ];
        }
    }

    public function callLlm(
        ThreeDAiAgentSetting $settings,
        string $userMessage,
        array $history,
        mixed $locationContext = null
    ): array {
        $apiKey = $settings->resolvedApiKey();
        if ($apiKey === '') {
            return ['error' => 'Missing API key'];
        }

        $systemPrompt = (string) ($settings->system_prompt ?: ThreeDAiAgentSetting::defaultSystemPrompt());

        $messages = [];
        $contextMessage = null;
        $cleanHistory = [];

        foreach ($history as $message) {
            $role = $message['role'] ?? '';
            $text = isset($message['text']) ? (string) $message['text'] : '';

            if ($role === 'context') {
                $contextMessage = $text;
                continue;
            }

            if (($role === 'user' || $role === 'assistant') && $text !== '') {
                $cleanHistory[] = ['role' => $role, 'text' => $text];
            }
        }

        if (! $contextMessage) {
            $contextMessage = $this->contextBuilder->build($settings);
        }

        $messages[] = [
            'role' => 'user',
            'content' => [[
                'type' => 'text',
                'text' => $contextMessage,
                // Context (filter bounds, sitemap, flats) is identical on every turn of a session,
                // so cache it — otherwise it gets re-billed and re-processed on every single message.
                'cache_control' => ['type' => 'ephemeral'],
            ]],
        ];

        $messages[] = [
            'role' => 'assistant',
            'content' => '{"intent":"understood","entities":{},"message":"Context received"}',
        ];

        $recentHistory = array_slice($cleanHistory, -24);
        $lastHistoryIndex = count($recentHistory) - 1;

        foreach ($recentHistory as $index => $message) {
            $role = $message['role'] === 'user' ? 'user' : 'assistant';

            if ($index === $lastHistoryIndex) {
                // Cache everything up to (and including) the last already-answered turn, so a
                // growing conversation only pays for the new user message on each request.
                $messages[] = [
                    'role' => $role,
                    'content' => [[
                        'type' => 'text',
                        'text' => $message['text'],
                        'cache_control' => ['type' => 'ephemeral'],
                    ]],
                ];
                continue;
            }

            $messages[] = [
                'role' => $role,
                'content' => $message['text'],
            ];
        }

        $currentMessage = $userMessage;
        if (! empty($locationContext)) {
            $locationData = is_string($locationContext)
                ? $locationContext
                : json_encode($locationContext, JSON_UNESCAPED_UNICODE);
            $currentMessage .= "\n\n[Current Page Context: {$locationData}]";
        }

        $messages[] = ['role' => 'user', 'content' => $currentMessage];

        $payload = [
            'model' => $settings->model ?: 'claude-sonnet-4-20250514',
            'max_tokens' => 4096,
            'system' => [[
                'type' => 'text',
                'text' => $systemPrompt,
                'cache_control' => ['type' => 'ephemeral'],
            ]],
            'messages' => $messages,
            'temperature' => (float) ($settings->temperature ?? 0.2),
        ];

        $timeout = (int) ($settings->timeout_seconds ?: 20);
        $attempt = $this->requestCompletion($payload, $apiKey, $timeout);

        // A malformed answer is the model slipping on the JSON-only contract,
        // not a broken request — and it is recoverable: the visitor saw an
        // error where one more sample would almost always have worked. Retried
        // once at temperature 0 to bias towards format compliance. Deliberately
        // NOT retried for transport failures: a 401/429 from Anthropic only
        // gets worse on an immediate second call. The retry reuses the same
        // payload prefix, so prompt caching still applies.
        if ($attempt['status'] === 'format') {
            Log::warning('3D AI Agent returned an unparseable answer, retrying once', [
                'error' => $attempt['response']['error'] ?? null,
                'raw' => mb_substr((string) ($attempt['response']['raw'] ?? ''), 0, 500),
            ]);

            $attempt = $this->requestCompletion(
                array_merge($payload, ['temperature' => 0.0]),
                $apiKey,
                $timeout
            );
        }

        if ($attempt['status'] !== 'ok') {
            return $attempt['response'];
        }

        $intentData = $this->normalizeIntentData($attempt['decoded']);
        $legacyResponse = $this->mapIntentToLegacyResponse($intentData);
        $legacyResponse['intent_data'] = $intentData;

        return $legacyResponse;
    }

    /**
     * One call to the Messages API, with the response parsed into the
     * `{intent, entities, message}` contract.
     *
     * Separated from `callLlm()` so the caller can distinguish *why* it failed
     * and retry only the recoverable case:
     *   - `ok`        → `decoded` holds the parsed object
     *   - `transport` → the request itself failed (non-2xx, unusable body)
     *   - `format`    → the request succeeded but the model broke the JSON-only
     *                   contract; worth one more sample
     *
     * @return array{status: string, decoded?: array, response?: array}
     */
    private function requestCompletion(array $payload, string $apiKey, int $timeout): array
    {
        $response = Http::timeout($timeout)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ])
            ->post('https://api.anthropic.com/v1/messages', $payload);

        if (! $response->successful()) {
            Log::warning('3D AI Agent request failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return ['status' => 'transport', 'response' => ['error' => 'LLM request failed']];
        }

        $content = $response->json()['content'][0]['text'] ?? null;
        if (! is_string($content)) {
            return ['status' => 'transport', 'response' => ['error' => 'Invalid LLM response']];
        }

        $content = preg_replace('/^```json\s*/i', '', $content);
        $content = preg_replace('/```$/', '', trim((string) $content));

        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            return [
                'status' => 'format',
                'response' => [
                    'error' => 'Model returned invalid format',
                    'raw' => $content,
                    'message' => 'Internal error processing response. Please try again.',
                ],
            ];
        }

        if (! isset($decoded['intent'], $decoded['entities'], $decoded['message'])) {
            return [
                'status' => 'format',
                'response' => [
                    'error' => 'Invalid response structure',
                    'raw' => $content,
                ],
            ];
        }

        return ['status' => 'ok', 'decoded' => $decoded];
    }

    public function feedback(array $payload, ThreeDAiAgentSetting $settings, string $sessionHash): array
    {
        $analyticsUrl = trim((string) ($settings->analytics_url ?? ''));

        if ($analyticsUrl === '') {
            return ['success' => true];
        }

        $http = Http::timeout(10)->acceptJson();
        $token = trim((string) ($settings->analytics_token ?? ''));
        if ($token !== '') {
            $http = $http->withToken($token);
        }

        $response = $http->post($analyticsUrl, array_merge($payload, [
            'session_id' => $sessionHash,
        ]));

        return [
            'success' => $response->successful(),
            'status' => $response->status(),
        ];
    }

    private function normalizeIntentData(array $decoded): array
    {
        $entities = $decoded['entities'] ?? [];
        if (! is_array($entities)) {
            $entities = [];
        }

        $intent = $decoded['intent'] ?? 'unknown';

        if ($intent === 'interactive_flyby_masterplan') {
            $entities = $this->normalizeFlybyEntities($entities);
        }

        if ($intent === 'interactive_virtual_tour') {
            $entities = $this->normalizeTourEntities($entities);
        }

        return [
            'intent' => $intent,
            'entities' => $entities,
            'message' => $decoded['message'] ?? '',
        ];
    }

    /**
     * Hard enforcement point for the interactive_flyby_masterplan entity
     * contract, independent of prompt wording: only action/flyby_title/
     * side/point_ref ever reach the frontend, regardless of what the model
     * actually sends. Also folds common model mis-namings of flyby_title
     * (title/flybyTitle/flyby_name/flybyName) back onto the real key, so a
     * near-miss still resolves instead of silently doing nothing.
     */
    private function normalizeFlybyEntities(array $entities): array
    {
        $titleAliases = ['title', 'flybyTitle', 'flyby_name', 'flybyName'];

        if (empty($entities['flyby_title'])) {
            foreach ($titleAliases as $alias) {
                if (! empty($entities[$alias])) {
                    $entities['flyby_title'] = $entities[$alias];
                    break;
                }
            }
        }

        return array_intersect_key($entities, array_flip(['action', 'flyby_title', 'side', 'point_ref']));
    }

    /**
     * Same enforcement for interactive_virtual_tour, for the same reason: the
     * frontend resolves a tour by title against the live getToursList() and a
     * scene by title against the mounted tour's own scene list, so the model
     * has no business sending ids, urls or indexes. Near-misses on the two
     * title keys are folded back rather than dropped.
     */
    private function normalizeTourEntities(array $entities): array
    {
        $aliases = [
            'tour_title' => ['tour', 'tourTitle', 'tour_name', 'tourName', 'title'],
            'scene_ref' => ['scene', 'sceneRef', 'scene_title', 'sceneTitle', 'room', 'room_ref'],
        ];

        foreach ($aliases as $key => $candidates) {
            if (! empty($entities[$key])) {
                continue;
            }

            foreach ($candidates as $alias) {
                if (! empty($entities[$alias])) {
                    $entities[$key] = $entities[$alias];
                    break;
                }
            }
        }

        return array_intersect_key($entities, array_flip(['action', 'tour_title', 'scene_ref']));
    }

    private function mapIntentToLegacyResponse(array $intentData): array
    {
        $intent = $intentData['intent'] ?? 'unknown';
        $entities = $intentData['entities'] ?? [];
        $message = $intentData['message'] ?? '';
        $page = $entities['page'] ?? $entities['url'] ?? null;

        $response = [
            'message' => $message,
            'action' => 'none',
            'page' => null,
            'id' => null,
        ];

        switch ($intent) {
            case 'open_page':
                $response['action'] = 'navigate';
                $response['page'] = $page;
                break;

            case 'select_apartment':
                $response['action'] = 'navigate';
                $response['page'] = $page ?: (! empty($entities['id']) ? 'flat' : null);
                $response['id'] = $entities['id'] ?? $entities['apartment_id'] ?? null;
                break;

            case 'contact_request':
                if ($page) {
                    $response['action'] = 'navigate';
                    $response['page'] = $page;
                } else {
                    $response['action'] = 'question';
                }
                break;

            case 'ask_question':
                $response['action'] = ($entities['topic'] ?? '') === 'project'
                    ? 'project_info'
                    : 'question';
                break;

            case 'search_apartment':
                $response['action'] = 'none';
                break;

            default:
                $response['action'] = 'none';
        }

        if (! empty($entities['id']) && ! $response['id']) {
            $response['id'] = $entities['id'];
        }

        if (($entities['id'] ?? null) === 'floor-found' && ! $response['page']) {
            $response['page'] = 'floor-found';
            $response['action'] = 'navigate';
        }

        if (isset($entities['build'])) {
            $response['build'] = $entities['build'];
        }

        if (isset($entities['section'])) {
            $response['section'] = $entities['section'];
        }

        if (isset($entities['floor'])) {
            $response['floor'] = $entities['floor'];
        }

        return $response;
    }
}
