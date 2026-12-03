<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StructureController extends Controller
{
    public function __invoke(Request $request, ThreeDService $service): JsonResponse
    {
        return response()->json(
            $service->getStructure($request->boolean('refresh')),
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
