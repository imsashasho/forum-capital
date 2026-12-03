<x-filament-panels::page>
    <form wire:submit.prevent="save">
        {{ $this->form }}

        <x-admin-save-bar :label="__('admin.contacts.save')" />
    </form>
</x-filament-panels::page>
