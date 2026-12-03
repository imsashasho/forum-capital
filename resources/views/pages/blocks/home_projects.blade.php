@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? 'Проєкти';
    $ctas = !empty($data['ctas']) ? $data['ctas'] : [
        ['text' => 'Дивитись усі проєкти', 'url' => route('projects.index')],
        ['text' => 'Показати на мапі', 'url' => route('projects.index') . '#map']
    ];

    // Fetch published constructions; stage (building/built/planned) drives the client-side tab filter.
    $constructions = \App\Modules\Constructions\Models\Construction::with('translations', 'media')
        ->where(function ($query) {
            $query
                ->where('status', \App\Modules\Shared\Enums\ContentStatus::Published->value)
                ->orWhere(function ($scheduled) {
                    $scheduled
                        ->where('status', \App\Modules\Shared\Enums\ContentStatus::Scheduled->value)
                        ->whereNotNull('report_date')
                        ->where('report_date', '<=', now()->toDateString());
                });
        })
        // Порядок задає адмінка (поле position, керується reorderable-таблицею
        // в ConstructionResource) — report_date тут ні до чого, інакше
        // "змінити порядок відображення" в адмінці не мало б жодного ефекту.
        ->orderBy('position')
        ->get();
@endphp

<section class="projects" id="projects" data-projects-filter="">
    <div class="projects__head">
        <h2 class="projects__title text-h1">{{ $title }}</h2>
        <div class="projects__tabs">
            <button class="tab is-active" type="button" data-project-filter="all"><span
                    class="text-button">{{ _t('ui.projects.tabs.all', 'Усі') }}</span></button>
            <button class="tab" type="button" data-project-filter="building"><span
                    class="text-button">{{ _t('ui.projects.tabs.building', 'Будуються') }}</span></button>
            <button class="tab" type="button" data-project-filter="built"><span
                    class="text-button">{{ _t('ui.projects.tabs.built', 'Побудовані') }}</span></button>
            <button class="tab" type="button" data-project-filter="planned"><span
                    class="text-button">{{ _t('ui.projects.tabs.planned', 'В проєкті') }}</span></button>
        </div>
        <div class="projects__nav">
            <button class="arrow-btn arrow-btn--left" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}"
                data-projects-prev>
                <span class="arrow-btn__track">
                    <svg class="ui-icon" role="presentation" aria-hidden="true">
                        <use xlink:href="#icon-arrow-left"></use>
                    </svg>
                    <svg class="ui-icon" role="presentation" aria-hidden="true">
                        <use xlink:href="#icon-arrow-left"></use>
                    </svg>
                </span>
            </button>
            <button class="arrow-btn arrow-btn--right" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}"
                data-projects-next>
                <span class="arrow-btn__track">
                    <svg class="ui-icon" role="presentation" aria-hidden="true">
                        <use xlink:href="#icon-arrow-right"></use>
                    </svg>
                    <svg class="ui-icon" role="presentation" aria-hidden="true">
                        <use xlink:href="#icon-arrow-right"></use>
                    </svg>
                </span>
            </button>
        </div>
    </div>

    <div class="projects__slider swiper" data-projects-swiper>
        <div class="swiper-wrapper">
            @foreach($constructions as $construction)
                @php
                    $translation = $construction->translation();
                    $image = $construction->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_MAIN);
                @endphp
                <div class="swiper-slide">
                    <a class="project-card" href="{{ route('projects.show', $construction->slug) }}"
                        data-project-status="{{ $construction->stage }}">
                        <div class="project-card__media">
                            @if($image)
                                <img class="project-card__img" src="{{ $image }}" alt="{{ $translation?->title }}"
                                    loading="lazy">
                            @endif
                        </div>
                        <div class="project-card__labels">
                            @if($construction->price_from)
                                <span
                                    class="project-card__label text-small project-card__label--price">{{ _t('ui.projects.price_from', ['price' => number_format($construction->price_from, 0, ' ', ' ')]) }}</span>
                            @endif
                            @if($translation?->class_label)
                                <span
                                    class="project-card__label text-small project-card__label--class">{{ $translation->class_label }}</span>
                            @endif
                        </div>
                        <div class="project-card__body">
                            <div class="project-card__info">
                                <div class="project-card__title text-h3">
                                    <span class="btn-text">
                                        <span class="btn-text__inner">
                                            <span class="btn-text__line">{{ $translation?->title }}</span>
                                            <span class="btn-text__line">{{ $translation?->title }}</span>
                                        </span>
                                    </span>
                                </div>
                                @if($translation?->location)
                                    <div class="project-card__location">
                                        <svg class="ui-icon project-card__pin" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-pin"></use>
                                        </svg>
                                        <span class="text-small">{{ $translation->location }}</span>
                                    </div>
                                @endif
                            </div>
                            <span class="project-card__arrow">
                                <svg class="ui-icon" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-right"></use>
                                </svg>
                            </span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>

    @if(!empty($ctas[0]) || !empty($ctas[1]))
        <div class="projects__actions">
            <!-- @if(!empty($ctas[0]['text']) && !empty($ctas[0]['url']))
                    <a class="btn-icon btn-icon--light" href="{{ $ctas[0]['url'] }}">
                        <span class="btn-text text-button">
                            <span class="btn-text__inner">
                                <span class="btn-text__line">{{ $ctas[0]['text'] }}</span>
                                <span class="btn-text__line">{{ $ctas[0]['text'] }}</span>
                            </span>
                        </span>
                        <span class="btn-icon__box">
                            <span class="btn-icon__track">
                                <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-right"></use>
                                </svg>
                                <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-right"></use>
                                </svg>
                            </span>
                        </span>
                    </a>
                @endif -->

            @if(!empty($ctas[1]['text']) && !empty($ctas[1]['url']))
                <a class="btn-icon" href="{{ $ctas[1]['url'] }}">
                    <span class="btn-text text-button">
                        <span class="btn-text__inner">
                            <span class="btn-text__line">{{ $ctas[1]['text'] }}</span>
                            <span class="btn-text__line">{{ $ctas[1]['text'] }}</span>
                        </span>
                    </span>
                    <span class="btn-icon__box">
                        <span class="btn-icon__track">
                            <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-pin"></use>
                            </svg>
                            <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-pin"></use>
                            </svg>
                        </span>
                    </span>
                </a>
            @endif
        </div>
    @endif
</section>