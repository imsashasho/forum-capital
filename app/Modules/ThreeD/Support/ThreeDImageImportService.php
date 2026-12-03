<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ThreeDImageImportService
{
    public array $stats = [
        'found' => 0,
        'download' => 0,
        'exists' => 0,
        'not_found' => 0,
    ];

    private ThreeDSetting $settings;

    private array $secCache = [];

    public function __construct(
        private readonly DevbaseClient $client
    ) {
    }

    public function run(): array
    {
        set_time_limit(0);
        $this->settings = ThreeDSetting::current();

        Log::info('THREE D IMPORT START', [
            'project_id' => $this->settings->project_id,
        ]);

        $genplan = $this->client->get('genplan', [
            'option' => [
                'project_id' => $this->settings->project_id,
                'type_object' => 'all',
            ],
            'hous_active' => 1,
        ]);

        if (! empty($genplan['img'])) {
            $this->download('/img/projects/' . $this->settings->project_id . '/' . $genplan['img']['name']);
        }

        if (! empty($genplan['dataList'])) {
            foreach ($genplan['dataList'] as $type_build) {
                foreach ($type_build as $build) {
                    for ($f = $build['min_f']; $f <= $build['max_f']; $f++) {
                        $floor = $this->client->get('floor', [
                            'count' => 100,
                            'option' => [
                                'project_id' => $this->settings->project_id,
                                'build' => $build['build'],
                                'floor' => $f,
                            ],
                        ]);

                        if (! empty($floor['img'])) {
                            $this->download($floor['img']);
                        }

                        if (! empty($floor['dataList'])) {
                            foreach ($floor['dataList'] as $item) {
                                if (! empty($item['sec'])) {
                                    $secKey = $item['sec'] . '_' . $f;

                                    if (! isset($this->secCache[$secKey])) {
                                        $this->secCache[$secKey] = true;

                                        $sec = $this->client->get('floor', [
                                            'count' => 100,
                                            'option' => [
                                                'project_id' => $this->settings->project_id,
                                                'build' => $build['build'],
                                                'floor' => $f,
                                                'sec' => $item['sec'],
                                                'type_img' => 'type_sec',
                                            ],
                                        ]);

                                        if (! empty($sec['img_sec_web'])) {
                                            $this->download($sec['img_sec_web']);
                                        }
                                    }
                                }

                                $this->download($item['img_big'] ?? null);

                                $this->download($item['img_custom']['re-planning']['2d'] ?? null);
                                $this->download($item['img_custom']['re-planning']['3d'] ?? null);
                                $this->download($item['img_custom']['with']['2d'] ?? null);
                                $this->download($item['img_custom']['with']['3d'] ?? null);
                                $this->download($item['img_custom']['without']['2d'] ?? null);
                                $this->download($item['img_custom']['without']['3d'] ?? null);

                                if (! empty($item['img_gallery'])) {
                                    $gallery = @unserialize($item['img_gallery']);

                                    if (is_array($gallery)) {
                                        foreach ($gallery as $img) {
                                            $this->download("/img/projects/{$item['project_id']}/{$item['build']}/{$img}");
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        Log::info('THREE D IMPORT FINISHED', $this->stats);

        return $this->stats;
    }

    private function download(?string $path): void
    {
        if (! $path) {
            return;
        }

        $this->stats['found']++;

        $url = rtrim($this->settings->img_url, '/') . $path;
        $filePath = 'devbase/s3d/' . ltrim($path, '/');

        if (Storage::disk('public')->exists($filePath)) {
            $this->stats['exists']++;
            return;
        }

        $response = Http::retry(3, 500, throw: false)
            ->timeout(120)
            ->get($url);

        if (! $response->successful()) {
            $this->stats['not_found']++;
            return;
        }

        Storage::disk('public')->put($filePath, $response->body());
        $this->stats['download']++;
    }
}
