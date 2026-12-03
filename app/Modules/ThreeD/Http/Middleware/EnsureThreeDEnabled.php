<?php

namespace App\Modules\ThreeD\Http\Middleware;

use App\Modules\ThreeD\Models\ThreeDSetting;
use Closure;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureThreeDEnabled
{
    public function handle($request, Closure $next): mixed
    {
        try {
            if (! Schema::hasTable((new ThreeDSetting())->getTable())) {
                abort(Response::HTTP_NOT_FOUND);
            }

            if (! ThreeDSetting::current()->enabled) {
                abort(Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
