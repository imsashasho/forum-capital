<?php

namespace App\Providers;

use App\Modules\Shared\Support\Media\MediaCollections;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Стандартні 3 секунди замалі: редактор встигає відвести очі й не
        // побачити, що саме сталось. Стосується всіх тостерів адмінки.
        Notification::configureUsing(fn (Notification $notification) => $notification->duration(6000));

        View::composer('*', function ($view) {
            if ($this->isAdminRequest()) {
                return;
            }

            $settingsModel = app_settings();
            $settingsData = $settingsModel?->toArray() ?? [];
            $contactsModel = app_contacts();
            $contactsData = $contactsModel?->toArray() ?? [];
            $sharedContacts = $contactsData !== [] ? $contactsData : $settingsData;
            $locale = app()->getLocale();
            $toText = function (mixed $value, string $fallback = '') use ($locale): string {
                $value = $this->normalizeTextValue($value, $locale, $fallback);

                return $value !== '' ? $value : $fallback;
            };

            $page = $view->getData()['page'] ?? null;

            $siteName = $toText(data_get($settingsData, 'site_name.' . $locale), (string) config('app.name'));
            $footerRightsText = $toText(data_get($settingsData, 'footer_rights_text.' . $locale), '');
            $separator = trim((string) data_get($settingsData, 'seo_title_separator', '-')) ?: '-';
            $googleVerification = trim((string) data_get($settingsData, 'google_site_verification', ''));
            $googleMapsApiKey = trim((string) data_get($settingsData, 'google_maps_api_key', ''));
            $officeLatitude = data_get($sharedContacts, 'office_latitude');
            $officeLongitude = data_get($sharedContacts, 'office_longitude');

            $salesMapUrl = $toText(
                data_get($sharedContacts, 'sales_map_url'),
                $toText(data_get($settingsData, 'google_map_url'), '#footer')
            );
            $complexMapUrl = $toText(
                data_get($sharedContacts, 'complex_map_url'),
                $salesMapUrl
            );
            $salesAddress = $toText(data_get($sharedContacts, 'sales_address'));
            $complexAddress = $toText(data_get($sharedContacts, 'complex_address'));

            $defaultPageTitle = $siteName;
            $defaultMetaDescription = $toText(
                data_get($settingsData, 'site_description.' . $locale),
                $toText(data_get($settingsData, 'site_description'), '')
            );
            $defaultCanonical = '';
            $defaultRobots = $toText(data_get($settingsData, 'global_meta_robots'), 'index,follow');

            if (isset($page) && is_object($page)) {
                if (method_exists($page, 'getSeoTitleForLocale')) {
                    $seoTitle = $toText($page->getSeoTitleForLocale($locale), '');
                    $defaultPageTitle = $seoTitle !== '' ? $seoTitle : $defaultPageTitle;
                }

                if (method_exists($page, 'getTitleForLocale')) {
                    $pageTitle = $toText($page->getTitleForLocale($locale), '');
                    $defaultPageTitle = $defaultPageTitle === $siteName && $pageTitle !== ''
                        ? $pageTitle
                        : $defaultPageTitle;
                }

                if (method_exists($page, 'getSeoDescriptionForLocale')) {
                    $defaultMetaDescription = $toText($page->getSeoDescriptionForLocale($locale), $defaultMetaDescription);
                }

                if (method_exists($page, 'getCanonicalForLocale')) {
                    $defaultCanonical = $toText($page->getCanonicalForLocale($locale), '');
                }

                if (method_exists($page, 'getRobotsForLocale')) {
                    $pageRobots = $toText($page->getRobotsForLocale($locale), '');

                    if ($pageRobots !== '') {
                        $defaultRobots = $pageRobots;
                    }
                }
            }

            $view->with([
                'socialLinks' => collect((array) data_get($sharedContacts, 'social_links', []))
                    ->filter(fn ($item): bool => is_array($item) && ! empty($item['url']))
                    ->values(),
                'workScheduleRows' => collect((array) (
                        data_get($sharedContacts, 'work_schedule.' . $locale)
                            ?? data_get($sharedContacts, 'work_schedule.' . app_primary_locale())
                            ?? []
                    ))
                    ->pluck('row_text')
                    ->filter()
                    ->values(),
                'phones' => collect((array) data_get($sharedContacts, 'phones', []))->filter()->values(),
                'emails' => collect((array) data_get($sharedContacts, 'emails', []))->filter()->values(),
                'primaryPhone' => (string) (collect((array) data_get($sharedContacts, 'phones', []))->filter()->first() ?? ''),
                'primaryEmail' => (string) (collect((array) data_get($sharedContacts, 'emails', []))->filter()->first() ?? ''),
                'faviconUrl' => $settingsModel?->getFirstMediaUrl(MediaCollections::SETTINGS_FAVICON),
                'faviconMime' => (string) ($settingsModel?->getFirstMedia(MediaCollections::SETTINGS_FAVICON)?->mime_type ?? ''),
                'logoUrl' => $settingsModel
                    ? ($settingsModel->getMedia('logo')->first()?->getUrl()
                        ?? $settingsModel->getMedia('settings_logo')->first()?->getUrl())
                    : null,
                'salesMapUrl' => $salesMapUrl,
                'complexMapUrl' => $complexMapUrl,
                'salesAddress' => $salesAddress,
                'complexAddress' => $complexAddress,
                'siteName' => $siteName,
                'footerRightsText' => $footerRightsText,
                'seo_title_separator' => $separator,
                'googleVerification' => $googleVerification,
                'googleMapsApiKey' => $googleMapsApiKey,
                'officeLatitude' => $officeLatitude,
                'officeLongitude' => $officeLongitude,
                'defaultPageTitle' => $defaultPageTitle,
                'defaultMetaDescription' => $defaultMetaDescription,
                'defaultCanonical' => $defaultCanonical,
                'defaultRobots' => $defaultRobots,
                'supportedLocales' => app_supported_locales(),
            ]);
        });
    }

    protected function normalizeTextValue(mixed $value, string $locale, string $fallback = ''): string
    {
        if (is_array($value)) {
            $candidates = [
                $value[$locale] ?? null,
                $value[app_primary_locale()] ?? null,
            ];

            foreach ($candidates as $candidate) {
                if (is_scalar($candidate)) {
                    $candidate = trim((string) $candidate);

                    if ($candidate !== '') {
                        return $candidate;
                    }
                }
            }

            foreach ($value as $candidate) {
                if (! is_scalar($candidate)) {
                    continue;
                }

                $candidate = trim((string) $candidate);

                if ($candidate !== '') {
                    return $candidate;
                }
            }

            return $fallback;
        }

        if (! is_scalar($value)) {
            return $fallback;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : $fallback;
    }

    protected function isAdminRequest(): bool
    {
        $path = trim((string) request()->path(), '/');

        return $path === 'admin' || str_starts_with($path, 'admin/');
    }
}
