<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <div class="grid gap-4 lg:grid-cols-12">
                <div class="lg:col-span-3">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="group">
                            @foreach ($this->groups as $group)
                                <option value="{{ $group }}">{{ $group }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div class="lg:col-span-4">
                    <x-filament::input.wrapper>
                        <x-filament::input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="{{ __('admin.translations.search_placeholder') }}"
                        />
                    </x-filament::input.wrapper>
                </div>

                <div class="lg:col-span-2">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="perPage">
                            <option value="10">{{ __('admin.translations.per_page', ['count' => 10]) }}</option>
                            <option value="15">{{ __('admin.translations.per_page', ['count' => 15]) }}</option>
                            <option value="25">{{ __('admin.translations.per_page', ['count' => 25]) }}</option>
                            <option value="50">{{ __('admin.translations.per_page', ['count' => 50]) }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div class="lg:col-span-3 flex justify-end gap-2">
                    <x-filament::button wire:click="openCreateEditor">
                        {{ __('admin.translations.create_key') }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="px-3 py-2 text-left font-medium">{{ __('admin.translations.group') }}</th>
                            <th class="px-3 py-2 text-left font-medium">{{ __('admin.translations.key') }}</th>
                            @foreach ($this->locales as $locale)
                                <th class="px-3 py-2 text-left font-medium">{{ strtoupper($locale) }}</th>
                            @endforeach
                            <th class="px-3 py-2 text-right font-medium">{{ __('admin.translations.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->rows as $row)
                            <tr wire:key="translation-row-{{ md5($row['group'] . ':' . $row['key']) }}" class="border-b border-gray-100 align-top dark:border-white/5">
                                <td class="px-3 py-2">{{ $row['group'] }}</td>
                                <td class="px-3 py-2 font-medium">{{ $row['key'] }}</td>
                                @foreach ($this->locales as $locale)
                                    <td class="px-3 py-2">
                                        <div class="max-w-md truncate" title="{{ $row[$locale] }}">
                                            {{ $row[$locale] }}
                                        </div>
                                    </td>
                                @endforeach
                                <td class="px-3 py-2 text-right">
                                    <div class="inline-flex gap-2">
                                        <x-filament::button size="xs" color="gray" wire:click="openEditEditor('{{ $row['key'] }}')">
                                            {{ __('admin.translations.edit') }}
                                        </x-filament::button>
                                        <x-filament::button
                                            size="xs"
                                            color="danger"
                                            wire:click="deleteKey('{{ $row['key'] }}')"
                                            wire:confirm="{{ __('admin.translations.confirm_delete_key') }}"
                                        >
                                            {{ __('admin.translations.delete') }}
                                        </x-filament::button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 3 + count($this->locales) }}" class="px-3 py-6 text-center text-gray-500">
                                    {{ __('admin.translations.no_rows') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $this->rows->links() }}
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('admin.translations.group_tools')" collapsible collapsed>
            <div class="grid gap-4 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <label class="mb-1 block text-sm font-medium">{{ __('admin.translations.create_group') }}</label>
                    <div class="flex gap-2">
                        <x-filament::input.wrapper>
                            <x-filament::input wire:model.defer="newGroup" placeholder="new_group" />
                        </x-filament::input.wrapper>
                        <x-filament::button color="gray" wire:click="createGroup">{{ __('admin.translations.create_group') }}</x-filament::button>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <label class="mb-1 block text-sm font-medium">{{ __('admin.translations.rename_group') }}</label>
                    <div class="flex gap-2">
                        <x-filament::input.wrapper>
                            <x-filament::input wire:model.defer="renameTo" placeholder="new_name" />
                        </x-filament::input.wrapper>
                        <x-filament::button color="gray" wire:click="renameGroup">{{ __('admin.translations.rename_group') }}</x-filament::button>
                    </div>
                </div>

                <div class="lg:col-span-4 flex items-end justify-end gap-2">
                    <x-filament::button color="gray" wire:click="scanMissingKeys">{{ __('admin.translations.scan_missing') }}</x-filament::button>
                    <x-filament::button color="success" wire:click="syncTranslations">{{ __('admin.translations.sync_from_code') }}</x-filament::button>
                    <x-filament::button color="danger" wire:click="deleteGroup" wire:confirm="{{ __('admin.translations.confirm_delete_group', ['group' => $this->group]) }}">
                        {{ __('admin.translations.delete_group') }}
                    </x-filament::button>
                </div>
            </div>

            @if (count($missingKeys))
                <div class="mt-4">
                    <div class="text-sm font-medium mb-2">{{ __('admin.translations.missing_keys') }}</div>
                    <ul class="list-disc pl-5 text-sm space-y-1">
                        @foreach ($missingKeys as $key)
                            <li>{{ $key }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-filament::section>

        @if ($isEditorOpen)
            <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-4xl rounded-xl bg-white p-6 shadow-xl dark:bg-gray-900">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-xl font-semibold">
                            {{ $isCreating ? __('admin.translations.modal_create') : __('admin.translations.modal_edit') }}
                        </h2>
                        <x-filament::button color="gray" size="xs" wire:click="closeEditor">{{ __('admin.translations.close') }}</x-filament::button>
                    </div>

                    <div class="space-y-4">
                        <div class="grid gap-4 lg:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium">{{ __('admin.translations.group') }}</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input wire:model.defer="editor.group" :placeholder="__('admin.translations.placeholder_group')" />
                                </x-filament::input.wrapper>
                                @error('editor.group')
                                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium">{{ __('admin.translations.key') }}</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input wire:model.defer="editor.key" :placeholder="__('admin.translations.placeholder_key')" />
                                </x-filament::input.wrapper>
                                @error('editor.key')
                                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @foreach ($this->locales as $locale)
                            <div>
                                <label class="mb-1 block text-sm font-medium">{{ strtoupper($locale) }}</label>
                                <x-filament::input.wrapper>
                                    <textarea
                                        wire:model.defer="editor.{{ $locale }}"
                                        rows="3"
                                        class="block w-full border-0 bg-transparent text-sm text-gray-950 outline-none transition duration-75 placeholder:text-gray-400 focus:ring-0 disabled:text-gray-500 dark:text-white dark:placeholder:text-gray-500"
                                    ></textarea>
                                </x-filament::input.wrapper>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <x-filament::button color="gray" wire:click="closeEditor">{{ __('admin.translations.cancel') }}</x-filament::button>
                        <x-filament::button type="button" wire:click="saveEditor" wire:loading.attr="disabled" wire:target="saveEditor">
                            {{ __('admin.translations.save') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
