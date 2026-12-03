<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\GalleryLibraryService;
use Illuminate\Http\JsonResponse;

class GalleryController extends Controller
{
    public function __invoke(GalleryLibraryService $gallery): JsonResponse
    {
        $items = $gallery->all();

        $response = array_map(static function (array $item, int $index): array {
            return [
                'id' => $index + 1,
                'date' => $item['last_modified'],
                'slug' => $item['slug'],
                'status' => 'publish',
                'type' => 'attachment',
                'link' => $item['url'],
                'title' => [
                    'rendered' => $item['file_name'],
                ],
                'media_type' => 'image',
                'mime_type' => $item['mime_type'],
                'source_url' => $item['url'],
            ];
        }, $items, array_keys($items));

        return response()->json(
            $response,
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
