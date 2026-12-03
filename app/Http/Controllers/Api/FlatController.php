<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Http\JsonResponse;

class FlatController extends Controller
{
    public function __invoke(string $id, ThreeDService $service): JsonResponse
    {
        return response()->json(
            $service->getFlat($id),
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
