<x-filament-panels::page>
    <div class="mb-4 flex flex-wrap items-center justify-end gap-3">
        <span class="text-sm text-gray-500">
            {{ __('admin.settings.labels.sitemap') }}: {{ $this->sitemapGeneratedAtLabel }}
        </span>
        <x-filament::button type="button" color="gray" wire:click="generateSitemap">
            {{ __('admin.settings.actions.generate_sitemap') }}
        </x-filament::button>
        <x-filament::button type="button" color="warning" wire:click="fixImagePaths" wire:loading.attr="disabled" wire:target="fixImagePaths">
            {{ __('admin.settings.actions.fix_image_paths') }}
        </x-filament::button>
    </div>

    <form wire:submit="save">
        {{ $this->form }}

        <x-admin-save-bar :label="__('admin.settings.actions.save')" />
    </form>
</x-filament-panels::page>
