@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? '';
    $text = $data['text'] ?? '';

    $todayConstructions = \App\Modules\Constructions\Models\Construction::with('translations', 'media')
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
        ->orderByDesc('report_date')
        ->get();
@endphp
@if($title || $text || $todayConstructions->isNotEmpty())
    <section class="today" id="today">
        <div class="today__text">
            @if($title)
                <h2 class="today__title text-h1">{{ $title }}</h2>
            @endif
            @if($text)
                <p class="today__lead text-h4">{{ $text }}</p>
            @endif
        </div>
        @if($todayConstructions->isNotEmpty())
            <div class="today__list">
                @foreach($todayConstructions as $construction)
                    @php
                        $todayTranslation = $construction->translation();
                        $todayImage = $construction->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_MAIN);
                    @endphp
                    <a class="project-card project-card--wide today__card" href="{{ route('projects.show', $construction->slug) }}">
                        <div class="project-card__media">
                            @if($todayImage)
                                <img class="project-card__img" src="{{ $todayImage }}" alt="{{ $todayTranslation?->title }}" loading="lazy">
                            @endif
                        </div>
                        <div class="project-card__labels">
                            @if($construction->price_from)
                                <span class="project-card__label text-small project-card__label--price">{{ _t('ui.projects.price_from', ['price' => number_format($construction->price_from, 0, ' ', ' ')]) }}</span>
                            @endif
                            @if($todayTranslation?->class_label)
                                <span class="project-card__label text-small project-card__label--class">{{ $todayTranslation->class_label }}</span>
                            @endif
                        </div>
                        <div class="project-card__body">
                            <div class="project-card__info">
                                <div class="project-card__title text-h3">
                                    <span class="btn-text">
                                        <span class="btn-text__inner">
                                            <span class="btn-text__line">{{ $todayTranslation?->title }}</span>
                                            <span class="btn-text__line">{{ $todayTranslation?->title }}</span>
                                        </span>
                                    </span>
                                </div>
                                @if($todayTranslation?->location)
                                    <div class="project-card__location">
                                        <svg class="ui-icon project-card__pin" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-pin"></use>
                                        </svg>
                                        <span class="text-small">{{ $todayTranslation->location }}</span>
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
                @endforeach
            </div>
        @endif
    </section>
@endif
