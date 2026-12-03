@extends('layouts.app')

@section('body_class', 'projects-page')

@section('body_id', 'projects-page')

@section('seo_title', _t('ui.projects.page_title'))

@section('content')
    <div class="container inner-page">
        <div class="blur-band blur-band--top" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="top"></canvas>
            <img class="blur-band__logo" src="{{ asset('assets/images/bg/watermark.svg') }}" alt="">
        </div>
        <div class="blur-band blur-band--section" style="--band-top: 55vw" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>
        <section class="inner">
            <h1 class="inner__title text-h1">{{ _t('ui.projects.title', 'Проєкти') }}</h1>
            <div class="inner__body">
                <div data-projects-filter>
                    <div class="projects-page__tabs">
                        <button class="tab is-active" type="button" data-project-filter="all"><span class="text-button">{{ _t('ui.projects.tabs.all', 'Усі') }}</span></button>
                        <button class="tab" type="button" data-project-filter="building"><span class="text-button">{{ _t('ui.projects.tabs.building', 'Будуються') }}</span></button>
                        <button class="tab" type="button" data-project-filter="built"><span class="text-button">{{ _t('ui.projects.tabs.built', 'Побудовані') }}</span></button>
                        <button class="tab" type="button" data-project-filter="planned"><span class="text-button">{{ _t('ui.projects.tabs.planned', 'В проєкті') }}</span></button>
                    </div>
                    <div class="projects-page__grid">
                        @forelse($items as $item)
                            @php
                                $translation = $item->translation(app()->getLocale());
                                $coverUrl = $item->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_MAIN);
                                $status = $item->stage ?? 'building';
                            @endphp
                            <a class="project-card" href="{{ route('projects.show', $item->slug) }}" data-project-status="{{ $status }}">
                                <div class="project-card__media">
                                    @if($coverUrl)
                                        <img class="project-card__img" src="{{ $coverUrl }}" alt="{{ $translation?->title }}" loading="lazy" />
                                    @else
                                        <img class="project-card__img" src="{{ asset('assets/images/projects/luxberry.jpg') }}" alt="{{ $translation?->title }}" loading="lazy" />
                                    @endif
                                </div>
                                <div class="project-card__labels">
                                    @if($item->price_from)
                                        <span class="project-card__label text-small project-card__label--price">{{ _t('ui.projects.price_from', ['price' => number_format($item->price_from, 0, ' ', ' ')]) }}</span>
                                    @endif
                                    @if($translation?->class_label)
                                        <span class="project-card__label text-small project-card__label--class">{{ $translation->class_label }}</span>
                                    @endif
                                </div>
                                <div class="project-card__body">
                                    <div class="project-card__info">
                                        <div class="project-card__title text-h3">
                                            <span class="btn-text">
                                                <span class="btn-text__inner">
                                                    <span class="btn-text__line">{{ $translation?->title ?? _t('ui.projects.untitled') }}</span>
                                                    <span class="btn-text__line">{{ $translation?->title ?? _t('ui.projects.untitled') }}</span>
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
                        @empty
                            <p class="text-body text-gray">{{ _t('ui.projects.empty', 'Наразі немає доданих проєктів.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            @if(isset($items) && method_exists($items, 'hasPages') && $items->hasPages())
                <nav class="page-nav inner__nav" aria-label="{{ _t('ui.pagination.aria_label', 'Сторінки') }}">
                    <div class="page-nav__row">
                        <button class="btn-circle page-nav__arrow" type="button" data-page-prev @if($items->onFirstPage()) disabled @endif aria-label="{{ _t('ui.pagination.prev', 'Попередня сторінка') }}">
                            <span class="btn-circle__fill"></span>
                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-arrow-left"></use>
                            </svg>
                        </button>
                        <div class="page-nav__count text-button">
                            <span class="page-nav__current" data-page-current>{{ sprintf('%02d', $items->currentPage()) }}</span>
                            <span class="page-nav__sep"></span>
                            <span>{{ _t('ui.pagination.of_pages', ['count' => $items->lastPage()]) }}</span>
                        </div>
                        <button class="btn-circle page-nav__arrow" type="button" data-page-next @if(!$items->hasMorePages()) disabled @endif aria-label="{{ _t('ui.pagination.next', 'Наступна сторінка') }}">
                            <span class="btn-circle__fill"></span>
                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-arrow-right"></use>
                            </svg>
                        </button>
                    </div>
                </nav>
            @endif

            @php
                $mapCenterLat = $officeLatitude ?? 50.34;
                $mapCenterLng = $officeLongitude ?? 30.55;
            @endphp
            <section class="map-section" id="map">
                <h2 class="map-section__title text-h1">{{ _t('ui.map.title', 'Мапа проєктів') }}</h2>
                <div class="map-section__box" data-projects-map data-lat="{{ $mapCenterLat }}" data-lng="{{ $mapCenterLng }}" data-zoom="11" data-map-fit data-map-markers-url="{{ route('api.constructions.map-markers', ['locale' => app()->getLocale()]) }}">
                    <div class="map-section__canvas" data-map-canvas></div>
                    <div class="map-section__nav">
                        <button class="btn-circle" type="button" data-map-zoom-in aria-label="{{ _t('ui.map.zoom_in', 'Наблизити') }}">
                            <span class="btn-circle__fill"></span>
                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-plus"></use>
                            </svg>
                        </button>
                        <button class="btn-circle" type="button" data-map-zoom-out aria-label="{{ _t('ui.map.zoom_out', 'Віддалити') }}">
                            <span class="btn-circle__fill"></span>
                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-minus"></use>
                            </svg>
                        </button>
                    </div>
                </div>
            </section>
        </section>
    </div>
@endsection
