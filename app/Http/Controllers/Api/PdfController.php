<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PdfController extends Controller
{
    public function __invoke(Request $request, ThreeDService $service, ?string $id = null): JsonResponse
    {
        $id = $id ?? $request->input('id');

        if (! $id) {
            return response()->json(['error' => 'id is required'], 422);
        }

        $flyby = $request->only([
            'flyby_img',
            'flyby_points',
            'flyby_width',
            'flyby_height',
        ]);

        $lang = $request->input('lang', app()->getLocale());
        $currency = $request->input('currency', 'EUR');
        $measure = $request->input('measure', 'sqft');

        $pdfUrl = $service->downloadPdfToLocal((int) $id, $lang, $currency, $measure, $flyby, true);

        return response()->json(
            ['url' => $pdfUrl],
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
