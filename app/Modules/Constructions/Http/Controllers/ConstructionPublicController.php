<?php

namespace App\Modules\Constructions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Constructions\Models\Construction;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Shared\Support\Media\MediaCollections;
use App\Modules\Shared\Enums\ContentStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConstructionPublicController extends Controller
{
    public function index(): View
    {
        $items = Construction::query()
            ->with(['translations', 'media'])
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('report_date')
                            ->where('report_date', '<=', now()->toDateString());
                    });
            })
            ->orderBy('position')
            ->orderByDesc('report_date')
            ->paginate(12);

        return view('projects.index', [
            'items' => $items,
        ]);
    }

    /**
     * Public JSON feed for the projects map (listing page). Locale is taken
     * explicitly from `?locale=` rather than app()->getLocale(): the `api`
     * middleware group carries no session/SetLocale middleware (by design —
     * adding it there would affect every API consumer, including webhooks),
     * so this stays a stateless, cacheable, explicitly-parameterized GET
     * instead of one that silently depends on hidden session state.
     */
    public function mapMarkers(Request $request): JsonResponse
    {
        $locale = $request->query('locale');
        $locale = is_string($locale) && in_array($locale, app_supported_locales(), true)
            ? $locale
            : app_primary_locale();

        $markers = [];

        $contact = Contact::current();

        if ($contact->office_latitude !== null && $contact->office_longitude !== null) {
            $markers[] = [
                'type' => 'office',
                'title' => _t('ui.map.office', 'Офіс', $locale),
                'lat' => (float) $contact->office_latitude,
                'lng' => (float) $contact->office_longitude,
                'href' => '#contacts',
                'image' => $contact->getFirstMediaUrl(MediaCollections::CONTACT_OFFICE_PHOTO) ?: null,
            ];
        }

        $constructions = $this->mapEligibleConstructionsQuery()->get();

        foreach ($constructions as $index => $construction) {
            $translation = $construction->translation($locale);

            $markers[] = [
                'title' => $translation?->title ?? '',
                'side' => $index % 2 === 1 ? 'left' : 'right',
                'lat' => (float) $construction->latitude,
                'lng' => (float) $construction->longitude,
                'image' => $construction->getFirstMediaUrl(MediaCollections::CONSTRUCTION_MAIN),
                'href' => route('projects.show', $construction->slug),
            ];
        }

        return response()->json($markers);
    }

    protected function mapEligibleConstructionsQuery(): Builder
    {
        return Construction::query()
            ->with(['translations', 'media'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('report_date')
                            ->where('report_date', '<=', now()->toDateString());
                    });
            })
            ->orderBy('position');
    }

    public function show(Request $request): View
    {
        $slug = (string) ($request->route('slug') ?? '');

        $construction = Construction::query()
            ->with([
                'translations',
                'media',
                'progressEntries' => fn ($query) => $query->where('status', ContentStatus::Published->value),
                'progressEntries.translations',
                'progressEntries.media',
            ])
            ->where('slug', $slug)
            ->first();

        abort_unless($construction, 404);

        $isVisible = $construction->status === ContentStatus::Published->value
            || ($construction->status === ContentStatus::Scheduled->value
                && $construction->report_date !== null
                && $construction->report_date->lte(now()->startOfDay()));

        abort_unless($isVisible || $this->canPreviewAsAdmin($request), 404);

        $relatedItems = Construction::query()
            ->with(['translations', 'media'])
            ->where('id', '!=', $construction->id)
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('report_date')
                            ->where('report_date', '<=', now()->toDateString());
                    });
            })
            ->orderByDesc('report_date')
            ->get();

        return view('projects.show', [
            'item' => $construction,
            'translation' => $construction->translation(app()->getLocale()),
            'relatedItems' => $relatedItems,
        ]);
    }

    public function month(Request $request): JsonResponse
    {
        $currentLocale = app()->getLocale();
        $monthStart = now()->startOfMonth();

        $items = Construction::query()
            ->with(['translations', 'media'])
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('report_date')
                            ->where('report_date', '<=', now()->toDateString());
                    });
            })
            ->whereYear('report_date', $monthStart->year)
            ->whereMonth('report_date', $monthStart->month)
            ->orderBy('position')
            ->orderByDesc('report_date')
            ->get()
            ->map(fn (Construction $construction): array => $this->formatConstructionPayload($construction, $currentLocale))
            ->values();

        return response()->json([
            'month' => $monthStart->format('Y-m'),
            'month_name' => $monthStart->translatedFormat('F Y'),
            'locale' => $currentLocale,
            'count' => $items->count(),
            'items' => $items,
        ]);
    }

    public function gallery(Request $request, int $id): JsonResponse
    {
        $construction = Construction::query()
            ->with(['translations', 'media'])
            ->find($id);

        abort_unless($construction, 404);

        $isVisible = $construction->status === ContentStatus::Published->value
            || ($construction->status === ContentStatus::Scheduled->value
                && $construction->report_date !== null
                && $construction->report_date->lte(now()->startOfDay()));

        abort_unless($isVisible || $this->canPreviewAsAdmin($request), 404);

        $locale = app()->getLocale();
        $translation = $construction->translation($locale);

        return response()->json([
            'id' => $construction->id,
            'slug' => $construction->slug,
            'status' => $construction->status,
            'position' => $construction->position,
            'report_date' => $construction->report_date?->toDateString(),
            'formatted_date' => $construction->report_date
                ? mb_strtoupper($construction->report_date->translatedFormat('d F Y'))
                : __('ui.progress.date_fallback'),
            'title' => $translation?->title,
            'excerpt' => $translation?->excerpt,
            'seo_title' => $translation?->seo_title,
            'seo_description' => $translation?->seo_description,
            'canonical' => $translation?->canonical,
            'robots' => $translation?->robots,
            'locale' => $locale,
            'main_image_url' => $construction->getFirstMediaUrl(MediaCollections::CONSTRUCTION_MAIN)
                ?: asset('assets/images/progress-default.jpg'),
            'gallery' => $this->galleryLinks($construction),
        ]);
    }

    protected function canPreviewAsAdmin(Request $request): bool
    {
        $user = $request->user();

        return $request->boolean('preview')
            && $user
            && ($user->is_admin || $user->hasRole('admin'));
    }

    protected function formatConstructionPayload(Construction $construction, string $locale): array
    {
        $translation = $construction->translation($locale);
        $mainImageUrl = $construction->getFirstMediaUrl(MediaCollections::CONSTRUCTION_MAIN);

        if ($mainImageUrl === '') {
            $mainImageUrl = asset('assets/images/progress-default.jpg');
        }

        return [
            'id' => $construction->id,
            'slug' => $construction->slug,
            'status' => $construction->status,
            'position' => $construction->position,
            'report_date' => $construction->report_date?->toDateString(),
            'report_month' => $construction->report_date?->format('Y-m'),
            'formatted_date' => $construction->report_date
                ? mb_strtoupper($construction->report_date->translatedFormat('d F Y'))
                : __('ui.progress.date_fallback'),
            'title' => $translation?->title,
            'excerpt' => $translation?->excerpt,
            'seo_title' => $translation?->seo_title,
            'seo_description' => $translation?->seo_description,
            'canonical' => $translation?->canonical,
            'robots' => $translation?->robots,
            'locale' => $locale,
            'main_image_url' => $mainImageUrl,
            'gallery' => $this->galleryLinks($construction),
        ];
    }

    protected function galleryLinks(Construction $construction): array
    {
        return $construction->getMedia(MediaCollections::CONSTRUCTION_GALLERY)
            ->filter(fn ($media): bool => str_starts_with((string) $media->mime_type, 'image/')
                || str_starts_with((string) $media->mime_type, 'video/'))
            ->map(fn ($media): string => $media->getUrl())
            ->values()
            ->all();
    }
}
