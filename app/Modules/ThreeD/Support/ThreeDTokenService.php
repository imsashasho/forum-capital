<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ThreeDTokenService
{
    public const CACHE_KEY = 'three_d:access_token';
    public const CACHE_EXPIRES_AT_KEY = 'three_d:access_token_expires_at';

    public function getAccessToken(): string
    {
        $token = $this->cachedToken();

        if ($token !== null) {
            return $token;
        }

        return $this->refreshAccessToken()['token'];
    }

    /**
     * @return array{token: ?string, expires_at: ?int, expires_at_label: ?string, expires_in_seconds: ?int, expires_in_label: ?string, is_expired: bool}
     */
    public function getTokenStatus(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        $token = null;
        $expiresAt = null;

        if (is_array($cached)) {
            $token = $this->nullableString($cached['token'] ?? null);
            $expiresAt = isset($cached['expires_at']) && is_numeric($cached['expires_at'])
                ? (int) $cached['expires_at']
                : null;
        } elseif (is_string($cached)) {
            $token = trim($cached) !== '' ? trim($cached) : null;
        }

        if ($expiresAt === null) {
            $cachedExpiresAt = Cache::get(self::CACHE_EXPIRES_AT_KEY);
            if (is_numeric($cachedExpiresAt)) {
                $expiresAt = (int) $cachedExpiresAt;
            }
        }

        $remaining = null;
        $isExpired = false;

        if ($expiresAt !== null) {
            $remaining = max(0, $expiresAt - time());
            $isExpired = $remaining <= 0;
        }

        return [
            'token' => $token,
            'expires_at' => $expiresAt,
            'expires_at_label' => $expiresAt ? now()->setTimestamp($expiresAt)->format('d.m.Y H:i:s') : null,
            'expires_in_seconds' => $remaining,
            'expires_in_label' => $remaining !== null ? $this->formatDuration($remaining) : null,
            'is_expired' => $isExpired,
        ];
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::CACHE_EXPIRES_AT_KEY);
    }

    /**
     * @return array{token: string, expires_at: int}
     */
    public function refreshAccessToken(): array
    {
        $settings = ThreeDSetting::current();

        if (! $settings->api_url || ! $settings->api_key) {
            throw new RuntimeException('3D settings are empty (api_url/api_key).');
        }

        $expiresAt = now()->addMinutes(55);
        $expiresAtTimestamp = $expiresAt->timestamp;

        $url = rtrim($settings->api_url, '/') . '/v1/authentication';

        $response = Http::timeout(20)
            ->acceptJson()
            ->asJson()
            ->post($url, [
                'api_key' => $settings->api_key,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("3D auth failed: {$response->status()} {$response->body()}");
        }

        $json = $response->json();

        if (! is_array($json) || empty($json['access_token'])) {
            throw new RuntimeException('3D auth response missing access_token.');
        }

        $token = (string) $json['access_token'];

        Cache::put(self::CACHE_KEY, [
            'token' => $token,
            'expires_at' => $expiresAtTimestamp,
        ], $expiresAt);
        Cache::put(self::CACHE_EXPIRES_AT_KEY, $expiresAtTimestamp, $expiresAt);

        return [
            'token' => $token,
            'expires_at' => $expiresAtTimestamp,
        ];
    }

    protected function cachedToken(): ?string
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached)) {
            $token = $this->nullableString($cached['token'] ?? null);
            if ($token === null) {
                return null;
            }

            $expiresAt = isset($cached['expires_at']) && is_numeric($cached['expires_at'])
                ? (int) $cached['expires_at']
                : null;

            if ($expiresAt !== null && $expiresAt <= time()) {
                return null;
            }

            return $token;
        }

        if (! is_string($cached)) {
            return null;
        }

        $token = trim($cached);

        return $token !== '' ? $token : null;
    }

    protected function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    protected function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;

        $parts = [];

        if ($hours > 0) {
            $parts[] = $hours . ' год';
        }

        if ($minutes > 0 || $hours > 0) {
            $parts[] = $minutes . ' хв';
        }

        $parts[] = $remainingSeconds . ' с';

        return implode(' ', $parts);
    }
}
