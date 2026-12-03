<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FlatsOldController extends Controller
{
    public function __invoke(Request $request, ThreeDService $service): JsonResponse
    {
        $lang = $request->input('lang', app()->getLocale());
        $currency = $request->input('currency', 'EUR');
        $token = $request->input('token');
        $refresh = (bool) $request->query('refresh', false);

        return response()->json(
            $service->getFlats($refresh, $lang, $currency, $token),
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
