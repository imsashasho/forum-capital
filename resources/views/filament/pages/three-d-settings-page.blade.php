<x-filament-panels::page>
    <div class="mb-4 flex items-center justify-end gap-3">
        <x-filament::button type="button" color="gray" wire:click="testConnection">
            {{ __('admin.three_d.actions.test_connection') }}
        </x-filament::button>
        <x-filament::button type="button" color="gray" wire:click="testCrmForm">
            {{ __('admin.three_d.actions.test_crm_form') }}
        </x-filament::button>
        <x-filament::button type="button" color="success" wire:click="import3D">
            {{ __('admin.three_d.actions.import_3d') }}
        </x-filament::button>
        <x-filament::button type="button" color="gray" wire:click="refreshCache">
            {{ __('admin.three_d.actions.refresh_cache') }}
        </x-filament::button>
        <x-filament::button type="button" color="warning" wire:click="refreshKeys">
            Оновити ключі
        </x-filament::button>
    </div>

    <form wire:submit.prevent="save">
        {{ $this->form }}

        <x-admin-save-bar :label="__('admin.three_d.actions.save')" />

        @if (filled(data_get($tokenStatus, 'token')))
            <div class="mt-6 rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
                <div class="font-semibold text-gray-900">DevBase token</div>
                <div class="mt-2 space-y-1 text-gray-700">
                    <div>
                        <span class="font-medium">Token:</span>
                        <span class="break-all font-mono">{{ $tokenStatus['token'] }}</span>
                    </div>
                    <div>
                        <span class="font-medium">Залишилось:</span>
                        <span>{{ data_get($tokenStatus, 'expires_in_label', 'невідомо') }}</span>
                    </div>
                    <div>
                        <span class="font-medium">Дійсний до:</span>
                        <span>{{ data_get($tokenStatus, 'expires_at_label', 'невідомо') }}</span>
                    </div>
                </div>
            </div>
        @endif

        @if (filled(data_get($lastActionResult, 'title')))
            <div class="mt-6 rounded-lg border border-gray-200 bg-white p-4 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <div class="font-semibold text-gray-900">{{ data_get($lastActionResult, 'title') }}</div>
                    <div class="text-xs text-gray-500">{{ data_get($lastActionResult, 'timestamp') }}</div>
                </div>

                <div class="mt-3 space-y-1 text-gray-700">
                    @foreach ((array) data_get($lastActionResult, 'lines', []) as $line)
                        <div class="break-words">{{ $line }}</div>
                    @endforeach
                </div>
            </div>
        @endif
    </form>
</x-filament-panels::page>
