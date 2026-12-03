@extends('layouts.app')

@section('body_class', 'news-page')

@section('body_id', 'news-page')

@section('seo_title', _t('ui.news.page_title', 'Новини — Forum Capital'))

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
            <h1 class="inner__title text-h1">{{ _t('ui.news.title', 'Новини') }}</h1>
            <div class="inner__body">
                <div class="news-page__grid">
                    @forelse($items as $item)
                        @php
                            $translation = $item->translation(app()->getLocale());
                            $coverUrl = $item->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::NEWS_THUMBNAIL);
                            $construction = $item->construction;
                            $constructionTranslation = $construction?->translation(app()->getLocale());
                        @endphp
                        <a class="news-card" href="{{ route('news.show', $item->slug) }}">
                            <div class="news-card__media">
                                @if($coverUrl)
                                    <img class="news-card__img" src="{{ $coverUrl }}" alt="{{ $translation?->title }}" loading="lazy" />
                                @else
                                    <img class="news-card__img" src="{{ asset('assets/images/news/rozstrochka.jpg') }}" alt="{{ $translation?->title }}" loading="lazy" />
                                @endif
                            </div>
                            <div class="news-card__labels">
                                @if($item->published_at)
                                    <span class="news-card__label news-card__label--date text-small">
                                        <svg class="ui-icon news-card__label-ico" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-calendar"></use>
                                        </svg>
                                        {{ $item->published_at->format('d.m.Y') }}
                                    </span>
                                @endif
                                @if($constructionTranslation)
                                    <span class="news-card__label news-card__label--project text-small">{{ $constructionTranslation->title }}</span>
                                @endif
                            </div>
                            <div class="news-card__bottom">
                                <div class="news-card__text">
                                    <p class="news-card__title text-h4 text-dark-blue">{{ $translation?->title ?? _t('ui.news.untitled') }}</p>
                                </div>
                                <span class="news-card__arrow">
                                    <svg class="ui-icon" role="presentation" aria-hidden="true">
                                        <use xlink:href="#icon-arrow-right"></use>
                                    </svg>
                                </span>
                            </div>
                        </a>
                    @empty
                        <p class="text-body text-gray">{{ _t('ui.news.empty', 'Наразі новин немає.') }}</p>
                    @endforelse
                </div>
            </div>

            @if($items->hasPages())
                <nav class="page-nav inner__nav" aria-label="{{ _t('ui.pagination.aria_label', 'Сторінки') }}">
                    <div class="page-nav__row">
                        @if($items->onFirstPage())
                            <button class="btn-circle page-nav__arrow" type="button" disabled aria-label="{{ _t('ui.pagination.prev', 'Попередня сторінка') }}">
                                <span class="btn-circle__fill"></span>
                                <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-left"></use>
                                </svg>
                            </button>
                        @else
                            <a class="btn-circle page-nav__arrow" href="{{ $items->previousPageUrl() }}" aria-label="{{ _t('ui.pagination.prev', 'Попередня сторінка') }}">
                                <span class="btn-circle__fill"></span>
                                <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-left"></use>
                                </svg>
                            </a>
                        @endif

                        <div class="page-nav__count text-button">
                            <span class="page-nav__current" data-page-current>{{ sprintf('%02d', $items->currentPage()) }}</span>
                            <span class="page-nav__sep"></span>
                            <span>{{ _t('ui.pagination.of_pages', ['count' => $items->lastPage()]) }}</span>
                        </div>

                        @if($items->hasMorePages())
                            <a class="btn-circle page-nav__arrow" href="{{ $items->nextPageUrl() }}" aria-label="{{ _t('ui.pagination.next', 'Наступна сторінка') }}">
                                <span class="btn-circle__fill"></span>
                                <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-right"></use>
                                </svg>
                            </a>
                        @else
                            <button class="btn-circle page-nav__arrow" type="button" disabled aria-label="{{ _t('ui.pagination.next', 'Наступна сторінка') }}">
                                <span class="btn-circle__fill"></span>
                                <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-right"></use>
                                </svg>
                            </button>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
@endsection
