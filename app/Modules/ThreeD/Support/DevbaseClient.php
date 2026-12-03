<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DevbaseClient
{
    private const HTTP_CACHE_VERSION_KEY = 'three_d:http:cache_version';

    public function __construct(
        private readonly ThreeDTokenService $tokenService
    ) {
    }

    public function invalidateHttpCache(): int
    {
        $next = ((int) Cache::get(self::HTTP_CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(self::HTTP_CACHE_VERSION_KEY, $next);

        return $next;
    }

    public function get(string $endpoint, array $query = [], bool $refresh = false): array
    {
        return $this->request('GET', $endpoint, $query, $refresh);
    }

    public function post(string $endpoint, array $payload = [], bool $refresh = false): array
    {
        return $this->request('POST', $endpoint, $payload, $refresh);
    }

    private function request(string $method, string $endpoint, array $data, bool $refresh = false): array
    {
        $settings = ThreeDSetting::current();

        if (! $settings->api_url) {
            throw new RuntimeException('3D api_url is empty.');
        }

        $url = rtrim($settings->api_url, '/') . '/v1/' . ltrim($endpoint, '/');

        $cacheVersion = (int) Cache::get(self::HTTP_CACHE_VERSION_KEY, 1);
        $cacheKey = 'three_d:http:v' . $cacheVersion . ':' . $endpoint . ':' . md5(json_encode($data));

        if ($refresh) {
            Cache::forget($cacheKey);
            $fresh = $this->doRequest($method, $url, $endpoint, $data);
            Cache::put($cacheKey, $fresh, 600);

            return $fresh;
        }

        return Cache::remember($cacheKey, 600, function () use ($method, $url, $endpoint, $data) {
            return $this->doRequest($method, $url, $endpoint, $data);
        });
    }

    private function doRequest(string $method, string $url, string $endpoint, array $data): array
    {
        if ($endpoint !== 'authentication') {
            $data['access_token'] = $this->tokenService->getAccessToken();
        }

        $http = Http::timeout(30)->acceptJson();

        $response = $method === 'GET'
            ? $http->get($url, $data)
            : $http->asJson()->post($url, $data);

        if (in_array($response->status(), [400, 401, 403], true) && $endpoint !== 'authentication') {
            $this->tokenService->forget();
            $data['access_token'] = $this->tokenService->getAccessToken();

            $response = $method === 'GET'
                ? $http->get($url, $data)
                : $http->asJson()->post($url, $data);
        }

        if (! $response->successful()) {
            throw new RuntimeException("3D request failed: {$response->status()} {$response->body()}");
        }

        $json = $response->json();

        return is_array($json) ? $json : ['raw' => $response->body()];
    }
}
