<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FloorController extends Controller
{
    public function __invoke(Request $request, ThreeDService $service): JsonResponse
    {
        $build = (string) $request->input('build', $request->input('building', ''));
        $section = (string) $request->input('section', '1');
        $floor = (string) $request->input('floor', '1');

        if ($build === '') {
            return response()->json([
                'message' => 'build is required',
            ], 422, [], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        }

        return response()->json(
            $service->getFloor($build, $section, $floor),
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
