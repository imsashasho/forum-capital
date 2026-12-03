@extends('layouts.app')

@section('body_class', 'news-single-page')

@section('body_id', 'news-single')

@section('seo_title', $translation?->seo_title ?? $translation?->title ?? _t('ui.news.page_title'))
@section('seo_description', $translation?->seo_description ?? '')

@section('content')
    <div class="container inner-page">
        <div class="blur-band blur-band--top" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="top"></canvas>
            <img class="blur-band__logo" src="{{ asset('assets/images/bg/watermark.svg') }}" alt="">
        </div>
        <div class="blur-band blur-band--section" style="--band-top: 55vw" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>
        <section class="inner" style="--inner-top: 7.29vw">
            <div class="inner__body">
                <div class="article">
                    <div class="article__aside">
                        <a class="article__back" href="{{ route('news.index') }}">
                            <span class="btn-circle article__back-btn">
                                <span class="btn-circle__fill"></span>
                                <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-arrow-left"></use>
                                </svg>
                            </span>
                            <span class="text-button">{{ _t('ui.news.back_to_list', 'Назад') }}</span>
                        </a>
                        <h1 class="article__title text-h1">{{ $translation?->title ?? _t('ui.news.untitled') }}</h1>
                        @if($socialLinks->isNotEmpty())
                            <div class="article__socials">
                                <p class="text-body">{{ _t('ui.common.socials_title', 'Соціальні мережі') }}</p>
                                <div class="article__socials-list">
                                    @foreach($socialLinks as $social)
                                        @php
                                            $socialIcon = \App\Modules\Shared\Support\SocialIcon::forName($social['name'] ?? '');
                                        @endphp
                                        <a class="social social--sm" href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}">
                                            <span class="social__fill"></span>
                                            <svg class="ui-icon social__ico" role="presentation" aria-hidden="true">
                                                <use xlink:href="#{{ $socialIcon }}"></use>
                                            </svg>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="article__card">
                        @if($item->published_at)
                            <span class="article__date text-small">
                                <svg class="ui-icon article__date-ico" role="presentation" aria-hidden="true">
                                    <use xlink:href="#icon-calendar"></use>
                                </svg>
                                {{ $item->published_at->format('d.m.Y') }}
                            </span>
                        @endif
                        
                        <div class="rich-text article__body">
                            @if($coverUrl = $item->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::NEWS_THUMBNAIL))
                                <img src="{{ $coverUrl }}" alt="{{ $translation?->title }}" loading="lazy">
                            @endif

                            @if($body = ($translation?->content_html ?? $translation?->content))
                                {!! rich_text_external_links($body) !!}
                            @endif

                            @php
                                $galleryImages = $item->getMedia(\App\Modules\Shared\Support\Media\MediaCollections::NEWS_GALLERY)
                                    ->filter(fn ($media) => str_starts_with($media->mime_type, 'image/'));
                            @endphp
                            @if($galleryImages->isNotEmpty())
                                <div class="news-gallery" id="news-gallery">
                                    <div class="news-gallery__slider swiper" data-news-gallery-slider>
                                        <div class="swiper-wrapper">
                                            @foreach($galleryImages as $media)
                                                <div class="swiper-slide">
                                                    <img class="news-gallery__img" src="{{ $media->getUrl() }}" alt="{{ $translation?->title }}" loading="lazy">
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="news-gallery__nav">
                                        <button class="btn-circle" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}" data-news-gallery-prev>
                                            <span class="btn-circle__fill"></span>
                                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                                        </button>
                                        <span class="news-gallery__counter">
                                            <span data-news-gallery-current>1</span>
                                            <span>/</span>
                                            <span data-news-gallery-total>{{ $galleryImages->count() }}</span>
                                        </span>
                                        <button class="btn-circle" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}" data-news-gallery-next>
                                            <span class="btn-circle__fill"></span>
                                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="article__cta">
                            <a class="btn-icon" href="#contacts">
                                <span class="btn-text text-button">
                                    <span class="btn-text__inner">
                                        <span class="btn-text__line">{{ _t('ui.news.contacts_cta', 'Переглянути контакти') }}</span>
                                        <span class="btn-text__line">{{ _t('ui.news.contacts_cta', 'Переглянути контакти') }}</span>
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
                        </div>
                    </div>
                </div>

                <div class="article-divider">
                    <span class="article-divider__line"></span>
                    <svg class="ui-icon article-divider__sign" role="presentation" aria-hidden="true">
                        <use xlink:href="#icon-logo-sign"></use>
                    </svg>
                    <span class="article-divider__line"></span>
                </div>

                @if(isset($latestItems) && $latestItems->isNotEmpty())
                    <section class="latest">
                        <div class="latest__head">
                            <h2 class="text-h1">{{ _t('ui.news.latest_title', 'Останні новини') }}</h2>
                            <div class="latest__nav">
                                <button class="arrow-btn arrow-btn--left" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}" data-latest-prev>
                                    <span class="arrow-btn__track">
                                        <svg class="ui-icon" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-arrow-left"></use>
                                        </svg>
                                        <svg class="ui-icon" role="presentation" aria-hidden="true">
                                            <use xlink:href="#icon-arrow-left"></use>
                                        </svg>
                                    </span>
                                </button>
                                <button class="arrow-btn arrow-btn--right" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}" data-latest-next>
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
                        <div class="latest__slider swiper" data-latest-swiper>
                            <div class="swiper-wrapper">
                                @foreach($latestItems as $latest)
                                    @php
                                        $latestTranslation = $latest->translation(app()->getLocale());
                                        $latestCover = $latest->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::NEWS_THUMBNAIL);
                                        $latestConstruction = $latest->construction?->translation(app()->getLocale());
                                    @endphp
                                    <div class="swiper-slide">
                                        <a class="news-card" href="{{ route('news.show', $latest->slug) }}">
                                            <div class="news-card__media">
                                                @if($latestCover)
                                                    <img class="news-card__img" src="{{ $latestCover }}" alt="{{ $latestTranslation?->title }}" loading="lazy" />
                                                @else
                                                    <img class="news-card__img" src="{{ asset('assets/images/news/rozstrochka.jpg') }}" alt="{{ $latestTranslation?->title }}" loading="lazy" />
                                                @endif
                                            </div>
                                            <div class="news-card__labels">
                                                @if($latest->published_at)
                                                    <span class="news-card__label news-card__label--date text-small">
                                                        <svg class="ui-icon news-card__label-ico" role="presentation" aria-hidden="true">
                                                            <use xlink:href="#icon-calendar"></use>
                                                        </svg>
                                                        {{ $latest->published_at->format('d.m.Y') }}
                                                    </span>
                                                @endif
                                                @if($latestConstruction)
                                                    <span class="news-card__label news-card__label--project text-small">{{ $latestConstruction->title }}</span>
                                                @endif
                                            </div>
                                            <div class="news-card__bottom">
                                                <div class="news-card__text">
                                                    <p class="news-card__title text-h4 text-dark-blue">{{ $latestTranslation?->title ?? _t('ui.news.untitled') }}</p>
                                                </div>
                                                <span class="news-card__arrow">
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
                    </section>
                @endif
            </div>
        </section>
    </div>
@endsection
