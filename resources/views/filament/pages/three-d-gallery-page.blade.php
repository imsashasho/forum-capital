<x-filament-panels::page>
    <div class="space-y-6">
        <div class="space-y-1">
            <div class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">
                {{ __('admin.three_d.gallery.title') }}
            </div>
            <div class="text-base text-gray-500">
                Upload images by drag-and-drop or by selecting files.
            </div>
        </div>

        <div class="space-y-2 rounded-[30px] border-2 border-dashed border-primary-200 bg-white/70 px-6 py-14 text-center shadow-sm backdrop-blur dark:border-primary-500/30 dark:bg-gray-950/50">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-primary-500/10 text-primary-600 dark:text-primary-300">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
            </div>

            <div class="text-xl font-semibold text-gray-950 dark:text-white">Drop files here</div>
            <div class="text-sm text-gray-500">Supported: JPG, PNG, WEBP, GIF, SVG, AVIF, BMP (up to 10 MB each).</div>

            <div class="mt-4">
                <label class="inline-flex cursor-pointer items-center">
                    <input
                        type="file"
                        multiple
                        accept="image/*"
                        wire:model="uploads"
                        class="hidden"
                    >
                    <span class="rounded-xl bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-500">
                        Choose files
                    </span>
                </label>

                <div class="mt-2 text-xs text-gray-400">
                    {{ __('admin.three_d.gallery.for_3d') }}
                </div>
            </div>

            @error('uploads')
                <p class="text-sm text-danger-600">{{ $message }}</p>
            @enderror
            @error('uploads.0')
                <p class="text-sm text-danger-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="text-sm text-gray-500">
            You can reorder images by dragging cards.
        </div>

        <div
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
            x-data="threeDGallery({
                paths: @js(collect($items)->pluck('path')->values()->all()),
                copiedUrl: null,
                copiedTimer: null
            })"
        >
            @forelse ($items as $item)
                <article
                    wire:key="three-d-gallery-{{ md5($item['path']) }}"
                    draggable="true"
                    @dragstart="startDrag(@js($item['path']))"
                    @dragover.prevent
                    @drop.prevent="dropOn(@js($item['path']))"
                    x-data
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg dark:border-white/10 dark:bg-gray-900"
                >
                    <div class="relative aspect-[4/3] bg-gray-100 dark:bg-gray-950">
                        <img src="{{ $item['url'] }}" alt="{{ $item['file_name'] }}" class="h-full w-full object-cover">
                    </div>

                    <div class="space-y-3 p-3">
                        <div class="truncate text-sm text-primary-700 dark:text-primary-300" title="{{ $item['file_name'] }}">
                            {{ $item['file_name'] }}
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div class="space-y-1">
                                <button
                                    type="button"
                                    class="inline-flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition hover:border-gray-400 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-white/5"
                                    @click="copyUrl(@js($item['url']))"
                                >
                                    Copy URL
                                </button>
                                <div
                                    class="text-center text-[11px] font-medium text-emerald-600"
                                    x-show="copiedUrl === @js($item['url'])"
                                    x-transition.opacity
                                >
                                    URL скопійовано
                                </div>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center justify-center rounded-lg border border-danger-300 bg-white px-3 py-2 text-xs font-medium text-danger-600 transition hover:bg-danger-50 dark:border-danger-500/30 dark:bg-gray-950 dark:hover:bg-danger-500/10"
                                @click="$wire.deleteImage(@js($item['path']))"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center text-sm text-gray-500 dark:border-white/10 dark:bg-gray-950">
                    {{ __('admin.three_d.gallery.empty') }}
                </div>
            @endforelse
        </div>
    </div>

    <script>
        function threeDGallery(config) {
            return {
                ...config,
                draggedPath: null,
                startDrag(path) {
                    this.draggedPath = path;
                },
                dropOn(targetPath) {
                    if (!this.draggedPath || this.draggedPath === targetPath) {
                        return;
                    }

                    const next = [...this.paths];
                    const fromIndex = next.indexOf(this.draggedPath);
                    const toIndex = next.indexOf(targetPath);

                    if (fromIndex === -1 || toIndex === -1) {
                        return;
                    }

                    next.splice(fromIndex, 1);
                    next.splice(toIndex, 0, this.draggedPath);

                    this.paths = next;
                    this.$wire.reorderGallery(next);
                    this.draggedPath = null;
                },
                async copyUrl(url) {
                    try {
                        await navigator.clipboard.writeText(url);
                        this.copiedUrl = url;
                        clearTimeout(this.copiedTimer);
                        this.copiedTimer = setTimeout(() => {
                            if (this.copiedUrl === url) {
                                this.copiedUrl = null;
                            }
                        }, 1800);
                    } catch (error) {
                        this.copiedUrl = url;
                    }
                }
            };
        }
    </script>
</x-filament-panels::page>
