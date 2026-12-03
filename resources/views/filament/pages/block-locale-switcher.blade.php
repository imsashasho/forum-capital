@php
    $locales = app_supported_locales();
    $primaryLocale = app_primary_locale();
    $orderedLocales = [];

    if (in_array($primaryLocale, $locales, true)) {
        $orderedLocales[] = $primaryLocale;
    }

    foreach ($locales as $locale) {
        if ($locale === $primaryLocale) {
            continue;
        }

        $orderedLocales[] = $locale;
    }
@endphp

<div
    class="rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 shadow-sm dark:border-white/10 dark:bg-white/5"
    x-data="{
        activate(locale) {
            const form = this.$el.closest('form');

            if (!form) {
                return;
            }

            const tabs = Array.from(form.querySelectorAll('[role=&quot;tab&quot;]'));
            const target = tabs.find((tab) => (tab.textContent || '').trim().toUpperCase() === locale);

            if (!target) {
                return;
            }

            target.click();
            target.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
        }
    }"
>
    <div class="flex flex-wrap items-center gap-2">
        <div class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ __("admin.pages.quick_locale_switching") }}:
        </div>

        @foreach ($orderedLocales as $locale)
            @php $localeCode = strtoupper((string) $locale); @endphp

            <button
                type="button"
                class="inline-flex items-center rounded-full border border-gray-300 bg-white px-3 py-1 text-xs font-semibold tracking-wide text-gray-700 transition hover:border-gray-400 hover:bg-gray-100 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-white/10"
                x-on:click="activate(@js($localeCode))"
            >
                {{ $localeCode }}
            </button>
        @endforeach
    </div>
</div>
