<?php

namespace App\Modules\ThreeD\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThreeDApiController extends Controller
{
    public function structure(Request $request, ThreeDService $service): JsonResponse
    {
        $data = $request->validate([
            'refresh' => ['nullable', 'boolean'],
        ]);

        return response()->json($service->getStructure((bool) ($data['refresh'] ?? false)));
    }

    public function flats(Request $request, ThreeDService $service): JsonResponse
    {
        $data = $request->validate([
            'refresh' => ['nullable', 'boolean'],
            'lang' => ['nullable', 'string', 'max:10'],
            'currency' => ['nullable', 'string', 'max:8'],
            'token' => ['nullable', 'string', 'max:2048'],
        ]);

        return response()->json($service->getFlats(
            (bool) ($data['refresh'] ?? false),
            isset($data['lang']) ? trim((string) $data['lang']) : null,
            isset($data['currency']) ? trim((string) $data['currency']) : null,
            isset($data['token']) ? trim((string) $data['token']) : null,
        ));
    }

    public function refresh(ThreeDService $service): JsonResponse
    {
        return response()->json($service->refreshAll());
    }
}
