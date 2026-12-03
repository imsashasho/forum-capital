<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ThreeDService
{
    private const SERVICE_CACHE_VERSION_KEY = 'three_d:service:cache_version';

    public function __construct(
        private readonly DevbaseClient $client
    ) {
    }

    public function invalidateServiceCache(): int
    {
        $next = ((int) Cache::get(self::SERVICE_CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(self::SERVICE_CACHE_VERSION_KEY, $next);

        return $next;
    }

    public function getStructure(bool $refresh = false): array
    {
        $settings = ThreeDSetting::current();
        $cacheVersion = (int) Cache::get(self::SERVICE_CACHE_VERSION_KEY, 1);
        $cacheKey = "three_d:structure:v{$cacheVersion}:{$settings->project_id}";

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($settings, $refresh) {
            $assetsUrl = rtrim(asset('storage/devbase/svg3d'), '/') . '/';

            $response = $this->client->get('markup3d', [
                'project_id' => $settings->project_id,
                'assets' => $assetsUrl,
                'upload_files' => true,
            ], $refresh);

            $data = $response['data'] ?? $response;
            $uploadFiles = is_array($data) ? ($data['uploadFiles'] ?? []) : [];

            $this->syncSvgFiles(is_array($uploadFiles) ? $uploadFiles : []);

            return [
                'structure' => is_array($data) ? ($data['structure'] ?? null) : null,
                'linksSvg' => is_array($data) ? ($data['linksSvg'] ?? null) : null,
            ];
        });
    }

    private function syncSvgFiles(array $uploadFiles): void
    {
        if ($uploadFiles === []) {
            return;
        }

        $disk = Storage::disk('public');
        $dir = 'devbase/svg3d';

        $needsRewrite = false;
        foreach ($uploadFiles as $file) {
            $title = $file['title'] ?? null;

            if (! is_string($title) || $title === '') {
                continue;
            }

            if (! $disk->exists($dir . '/' . $title)) {
                $needsRewrite = true;
                break;
            }
        }

        if (! $needsRewrite) {
            return;
        }

        if ($disk->exists($dir)) {
            $disk->deleteDirectory($dir);
        }

        $disk->makeDirectory($dir);

        foreach ($uploadFiles as $file) {
            $title = $file['title'] ?? null;
            $content = $file['file'] ?? null;

            if (! is_string($title) || $title === '' || ! is_string($content) || $content === '') {
                continue;
            }

            $disk->put($dir . '/' . $title, $content);
        }
    }

    public function getFlats(
        bool $refresh = false,
        ?string $lang = null,
        ?string $currency = null,
        ?string $token = null
    ): array {
        $settings = ThreeDSetting::current();
        $cacheVersion = (int) Cache::get(self::SERVICE_CACHE_VERSION_KEY, 1);

        $lang = strtolower((string) ($lang ?: app()->getLocale()));
        if ($lang === 'uk') {
            $lang = 'ua';
        }

        $currency = strtoupper((string) ($currency ?: 'UAH'));
        $tokenHash = $token ? md5($token) : 'no-token';
        $cacheKey = "three_d:flats:v{$cacheVersion}:{$settings->project_id}:{$lang}:{$currency}:{$tokenHash}";

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($settings, $lang, $currency, $refresh, $token) {
            $query = [
                'lang' => $lang,
                'currency' => $currency,
                'option' => [
                    'project_id' => $settings->project_id,
                ],
            ];

            if ($token !== null && $token !== '') {
                $query['token'] = $token;
            }

            $response = $this->client->get('apartments', $query, $refresh);
            $payload = $response['data'] ?? $response;

            $list = [];
            if (is_array($payload) && isset($payload['data']) && is_array($payload['data'])) {
                $list = $payload['data'];
            } elseif (is_array($payload) && array_is_list($payload)) {
                $list = $payload;
            } elseif (is_array($payload) && isset($payload[0]) && is_array($payload[0])) {
                $list = $payload;
            }

            $priceShowConfirmed = (bool) ($payload['token_valid'] ?? false);
            $userData = is_array($payload['users'] ?? null) ? $payload['users'] : null;
            if (is_array($userData)) {
                unset($userData['user_id']);
            }

            $currencySymbolMap = [
                'UAH' => '₴',
                'USD' => '$',
                'EUR' => '€',
                'GEL' => '₾',
            ];
            $currencySymbol = $currencySymbolMap[$currency] ?? $currency;
            $result = [];

            foreach ($list as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $buildId = $item['build'] ?? 1;
                $currentLocalBaseUrl = asset("storage/devbase/s3d/img/projects/{$settings->project_id}/{$buildId}/");

                $rawImg = $item['img_big'] ?? $item['img'] ?? null;
                if ($rawImg) {
                    $cleanRawImg = parse_url((string) $rawImg, PHP_URL_PATH);

                    if (is_string($cleanRawImg) && str_contains($cleanRawImg, 'img/projects')) {
                        $imgBig = asset("storage/devbase/s3d/" . ltrim($cleanRawImg, '/'));
                    } else {
                        $imgBig = $this->resolveFlatImage($currentLocalBaseUrl, $cleanRawImg);
                    }
                } else {
                    $imgBig = null;
                }

                $imgSmall = $imgBig;
                $type = $item['type'] ?? null;
                $shortType = $this->extractShortType($type);
                $rooms = $item['rooms'] ?? null;
                $roomsFirst = is_array($rooms) ? ($rooms[0] ?? null) : $rooms;

                $customProperties = is_array($item['custom_properties'] ?? null) ? $item['custom_properties'] : [];
                $title = $customProperties[8]['value']['value'] ?? null;
                $subtitle = $customProperties[9]['value']['value'] ?? null;
                $descriptionVilla = $customProperties[10]['value']['value'] ?? null;

                $parkingSpots = null;
                $baths = null;
                foreach ($customProperties as $property) {
                    $crmPropertyId = (string) ($property['value']['crm_properties_id'] ?? '');
                    if ($crmPropertyId === '59') {
                        $parkingSpots = $property['value']['value'] ?? null;
                        $baths = $property['value']['value'] ?? null;
                    }
                }

                $gallery = $this->extractGallery($item['img_gallery'] ?? null, $settings->project_id);
                $images = $this->normalizeCustomImages($item['img_custom'] ?? null, $currentLocalBaseUrl);
                $sortsKey = $this->detectSortsKey($item);

                $price = $this->toNumber($item['price'] ?? null);
                $priceM2 = str_replace(' ', '', (string) ($item['price_m2'] ?? ''));
                $_priceM2 = $this->toFloat($priceM2);

                $flatLevelsPhoto = [];
                if ($imgBig) {
                    $flatLevelsPhoto[1] = ['without' => $imgBig];
                    if (! empty($item['custom_field_img_1'])) {
                        $levelImage = $this->normalizeProjectRelativePath((string) $item['custom_field_img_1'], $settings->project_id);
                        $cleanLevelImage = parse_url($levelImage, PHP_URL_PATH);

                        if (is_string($cleanLevelImage) && str_contains($cleanLevelImage, 'img/projects')) {
                            $flatLevelsPhoto[2] = [
                                'without' => asset("storage/devbase/s3d/" . ltrim($cleanLevelImage, '/')),
                            ];
                        } else {
                            $flatLevelsPhoto[2] = [
                                'without' => rtrim($currentLocalBaseUrl, '/') . '/' . ltrim((string) $cleanLevelImage, '/'),
                            ];
                        }
                    }
                }

                $result[] = [
                    'id' => $item['id'] ?? null,
                    '3d_tour_v3' => $item['custom_field_5'] ?? null,
                    '3d_tour' => $item['custom_field_5'] ?? null,
                    'adress' => '2557 NE 190th St, Miami, FL 33180',
                    'build' => $item['build'] ?? null,
                    'build_name' => $item['build'] ?? null,
                    'baths' => $baths,
                    'section' => $item['sec'] ?? null,
                    'sec_name' => $item['sec_name'] ?? null,
                    'sec_id' => $item['sec'] ?? null,
                    'floor' => $item['floor'] ?? null,
                    'floor_image_url' => $item['floor_image_url'] ?? null,
                    'rooms' => $rooms,
                    '_rooms' => $roomsFirst,
                    'type' => $shortType,
                    '_type' => $shortType,
                    'currency' => ['currency' => $currency],
                    'currencySymbol' => $currencySymbol,
                    'number' => $item['number'] ?? null,
                    'sale' => $item['sale'] ?? null,
                    'img' => $item['img'] ?? null,
                    'compas' => $item['compas'] ?? null,
                    'visible' => $item['visible'] ?? null,
                    'area' => ! empty($item['all_room']) ? (float) $item['all_room'] : null,
                    '_area' => $item['all_room'] ?? null,
                    'exterior_area' => $item['custom_field_19'] ?? null,
                    'life_room' => $item['life_room'] ?? null,
                    'price' => $price,
                    'price_m2' => $priceM2,
                    '_price_m2' => $_priceM2,
                    'lang' => $lang,
                    '_price' => $price,
                    'level' => ! empty($item['custom_field_img_1']) ? 2 : ($item['level'] ?? null),
                    'type_object' => $shortType,
                    'properties' => $item['properties'] ?? null,
                    'customProperties' => $customProperties,
                    'img_big' => $imgBig,
                    'img_small' => $imgSmall,
                    'images' => $images,
                    'option' => [],
                    'sorts' => $item[$sortsKey] ?? null,
                    'action_price' => $item['custom_field_13'] ?? null,
                    'status' => $item['custom_field_10'] ?? null,
                    'timer' => $item['custom_field_11'] ?? null,
                    'view_from_window' => $item['custom_field_12'] ?? null,
                    'full_type' => $type,
                    'gallery' => $gallery,
                    'price_history' => null,
                    'flat_levels_photo' => $flatLevelsPhoto,
                    'title' => $title,
                    'description' => $item['custom_field_18'] ?? $descriptionVilla,
                    'subtitle' => $subtitle,
                    'project_image' => null,
                    'project_image_detailed' => null,
                    'discount' => 10,
                    'bedrooms' => 3,
                    'garages' => 4,
                    'pool' => 5,
                    'parking_spots' => $parkingSpots,
                    'bathrooms' => $parkingSpots,
                    'price_show_confirmed' => $priceShowConfirmed,
                    'user' => $userData,
                ];
            }

            return $this->utf8($result);
        });
    }

    public function getFlat(mixed $id): mixed
    {
        $data = $this->client->get('apartments', [
            'id' => $id,
        ]);

        $payload = $data['data'] ?? $data;

        if (is_array($payload) && isset($payload['data'][0])) {
            return $payload['data'][0];
        }

        if (is_array($payload) && isset($payload[0])) {
            return $payload[0];
        }

        return null;
    }

    public function downloadPdfToLocal(
        int $id,
        string $lang,
        string $currency,
        string $measure = 'sqft',
        array $flyby = [],
        bool $forceRefresh = false
    ): string {
        $path = "devbase/pdf/{$id}.pdf";
        $disk = Storage::disk('public');

        if (! $forceRefresh && $disk->exists($path)) {
            return $disk->url($path);
        }

        $settings = ThreeDSetting::current();

        $query = [
            'template' => 'pdf-site-new',
            'manager' => (int) ($settings->manager_id ?? 1),
            'measure' => $measure,
            'lang' => $lang,
            'id' => $id,
            'currency' => $currency,
        ];

        foreach (['flyby_img', 'flyby_points', 'flyby_width', 'flyby_height'] as $key) {
            if (! empty($flyby[$key])) {
                $query[$key] = $flyby[$key];
            }
        }

        $res = $this->client->get('pdf-new', $query, $forceRefresh);
        $url = $res['data'] ?? null;

        if (! $url) {
            throw new RuntimeException('3D PDF URL not found');
        }

        $response = Http::withHeaders([
            'Cache-Control' => 'no-cache',
            'Pragma' => 'no-cache',
        ])->timeout(60)->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('PDF download failed with status: ' . $response->status());
        }

        $contents = $response->body();
        if ($contents === '') {
            throw new RuntimeException('PDF download returned empty body');
        }

        if (! $disk->put($path, $contents)) {
            throw new RuntimeException('Failed to store PDF to local storage');
        }

        return $forceRefresh ? $this->storageUrlWithVersion($path) : $disk->url($path);
    }

    public function getFloor(?string $build = '', ?string $section = '1', ?string $floor = '1'): array
    {
        $build = (string) $build;
        $section = (string) $section;
        $floor = (string) $floor;

        $cacheVersion = (int) Cache::get(self::SERVICE_CACHE_VERSION_KEY, 1);
        $cacheKey = "three_d:floor:v{$cacheVersion}:{$build}:{$section}:{$floor}";

        return Cache::remember($cacheKey, 3600, function () use ($build, $section, $floor) {
            $settings = ThreeDSetting::current();

            $option = [
                'project_id' => $settings->project_id,
                'build' => $build,
                'floor' => $floor,
                'type_img' => 'img_sec',
            ];

            if ($section !== '') {
                $option['sec'] = $section;
            }

            $data = $this->client->get('floor', [
                'count' => 300,
                'option' => $option,
            ]);

            $payload = is_array($data['data'] ?? null) ? $data['data'] : $data;
            $result = [
                'flatsIds' => [],
                'cords' => [],
            ];

            foreach (($payload['dataList'] ?? []) as $item) {
                $result['flatsIds'][] = $item['id'];
                if (! empty($item['sorts_sec'])) {
                    $result['cords'][$item['id']] = $item['sorts_sec'];
                }
            }

            $img = $payload['img_sec_web'] ?? null;

            if (! $img) {
                $result['url'] = null;
                $result['size'] = null;
            } else {
                $result['url'] = rtrim($settings->img_url, '/') . '/' . ltrim($img, '/');
                $result['size'] = $this->resolveFloorImageSize($settings->img_url, $img)
                    ?? [1920, 1080, 3, 'width="1920" height="1080"'];
            }

            return $result;
        });
    }

    public function brokerEventTrigger(?string $token = null, ?string $apartmentId = null): array
    {
        $payload = [
            'token' => $token !== null ? trim($token) : null,
            'apartment_id' => $apartmentId !== null ? trim((string) $apartmentId) : null,
        ];

        return $this->client->post('broker-event-trigger', array_filter($payload, static function ($value) {
            return $value !== null && $value !== '';
        }));
    }

    public function refreshAll(): array
    {
        return [
            'service_cache_version' => $this->invalidateServiceCache(),
            'http_cache_version' => $this->client->invalidateHttpCache(),
        ];
    }

    /**
     * Refresh everything that depends on DevBase plus the auth token itself.
     *
     * @return array{service_cache_version: int, http_cache_version: int, token: array{token: string, expires_at: int}}
     */
    public function refreshKeys(): array
    {
        $tokenService = app(ThreeDTokenService::class);

        $tokenService->forget();

        return [
            'service_cache_version' => $this->invalidateServiceCache(),
            'http_cache_version' => $this->client->invalidateHttpCache(),
            'token' => $tokenService->refreshAccessToken(),
        ];
    }

    private function storageUrlWithVersion(string $path): string
    {
        $disk = Storage::disk('public');
        $url = $disk->url($path);

        try {
            $ts = $disk->lastModified($path);
        } catch (\Throwable) {
            $ts = null;
        }

        if (! $ts) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . 'v=' . $ts;
    }

    private function getSortsKey(): string
    {
        return 'sorts_sec';
    }

    private function detectSortsKey(array $item): string
    {
        $candidates = ['sorts_sec', 'sorts', 'sorts_build', 'sorts_floor'];

        foreach ($candidates as $candidate) {
            if (array_key_exists($candidate, $item)) {
                return $candidate;
            }
        }

        return $this->getSortsKey();
    }

    private function extractShortType(mixed $type): ?string
    {
        if (is_array($type)) {
            return isset($type[0]) ? (string) $type[0] : null;
        }

        if (is_string($type) && $type !== '') {
            $parts = explode('-', $type);

            return (string) ($parts[0] ?? null);
        }

        return null;
    }

    private function resolveFlatImage(string $localBaseUrl, mixed $image): ?string
    {
        $imageName = is_string($image) ? trim($image) : '';
        if ($imageName === '' || str_contains($imageName, 'default.png')) {
            return null;
        }

        if (preg_match('#^https?://#i', $imageName)) {
            return $imageName;
        }

        $normalized = $this->normalizeProjectRelativePath($imageName);

        return rtrim($localBaseUrl, '/') . '/' . ltrim($normalized, '/');
    }

    private function normalizeCustomImages(mixed $images, string $localBaseUrl): mixed
    {
        if (! is_array($images)) {
            return $images;
        }

        foreach ($images as $groupKey => $groupValue) {
            if (! is_array($groupValue)) {
                continue;
            }

            foreach ($groupValue as $imageKey => $imageValue) {
                if (! is_string($imageValue) || $imageValue === '') {
                    continue;
                }

                if (preg_match('#^https?://#i', $imageValue)) {
                    $images[$groupKey][$imageKey] = $imageValue;
                    continue;
                }

                $normalized = $this->normalizeProjectRelativePath($imageValue);
                $images[$groupKey][$imageKey] = rtrim($localBaseUrl, '/') . '/' . ltrim($normalized, '/');
            }
        }

        return $images;
    }

    private function extractGallery(mixed $rawGallery, int $projectId): ?array
    {
        if (empty($rawGallery)) {
            return null;
        }

        $items = @unserialize((string) $rawGallery);
        if (! is_array($items)) {
            $decoded = json_decode((string) $rawGallery, true);
            $items = is_array($decoded) ? $decoded : [];
        }

        if ($items === []) {
            return null;
        }

        $base = rtrim(asset("storage/devbase/s3d/img/projects/{$projectId}/1/"), '/') . '/';
        $gallery = [];

        foreach ($items as $item) {
            if (! is_string($item) || $item === '') {
                continue;
            }

            if (preg_match('#^https?://#i', $item)) {
                $gallery[] = $item;
                continue;
            }

            $normalized = $this->normalizeProjectRelativePath($item, $projectId);
            $gallery[] = $base . ltrim($normalized, '/');
        }

        if ($gallery === []) {
            return null;
        }

        foreach ($gallery as $index => $url) {
            $lower = strtolower($url);
            if (str_contains($lower, 'flat_livingroom') || str_contains($lower, 'image_11-1763400687')) {
                $first = $gallery[$index];
                unset($gallery[$index]);
                array_unshift($gallery, $first);
                break;
            }
        }

        return array_values($gallery);
    }

    private function toNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = preg_replace('/[^\d\.\-]/', '', str_replace(' ', '', (string) $value));
        if ($normalized === '' || ! is_numeric($normalized)) {
            return null;
        }

        return (float) $normalized;
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = str_replace(' ', '', (string) $value);
        if (! is_numeric($normalized)) {
            return null;
        }

        return (float) $normalized;
    }

    private function normalizeProjectRelativePath(string $path, ?int $projectId = null): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = preg_replace('#^/+?#', '', $path);

        $patterns = [
            '#^storage/devbase/s3d/img/projects/\d+/1/#i',
            '#^img/projects/\d+/1/#i',
        ];

        foreach ($patterns as $pattern) {
            $path = preg_replace($pattern, '', $path);
        }

        if ($projectId !== null) {
            $projectPattern = '#^(storage/devbase/s3d/)?img/projects/' . preg_quote((string) $projectId, '#') . '/1/#i';
            $path = preg_replace($projectPattern, '', $path);
        }

        return ltrim((string) $path, '/');
    }

    private function utf8(mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->utf8($v);
            }

            return $value;
        }

        if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
            return mb_convert_encoding($value, 'UTF-8', 'UTF-8, Windows-1251, ISO-8859-1');
        }

        return $value;
    }

    private function resolveFloorImageSize(string $baseUrl, string $img): ?array
    {
        $relativePath = ltrim($img, '/');
        $disk = Storage::disk('public');
        $localPath = "devbase/s3d/{$relativePath}";

        $source = $disk->exists($localPath)
            ? $disk->path($localPath)
            : rtrim($baseUrl, '/') . '/' . $relativePath;

        $size = @getimagesize($source);

        return is_array($size) ? $size : null;
    }
}
