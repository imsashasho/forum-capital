<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <div class="space-y-1">
                <div class="text-lg font-semibold">{{ __('admin.three_d.ai.title') }}</div>
                <div class="text-sm text-gray-500">{{ __('admin.three_d.ai.description') }}</div>
            </div>
        </x-filament::section>

        <div class="flex flex-wrap gap-3">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="resetSystemPrompt"
                wire:confirm="{{ __('admin.three_d.ai.reset_prompt_confirm') }}"
                wire:loading.attr="disabled"
                wire:target="resetSystemPrompt"
            >
                {{ __('admin.three_d.ai.reset_prompt') }}
            </x-filament::button>
        </div>

        <form wire:submit.prevent="save">
            {{ $this->form }}

            <x-admin-save-bar :label="__('admin.three_d.actions.save')" />
        </form>
    </div>
</x-filament-panels::page>
