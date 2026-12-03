<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = app_supported_locales();
        $fallbackLocale = app_primary_locale();
        $defaultPublicLocale = (string) app_setting('content_primary_locale', $fallbackLocale);
        $isAdminRoute = $request->is('admin') || $request->is('admin/*');
        $localeInUrlEnabled = public_locale_in_url();

        // favicon: /favicon.ico не має локалі, інакше нижче його редиректне
        // на /uk/favicon.ico, а там уже сторінка 404 замість іконки.
        if ($request->routeIs('locale.switch', 'favicon')) {
            return $next($request);
        }

        if ($isAdminRoute) {
            $locale = app_primary_locale();

            if (! in_array($locale, $supportedLocales, true)) {
                $locale = $fallbackLocale;
            }

            app()->setLocale($locale);
            $request->session()->put('locale', $locale);

            return $next($request);
        }

        if ($request->is('3d') || $request->is('3d/*')) {
            $locale = (string) $request->session()->get('locale', $defaultPublicLocale);
            if (! in_array($locale, $supportedLocales, true)) {
                $locale = $fallbackLocale;
            }

            app()->setLocale($locale);
            $request->session()->put('locale', $locale);

            return $next($request);
        }

        $queryLocale = $request->query('lang');
        $queryLocale = is_string($queryLocale) ? $queryLocale : null;
        $routeLocale = $request->route('locale');
        $routeLocale = is_string($routeLocale) ? $routeLocale : null;

        if ($localeInUrlEnabled) {
            $locale = $routeLocale
                ?? $queryLocale
                ?? $request->session()->get('locale', $defaultPublicLocale);
            $locale = in_array($locale, $supportedLocales, true) ? $locale : $fallbackLocale;

            app()->setLocale($locale);
            $request->session()->put('locale', $locale);

            if (
                $request->isMethod('GET')
                && ! $request->expectsJson()
            ) {
                $normalizedPath = $this->switchLocaleInPath($request, $locale, $supportedLocales);

                if ($normalizedPath !== $request->getRequestUri()) {
                    return redirect()->to($normalizedPath);
                }
            }

            return $next($request);
        }

        $locale = $queryLocale
            ?? $routeLocale
            ?? (string) $request->session()->get('locale', $defaultPublicLocale);
        if (! in_array($locale, $supportedLocales, true)) {
            $locale = $fallbackLocale;
        }

        app()->setLocale($locale);
        $request->session()->put('locale', $locale);

        if (
            ($queryLocale !== null || $routeLocale !== null)
            && $request->isMethod('GET')
            && ! $request->expectsJson()
        ) {
            return redirect()->to($this->switchLocaleInPath($request, null, $supportedLocales));
        }

        return $next($request);
    }

    protected function switchLocaleInPath(Request $request, ?string $targetLocale, array $supportedLocales): string
    {
        $path = '/' . ltrim($request->getPathInfo(), '/');
        $segments = array_values(array_filter(explode('/', trim($path, '/')), fn (string $segment): bool => $segment !== ''));

        if ($segments !== [] && in_array($segments[0], $supportedLocales, true)) {
            array_shift($segments);
        }

        // Normalize legacy /home URLs to the homepage root before adding locale.
        if ($segments !== [] && $segments[0] === 'home') {
            array_shift($segments);
        }

        if ($targetLocale !== null) {
            array_unshift($segments, $targetLocale);
        }

        $normalizedPath = '/' . implode('/', $segments);
        if ($normalizedPath === '') {
            $normalizedPath = '/';
        }

        $query = $request->query();
        unset($query['lang']);
        $queryString = http_build_query($query);

        return $normalizedPath . ($queryString !== '' ? ('?' . $queryString) : '');
    }
}
