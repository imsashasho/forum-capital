<?php

namespace App\Modules\Leads\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Leads\Support\LeadDeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadSubmissionController extends Controller
{
    private const TRACKING_KEYS = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'utm_id',
    ];

    private const FORWARDED_FIELDS = [
        'action' => 60,
        'budget' => 120,
        'broker' => 120,
        'comment' => 5000,
        'mail' => 255,
        'reason' => 40,
        'referer' => 2048,
        'referrer' => 2048,
        'timeline' => 120,
        'url' => 2048,
    ];

    public function store(Request $request, LeadDeliveryService $deliveryService): JsonResponse
    {
        $validated = $request->validate([
            'form' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'string', 'max:120'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $payload = array_merge(
            $this->collectForwardedPayload($request),
            $validated,
        );
        $payload['source'] = $this->resolveSource($request, (string) ($validated['source'] ?? ''));
        $payload['tracking'] = $this->collectTracking($request);
        $payload['ip'] = $request->ip();
        $payload['lang'] = $request->getLocale() ?: app()->getLocale();

        $submission = $deliveryService->submit($payload);
        $isSent = (bool) $submission->is_sent;

        return response()->json([
            'error' => $isSent ? 0 : 1,
            'code_error' => $isSent ? 'send_success' : 'send_fail',
            'ok' => $isSent,
            'id' => $submission->id,
            'is_sent' => $isSent,
            'error_text' => $submission->error_text,
        ]);
    }

    protected function resolveSource(Request $request, string $source): string
    {
        $source = trim($source);

        if ($source !== '') {
            return $source;
        }

        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '') {
            $path = trim((string) parse_url($referer, PHP_URL_PATH), '/');
            if ($path !== '') {
                $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));
                $supportedLocales = app_supported_locales();

                if ($segments !== [] && in_array($segments[0], $supportedLocales, true)) {
                    array_shift($segments);
                }

                if ($segments !== []) {
                    return $segments[0];
                }
            }
        }

        return 'site';
    }

    protected function collectTracking(Request $request): array
    {
        $sources = [
            $request->request->all(),
            $request->query->all(),
            $request->cookies->all(),
            $request->hasSession() ? $request->session()->all() : [],
        ];

        $tracking = [];

        foreach (self::TRACKING_KEYS as $key) {
            $value = $this->firstTrackingValue($sources, $key);

            if ($value !== null) {
                $tracking[$key] = $this->truncate($value, 255);
            }
        }

        return $tracking;
    }

    protected function collectForwardedPayload(Request $request): array
    {
        $payload = [];

        foreach (self::FORWARDED_FIELDS as $field => $maxLength) {
            $value = $request->input($field);

            if (! is_scalar($value)) {
                continue;
            }

            $value = trim((string) $value);

            if ($value === '') {
                continue;
            }

            $payload[$field] = $this->truncate($value, $maxLength);
        }

        return $payload;
    }

    protected function firstTrackingValue(array $sources, string $key): ?string
    {
        $paths = [$key];

        if (str_starts_with($key, 'utm_')) {
            $suffix = substr($key, 4);
            $paths[] = 'utm.' . $suffix;
            $paths[] = 'tracking.' . $key;
        }

        foreach ($sources as $source) {
            foreach ($paths as $path) {
                $value = data_get($source, $path);

                if (is_string($value)) {
                    $value = trim($value);

                    if ($value !== '') {
                        return $value;
                    }
                }
            }
        }

        return null;
    }

    protected function truncate(string $value, int $max): string
    {
        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) : $value;
    }
}
