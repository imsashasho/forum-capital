@props(['label'])

@once
    @push('styles')
        <style>
            /* Повторює вигляд рідної липкої панелі Filament зі сторінок
               ресурсів, щоб адмінка виглядала однаково. */
            .fc-save-bar {
                position: sticky;
                bottom: 0;
                z-index: 20;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: .75rem;
                margin-top: 1.5rem;
                padding: 1rem;
                background: #fff;
                box-shadow:
                    0 10px 15px -3px rgb(0 0 0 / .1),
                    0 4px 6px -4px rgb(0 0 0 / .1),
                    0 0 0 1px rgb(3 7 18 / .05);
            }

            @media (min-width: 768px) {
                .fc-save-bar {
                    bottom: 1rem;
                    border-radius: .75rem;
                }
            }

            .dark .fc-save-bar {
                background: rgb(17 24 39);
                box-shadow:
                    0 10px 15px -3px rgb(0 0 0 / .1),
                    0 4px 6px -4px rgb(0 0 0 / .1),
                    0 0 0 1px rgb(255 255 255 / .1);
            }

            /* Ховати через CSS не можна: Livewire сам керує display цих
               елементів, і власний display:none його глушив. */
            .fc-save-bar__note {
                display: inline-flex;
                align-items: center;
                gap: .4rem;
                font-size: .875rem;
                font-weight: 500;
            }

            .fc-save-bar__note--dirty { color: rgb(180 83 9); }
            .dark .fc-save-bar__note--dirty { color: rgb(251 191 36); }

            .fc-save-bar__note--saving { color: rgb(82 82 91); }
            .dark .fc-save-bar__note--saving { color: rgb(212 212 216); }
        </style>
    @endpush
@endonce

{{-- Липка панель дій: форми Контактів і Налаштувань довгі, і кнопка лишалась
     десь далеко внизу сторінки.

     wire:loading.attr навмисно БЕЗ wire:target — кнопка блокується на час
     будь-якого запиту компонента. Із вузьким target="save" клік під час
     завантаження файлу не доходив до сервера, і збереження спрацьовувало
     через раз. --}}
<div class="fc-save-bar">
    {{-- Напис не підмінюємо вручну: Filament сам ховає мітку й показує спінер,
         і дві системи сварились між собою. Текст «Зберігаю…» живе поруч. --}}
    <x-filament::button type="submit" size="lg" wire:loading.attr="disabled">
        {{ $label }}
    </x-filament::button>

    {{-- Без wire:target: із ним Livewire напис не показував. Той самий
         індикатор проблискує і під час завантаження файлу — там кнопка теж
         заблокована, тож «зайнято» він показує чесно. --}}
    <span class="fc-save-bar__note fc-save-bar__note--saving" wire:loading.flex>
        <x-filament::loading-indicator style="width: 1rem; height: 1rem;" />
        {{ __('admin.shared.saving') }}
    </span>

    {{-- Сховане через CSS: якщо Livewire з якоїсь причини не обробить
         wire:dirty, підказка просто не з'явиться, а не залипне назавжди. --}}
    <span class="fc-save-bar__note fc-save-bar__note--dirty" wire:dirty>
        {{ __('admin.shared.unsaved_changes') }}
    </span>
</div>
