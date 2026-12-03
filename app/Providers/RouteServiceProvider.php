<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // The AI chat's own limiter, separate from `api` on purpose. Every
        // POST /api/v1/ai-agent/chat is a paid LLM call, while the rest of
        // /api/v1/* (flats, structure, floor, pdf) is cheap and gets hit
        // dozens of times by normal viewer use — sharing one bucket meant a
        // visitor could either burn 60 LLM calls a minute, or get the chat
        // throttled by their own clicking around the 3D viewer.
        //
        // Limited by session AND by IP, because neither alone is enough. Session
        // is the right unit of fairness — a conversation is session-scoped, and
        // several visitors behind one office NAT share an address — but a script
        // that ignores cookies gets a brand new session id on every request and
        // would sail straight through a session-only limit. The IP ceiling is
        // there for exactly that, set high enough not to punish a shared office.
        RateLimiter::for('ai-chat', function (Request $request) {
            $session = $request->hasSession() ? $request->session()->getId() : $request->ip();
            $ip = $request->ip();

            // Always answer in the shape the chat widget already understands
            // ({error, message}), so a throttled request renders as a sentence
            // in the bubble instead of Laravel's HTML error page — which the
            // widget's `res.json()` would choke on.
            $response = static fn (Request $request, array $headers) => response()->json([
                'error' => 'rate_limited',
                'message' => __('three_d.ai_chat.rate_limited'),
            ], 429, $headers);

            return [
                Limit::perMinute(12)->by("ai-chat:session:{$session}")->response($response),
                Limit::perMinute(30)->by("ai-chat:ip-minute:{$ip}")->response($response),
                Limit::perHour(240)->by("ai-chat:ip-hour:{$ip}")->response($response),
            ];
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
