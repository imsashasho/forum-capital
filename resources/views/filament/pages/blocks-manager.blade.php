@php
    use App\Modules\Pages\Support\PageBlocks\PageBlockTypes;

    $record = $getRecord();
    $blocks = $record?->blocks?->sortBy('position')->values() ?? collect();
@endphp

<div class="space-y-4">
    <div class="flex items-center justify-end gap-3">
        <div>
            {{ $getAction('addBlock') }}
        </div>
    </div>

    @if ($blocks->isEmpty())
        <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-4 py-6 text-sm text-gray-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
            {{ __("admin.pages.blocks_empty") }}
        </div>
    @else
        <div class="space-y-3">
            @foreach ($blocks as $block)
                @php
                    $blockLabel = filled($block->label)
                        ? $block->label
                        : (PageBlockTypes::options()[$block->type] ?? $block->type);
                @endphp

                <div class="rounded-2xl border border-gray-200 bg-white shadow-sm ring-1 ring-gray-950/5 dark:border-white/10 dark:bg-white/5 dark:ring-white/10">
                    <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <div class="flex items-center gap-1 text-gray-400 dark:text-gray-500">
                            <span>{{ $getAction('moveBlockUp')(['block' => $block->id]) }}</span>
                            <span>{{ $getAction('moveBlockDown')(['block' => $block->id]) }}</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium text-gray-950 dark:text-white">
                                {{ $blockLabel }}
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                <span>{{ $block->type }}</span>
                                <span>&bull;</span>
                                <span>{{ $block->key ?: '—' }}</span>
                                <span>&bull;</span>
                                <span>{{ __('admin.shared.position') }}: {{ $block->position }}</span>
                                <span>&bull;</span>
                                <span>{{ $block->is_active ? __("admin.pages.block_status_active") : __("admin.pages.block_status_inactive") }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                             <button type="button" wire:click="mountFormComponentAction('data.blocks_manager', 'editBlock', {{ json_encode(['block' => $block->id, 'type' => $block->type]) }})" class="text-sm font-medium text-warning-600 hover:text-warning-500 whitespace-nowrap">
                                 {{ __('admin.shared.edit') }}
                             </button>
                             <button type="button" wire:click="mountFormComponentAction('data.blocks_manager', 'deleteBlock', {{ json_encode(['block' => $block->id]) }})" class="text-sm font-medium text-danger-600 hover:text-danger-500 whitespace-nowrap ml-3">
                                 {{ __('admin.shared.remove') }}
                             </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
