<?php

namespace App\Modules\ConstructionProgress\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ConstructionProgress\Models\ConstructionProgressEntry;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConstructionProgressPublicController extends Controller
{
    /**
     * Повна деталь одного запису «Хід будівництва».
     *
     * Картка в стрічці на сторінці проєкту вже несе все, що видно без кліку
     * (дата/фото/назва) — це лишається в HTML. Текстова частина (heading,
     * intro, список, outro) сюди не потрапляє наперед: список записів по
     * проєкту з часом тільки росте, і роздувати сторінку повним текстом
     * кожного запису заради одного, який хтось, може, і не відкриє, того не
     * варте. Попап довантажує це по кліку через цей ендпоінт. Той самий
     * принцип, що вже описаний у коментарі projectsMap.js на фронтенді:
     * inline JSON виправданий лише для одного відомого наперед елемента
     * (тому ConstructionPublicController::gallery() і лишається inline-less-
     * suited кейсом сам по собі), а для списку, що росте, — окремий ендпоінт.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $entry = ConstructionProgressEntry::query()
            ->with(['translations', 'construction.translations'])
            ->find($id);

        // Не abort_unless(): це API-ендпоінт, який кличе лише fetch() з
        // попапу — той не проставляє Accept: application/json сам, і без
        // нього Laravel на abort()/404 віддає повну HTML-сторінку помилки
        // замість JSON (перевірено: sibling ConstructionPublicController має
        // той самий abort_unless і ту саму поведінку). Фронтенду це не
        // ламає — там спершу перевіряють res.ok, — але для чистого JSON API
        // відповідь має лишатися JSON завжди, а не залежно від заголовка.
        if (! $entry || ! $this->isVisible($entry, $request)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $locale = app()->getLocale();
        $translation = $entry->translation($locale);

        return response()->json([
            'id' => $entry->id,
            'date' => $entry->entry_date?->format('d.m.Y'),
            'formatted_date' => $entry->entry_date
                ? mb_strtoupper($entry->entry_date->translatedFormat('d F Y'))
                : null,
            'project' => $entry->construction?->translation($locale)?->title,
            'title' => $translation?->title,
            'heading' => $translation?->heading,
            'intro' => $translation?->intro,
            'list_title' => $translation?->list_title,
            'list' => collect($translation?->list ?? [])
                ->pluck('row_text')
                ->filter()
                ->values(),
            'outro' => $translation?->outro,
            // Колекція більше не single_file (запис тепер часто = місяць,
            // не день, і може нести кілька фото) — photos іде масивом усіх
            // прикріплених, image лишається для сумісності зі старими
            // клієнтами як перше фото.
            'photos' => $entry->getMedia(MediaCollections::CONSTRUCTION_PROGRESS_IMAGE)
                ->map(fn ($m) => $m->getUrl())
                ->values(),
            'image' => $entry->getFirstMediaUrl(MediaCollections::CONSTRUCTION_PROGRESS_IMAGE) ?: null,
            'locale' => $locale,
        ]);
    }

    protected function isVisible(ConstructionProgressEntry $entry, Request $request): bool
    {
        if ($entry->status === ContentStatus::Published->value) {
            return $this->constructionIsVisible($entry, $request);
        }

        return $this->canPreviewAsAdmin($request);
    }

    protected function constructionIsVisible(ConstructionProgressEntry $entry, Request $request): bool
    {
        $construction = $entry->construction;

        if (! $construction) {
            return false;
        }

        $isPublished = $construction->status === ContentStatus::Published->value
            || ($construction->status === ContentStatus::Scheduled->value
                && $construction->report_date !== null
                && $construction->report_date->lte(now()->startOfDay()));

        return $isPublished || $this->canPreviewAsAdmin($request);
    }

    /**
     * Той самий патерн прев'ю, що й у ConstructionPublicController — так
     * адмін може відкрити ще неопублікований запис за прямим посиланням з
     * Filament (?preview=1), а звичайний відвідувач на нього не потрапить.
     */
    protected function canPreviewAsAdmin(Request $request): bool
    {
        $user = $request->user();

        return $request->boolean('preview')
            && $user
            && ($user->is_admin || $user->hasRole('admin'));
    }
}
