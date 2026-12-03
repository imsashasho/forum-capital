<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrokerEventTriggerController extends Controller
{
    public function __invoke(Request $request, ThreeDService $service): JsonResponse
    {
        $data = $request->validate([
            'token' => ['nullable', 'string', 'max:2048'],
            'apartment_id' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(
            $service->brokerEventTrigger(
                $data['token'] ?? null,
                $data['apartment_id'] ?? null,
            ),
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
