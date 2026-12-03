<?php

use App\Http\Controllers\Admin\ConstructionExportController;
use App\Http\Controllers\Admin\NewsExportController;
use App\Http\Controllers\Admin\SystemActionController;
use App\Http\Controllers\ImageController;
use App\Modules\Constructions\Http\Controllers\ConstructionPublicController;
use App\Modules\News\Http\Controllers\NewsPublicController;
use App\Modules\Pages\Http\Controllers\PageViewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin', 'throttle:api'])->prefix('admin/tools')->name('admin.tools.')->group(function (): void {
    Route::get('/exports/news.csv', [NewsExportController::class, 'csv'])->name('exports.news.csv');
    Route::get('/exports/news.xlsx', [NewsExportController::class, 'xlsx'])->name('exports.news.xlsx');

    Route::get('/exports/constructions.csv', [ConstructionExportController::class, 'csv'])->name('exports.constructions.csv');
    Route::get('/exports/constructions.xlsx', [ConstructionExportController::class, 'xlsx'])->name('exports.constructions.xlsx');

    Route::post('/sitemap/generate', [SystemActionController::class, 'generateSitemap'])->name('sitemap.generate');
    Route::post('/translations/sync', [SystemActionController::class, 'syncTranslations'])->name('translations.sync');
});

// /favicon.ico браузери й Google запитують напряму, оминаючи <link rel="icon">.
// Віддаємо фавікон з адмінки (Налаштування → Фавікон), а не статичний файл
// у public/, щоб він не розходився з тим, що завантажив редактор. Маршрут
// має стояти до catch-all '/{slug}', інакше той перехопить запит.
Route::get('/favicon.ico', function () {
    $media = app_settings()?->getFirstMedia(\App\Modules\Shared\Support\Media\MediaCollections::SETTINGS_FAVICON);

    abort_unless($media && is_file($media->getPath()), 404);

    return response()->file($media->getPath(), [
        'Content-Type' => $media->mime_type,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('favicon');

$supportedLocales = app_supported_locales();
$localePattern = implode('|', array_map(
    static fn (string $locale): string => preg_quote($locale, '/'),
    $supportedLocales
));

Route::get('/locale/{locale}', function (string $locale, Request $request) {
    $supportedLocales = app_supported_locales();
    abort_unless(in_array($locale, $supportedLocales, true), 404);

    $request->session()->put('locale', $locale);

    $fallbackUrl = public_locale_in_url()
        ? route('pages.home.localized', ['locale' => $locale])
        : route('pages.home');
    $referer = (string) $request->headers->get('referer', '');
    $target = $fallbackUrl;

    if ($referer !== '') {
        $parts = parse_url($referer);
        if (($parts['host'] ?? null) === $request->getHost()) {
            $target = $referer;
        }
    }

    $parts = parse_url($target);
    $scheme = $parts['scheme'] ?? $request->getScheme();
    $host = $parts['host'] ?? $request->getHost();
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    $path = '/' . ltrim((string) ($parts['path'] ?? '/'), '/');
    $segments = array_values(array_filter(explode('/', trim($path, '/')), fn (string $segment): bool => $segment !== ''));

    if ($segments !== [] && in_array($segments[0], $supportedLocales, true)) {
        array_shift($segments);
    }

    if ($segments !== [] && $segments[0] === 'home') {
        array_shift($segments);
    }

    if (public_locale_in_url()) {
        array_unshift($segments, $locale);
    }

    $normalizedPath = '/' . implode('/', $segments);
    if ($normalizedPath === '') {
        $normalizedPath = '/';
    }

    parse_str((string) ($parts['query'] ?? ''), $query);
    unset($query['lang']);

    $queryString = http_build_query($query);
    $redirectUrl = "{$scheme}://{$host}{$port}{$normalizedPath}" . ($queryString !== '' ? ('?' . $queryString) : '');

    return redirect()->to($redirectUrl);
})->name('locale.switch');

Route::prefix('{locale}')
    ->where(['locale' => $localePattern])
    ->group(function (): void {
        Route::get('/news', [NewsPublicController::class, 'index'])->name('news.index.localized');
        Route::get('/news/{slug}', [NewsPublicController::class, 'show'])->name('news.show.localized');

        Route::get('/projects', [ConstructionPublicController::class, 'index'])->name('projects.index.localized');
        Route::get('/projects/{slug}', [ConstructionPublicController::class, 'show'])->name('projects.show.localized');

        Route::get('/', [PageViewController::class, 'show'])->name('pages.home.localized');
        Route::get('/{slug}', [PageViewController::class, 'show'])->name('pages.show.localized');
    });

Route::get('/news', [NewsPublicController::class, 'index'])->name('news.index');
Route::get('/news/{slug}', [NewsPublicController::class, 'show'])->name('news.show');

Route::get('/projects', [ConstructionPublicController::class, 'index'])->name('projects.index');
Route::get('/projects/{slug}', [ConstructionPublicController::class, 'show'])->name('projects.show');

Route::get('/', [PageViewController::class, 'show'])->name('pages.home');
require app_path('Modules/ThreeD/routes/web.php');
Route::get('/{slug}', [PageViewController::class, 'show'])->name('pages.show');

Route::get('/img/{path}', [ImageController::class, 'show'])
    ->where('path', '.*')
    ->name('image.resize');
