<?php

namespace App\Modules\Pages\Support\PageBlocks;

use App\Modules\Pages\Models\Page;
use Illuminate\Support\Facades\Log;

class PageBlockRenderService
{
    public function __construct(
        protected PageBlockQueryService $queryService,
    ) {
    }

    /**
     * @return array{blocks: array<int, string>, show_fallback_notice: bool}
     */
    public function render(Page $page, ?string $locale = null, ?array $preparedBlocks = null): array
    {
        $preparedBlocks ??= $this->queryService->forPage($page, $locale);
        $showFallbackNotice = false;
        $rendered = [];

        foreach ($preparedBlocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $viewName = 'pages.blocks.' . ($block['type'] ?? '');
            if (! view()->exists($viewName)) {
                Log::warning('Page block view is missing', [
                    'page_id' => $page->id,
                    'block_id' => $block['id'] ?? null,
                    'type' => $block['type'] ?? null,
                    'view' => $viewName,
                ]);
                continue;
            }

            try {
                $rendered[] = view($viewName, ['block' => $block])->render();
                if (($block['is_fallback'] ?? false) === true) {
                    $showFallbackNotice = true;
                }
            } catch (\Throwable $exception) {
                Log::error('Page block render failed', [
                    'page_id' => $page->id,
                    'block_id' => $block['id'] ?? null,
                    'type' => $block['type'] ?? null,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return [
            'blocks' => $rendered,
            'show_fallback_notice' => $showFallbackNotice,
        ];
    }
}
