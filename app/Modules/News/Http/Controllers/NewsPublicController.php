<?php

namespace App\Modules\News\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\News\Models\News;
use App\Modules\Shared\Enums\ContentStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class NewsPublicController extends Controller
{
    public function index(): View
    {
        $items = News::query()
            ->with('translations', 'construction.translations')
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('published_at')
                            ->where('published_at', '<=', now());
                    });
            })
            ->orderByDesc('published_at')
            ->orderBy('position')
            ->paginate(12);

        return view('news.index', [
            'items' => $items,
        ]);
    }

    public function show(Request $request): View
    {
        $slug = (string) ($request->route('slug') ?? '');

        $news = News::query()
            ->with('translations', 'construction.translations')
            ->where('slug', $slug)
            ->first();

        abort_unless($news, 404);

        $isVisible = $news->status === ContentStatus::Published->value
            || ($news->status === ContentStatus::Scheduled->value
                && $news->published_at !== null
                && $news->published_at->lte(now()));

        abort_unless($isVisible || $this->canPreviewAsAdmin($request), 404);

        $latestItems = News::query()
            ->with('translations', 'construction.translations')
            ->where('id', '!=', $news->id)
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('published_at')
                            ->where('published_at', '<=', now());
                    });
            })
            ->orderByDesc('published_at')
            ->orderBy('position')
            ->take(3)
            ->get();

        return view('news.show', [
            'item' => $news,
            'translation' => $news->translation(app()->getLocale()),
            'latestItems' => $latestItems,
        ]);
    }

    protected function canPreviewAsAdmin(Request $request): bool
    {
        $user = $request->user();

        return $request->boolean('preview')
            && $user
            && ($user->is_admin || $user->hasRole('admin'));
    }
}
