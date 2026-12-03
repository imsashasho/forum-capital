@extends('layouts.app')

@section('body_class', 'single-project-page project-page')

@section('body_id', 'single-project-page')

@section('seo_title', $translation?->seo_title ?? $translation?->title ?? config('app.name'))
@section('seo_description', $translation?->seo_description ?? '')

@section('content')
    <div class="container">
        <div class="blur-band blur-band--top" style="--band-top: var(--hero-h); --band-top-m: var(--hero-h); --band-h-m: 133.33333333333331vw" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="top"></canvas>
            <img class="blur-band__logo" src="{{ asset('assets/images/bg/watermark.svg') }}" alt="">
        </div>
        <div class="blur-band blur-band--section" style="--band-top: calc(var(--hero-h) + 119.79166666666667vw); --band-top-m: calc(var(--hero-h) + 1326.6666666666667vw); --band-h-m: 376.26666666666665vw" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>

        @php
            $title = $translation?->title ?? _t('ui.projects.untitled');
            $coverUrl = $item->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_MAIN);
            $hero = $item->getMedia(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_HERO);
            $gallery = $item->getMedia(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_GALLERY);
            $logoUrl = $item->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_LOGO);
            $stats = collect($translation?->stats ?? []);
            $specs = collect($translation?->specs ?? []);
            $purchaseTerms = collect($translation?->purchase_terms ?? []);
        @endphp

        <section class="project-hero" id="project-hero">
            <div class="project-hero__slider swiper" data-project-hero="data-project-hero">
                <div class="swiper-wrapper">
                    @if($hero->isNotEmpty())
                        @foreach($hero as $media)
                            <div class="swiper-slide">
                                <img class="project-hero__img" src="{{ $media->getUrl() }}" alt="{{ $title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" />
                            </div>
                        @endforeach
                    @else
                        <div class="swiper-slide"><img class="project-hero__img" src="{{ asset('assets/images/projects/biography/gallery/photo-1.jpg') }}" alt="{{ $title }}" loading="eager" /></div>
                        <div class="swiper-slide"><img class="project-hero__img" src="{{ asset('assets/images/projects/biography/gallery/photo-2.jpg') }}" alt="{{ $title }}" loading="lazy" /></div>
                        <div class="swiper-slide"><img class="project-hero__img" src="{{ asset('assets/images/projects/biography/gallery/photo-3.jpg') }}" alt="{{ $title }}" loading="lazy" /></div>
                    @endif
                </div>
                <span class="project-hero__progress" aria-hidden="true"><span class="project-hero__progress-bar" data-project-hero-progress="data-project-hero-progress"></span></span>
                <span class="project-hero__scrim" aria-hidden="true"></span>
                @if($logoUrl)
                    <div class="project-hero__logo">
                        <img class="project-hero__logo-img" src="{{ $logoUrl }}" alt="{{ $title }}" />
                    </div>
                @endif
                <div class="project-hero__heading">
                    @if($translation?->class_label)
                        <span class="project-hero__label text-small">{{ $translation->class_label }}</span>
                    @endif
                    <h1 class="project-hero__title text-h1">{{ $title }}</h1>
                    @if($translation?->tagline)
                        <p class="project-hero__tagline text-h3">{{ $translation->tagline }}</p>
                    @endif
                </div>
                @if($item->website_url)
                <div class="project-hero__cta">
                    <a class="btn-icon" href="{{ $item->website_url }}" target="_blank" rel="noopener noreferrer">
                        <span class="btn-text text-button">
                            <span class="btn-text__inner">
                                <span class="btn-text__line">{{ _t('ui.projects.website_cta', 'Сайт проєкту') }}</span>
                                <span class="btn-text__line">{{ _t('ui.projects.website_cta', 'Сайт проєкту') }}</span>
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
                @endif
                <a class="project-hero__scroll" href="#project-about">
                    <span class="text-button">{{ _t('ui.about.scroll', 'Гортай') }}</span>
                    <span class="btn-square project-hero__scroll-btn">
                        <span class="btn-square__track">
                            <svg class="ui-icon" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-arrow-down"></use>
                            </svg>
                            <svg class="ui-icon" role="presentation" aria-hidden="true">
                                <use xlink:href="#icon-arrow-down"></use>
                            </svg>
                        </span>
                    </span>
                </a>
            </div>
            @if($stats->isNotEmpty())
                <div class="project-hero__stats">
                    @foreach($stats as $stat)
                        <div class="stat-card">
                            <p class="stat-card__title text-h3 text-brand-4">{{ $stat['value'] ?? '' }}</p>
                            <p class="stat-card__text text-small text-dark-blue">{{ $stat['label'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="project-content" id="project-about">
            <div class="project-content__card">
                <h2 class="text-h1">{{ _t('ui.projects.about_title', 'Про проєкт') }}</h2>
                <div class="project-content__media">
                    @if($coverUrl)
                        <img class="project-content__img" src="{{ $coverUrl }}" alt="{{ $title }}" loading="lazy" />
                    @else
                        <img class="project-content__img" src="{{ asset('assets/images/projects/biography/about.jpg') }}" alt="{{ $title }}" loading="lazy" />
                    @endif
                </div>
                <div class="project-content__about-text" data-readmore>
                    <div class="text-body text-gray" data-readmore-text>
                        @if($translation?->excerpt)
                            @foreach(explode("\n", trim($translation->excerpt)) as $paragraph)
                                @continue(trim($paragraph) === '')
                                <p>{{ trim($paragraph) }}</p>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
            @if($specs->isNotEmpty())
                <div class="project-content__specs">
                    <h2 class="text-h1">{{ _t('ui.projects.specs_title', 'Технічні характеристики') }}</h2>
                    <div class="project-content__grid">
                        @foreach($specs as $spec)
                            <div class="stat-card stat-card--pair">
                                <p class="stat-card__title text-body-medium text-brand-1">{{ $spec['label'] ?? '' }}</p>
                                <p class="stat-card__text text-body text-dark-blue">{{ $spec['value'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        @if($gallery->isNotEmpty())
            <section class="project-gallery" id="project-gallery">
                <div class="project-gallery__slider swiper" data-project-gallery-slider="data-project-gallery-slider">
                    <div class="swiper-wrapper">
                        @foreach($gallery as $media)
                            <div class="swiper-slide"><img class="project-gallery__img" src="{{ $media->getUrl() }}" alt="{{ $title }}" loading="lazy" /></div>
                        @endforeach
                    </div>
                </div>
                <span class="project-gallery__overlay" aria-hidden="true"></span>
                <div class="project-gallery__content">
                    <h2 class="project-gallery__title text-h1">{{ _t('ui.projects.gallery_title', 'Галерея') }}</h2>
                    <div class="project-gallery__arrows">
                        <button class="arrow-btn arrow-btn--left" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}" data-project-gallery-prev>
                            <span class="arrow-btn__track">
                                <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                                <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                            </span>
                        </button>
                        <span class="project-gallery__counter">
                            <span data-project-gallery-current="data-project-gallery-current">1</span>
                            <span>/</span>
                            <span data-project-gallery-total="data-project-gallery-total">{{ $gallery->count() }}</span>
                        </span>
                        <button class="arrow-btn arrow-btn--right" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}" data-project-gallery-next>
                            <span class="arrow-btn__track">
                                <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                                <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                            </span>
                        </button>
                    </div>
                </div>
            </section>
        @endif

        @php
            // Друга, необов'язкова мітка — офіс продажу, якщо він не на
            // території ЖК (поля sales_office_latitude/longitude в адмінці).
            // data-map-fit — без нього мапа завжди сидить на zoom 15 довкола
            // самого ЖК, і другий маркер міг би лишитись за кадром.
            $infraMarkers = [[
                'title' => $title,
                'side' => 'bottom',
                'lat' => (float) ($item->latitude ?? 50.4314417),
                'lng' => (float) ($item->longitude ?? 30.4868692),
                'image' => $coverUrl ?: asset('assets/images/map/biography.jpg'),
                'href' => route('projects.show', $item->slug),
            ]];
            if ($item->sales_office_latitude !== null && $item->sales_office_longitude !== null) {
                // Власне фото офісу (admin: sales_office_photo). Якщо не
                // завантажене — головне фото ЖК, а як і його нема, мітка
                // лишається брендовим знаком, див. projectsMap.js.
                $officePhotoUrl = $item->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_SALES_OFFICE_PHOTO);

                $infraMarkers[] = [
                    'type' => 'office',
                    'title' => _t('ui.projects.sales_office_label', 'Офіс продажу') . ' ' . $title,
                    'lat' => (float) $item->sales_office_latitude,
                    'lng' => (float) $item->sales_office_longitude,
                    'image' => $officePhotoUrl ?: ($coverUrl ?: null),
                ];
            }

            // Контур території ЖК (необов'язково, admin: territory_polygon).
            $territoryPolygon = collect($item->territory_polygon ?? [])
                ->filter(fn ($point) => isset($point['lat'], $point['lng']))
                ->map(fn ($point) => ['lat' => (float) $point['lat'], 'lng' => (float) $point['lng']])
                ->values();
        @endphp
        <section class="project-infrastructure" id="project-infrastructure">
            <div class="project-infrastructure__container">
                <div class="project-infrastructure__map-box map-section__box" data-projects-map="data-projects-map" data-lat="{{ $item->latitude ?? 50.4314417 }}" data-lng="{{ $item->longitude ?? 30.4868692 }}" data-zoom="15" @if(count($infraMarkers) > 1 || $territoryPolygon->isNotEmpty()) data-map-fit @endif>
                    <div class="project-infrastructure__map-canvas map-section__canvas" data-map-canvas="data-map-canvas"></div>
                    <script type="application/json" data-map-markers="data-map-markers">{!! json_encode($infraMarkers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
                    @if($territoryPolygon->isNotEmpty())
                        <script type="application/json" data-map-polygon="data-map-polygon">{!! json_encode($territoryPolygon, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
                    @endif
                    <div class="map-section__nav">
                        <button class="btn-circle" type="button" data-map-zoom-in="data-map-zoom-in" aria-label="{{ _t('ui.map.zoom_in', 'Наблизити') }}">
                            <span class="btn-circle__fill"></span>
                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-plus"></use></svg>
                        </button>
                        <button class="btn-circle" type="button" data-map-zoom-out="data-map-zoom-out" aria-label="{{ _t('ui.map.zoom_out', 'Віддалити') }}">
                            <span class="btn-circle__fill"></span>
                            <svg class="ui-icon btn-circle__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-minus"></use></svg>
                        </button>
                    </div>
                </div>
                <div class="project-infrastructure__text-box">
                    <h2 class="project-infrastructure__title text-h4">{{ _t('ui.projects.infrastructure_title', 'Інфраструктура') }}</h2>
                    @if($translation?->infrastructure_text)
                        <div class="project-infrastructure__desc">
                            @foreach(explode("\n", trim($translation->infrastructure_text)) as $paragraph)
                                @continue(trim($paragraph) === '')
                                <p class="project-infrastructure__p text-body">{{ trim($paragraph) }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        @if($item->progressEntries->isNotEmpty())
        <section class="project-construction" id="project-construction">
            <div class="project-construction__head">
                <h2 class="text-h1">{{ _t('ui.progress.page_title', 'Хід будівництва') }}</h2>
                <div class="project-construction__nav">
                    <button class="arrow-btn arrow-btn--left" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}" data-card-slider-prev="construction">
                        <span class="arrow-btn__track">
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                        </span>
                    </button>
                    <button class="arrow-btn arrow-btn--right" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}" data-card-slider-next="construction">
                        <span class="arrow-btn__track">
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                        </span>
                    </button>
                </div>
            </div>
            <div class="project-construction__slider swiper" data-card-slider="construction">
                <div class="swiper-wrapper">
                    @foreach($item->progressEntries as $entry)
                        @php
                            $entryTranslation = $entry->translation(app()->getLocale());
                            // Один запис тепер часто = місяць (кілька фото за той самий
                            // місяць/рік згруповані разом, RealProjectProgressSeeder), тож
                            // колекція вже не single_file — беремо всі фото, не тільки перше.
                            $entryPhotos = $entry->getMedia(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_PROGRESS_IMAGE)
                                ->map(fn ($m) => $m->getUrl())
                                ->values();
                            $entryImage = $entryPhotos->first();
                        @endphp
                        {{-- Тут лишається тільки те, що вже видно на картці: heading/intro/список/
                             outro картка не несе — попап довантажує їх по кліку через
                             /api/v1/construction-progress/{id} (ConstructionProgressPublicController),
                             щоб не роздувати сторінку повним текстом кожного запису заради того,
                             що відкриють, може, один-два з них. --}}
                        <div class="swiper-slide" data-construction-entry="data-construction-entry" data-entry-id="{{ $entry->id }}">
                            <a class="news-card" href="#">
                                <div class="news-card__media"><img class="news-card__img" src="{{ $entryImage ?: asset('assets/images/projects/biography/construction/progress-1.jpg') }}" alt="{{ $entryTranslation?->title }}" loading="lazy" /></div>
                                <div class="news-card__labels">
                                    <span class="news-card__label news-card__label--date text-small">
                                        <svg class="ui-icon news-card__label-ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-calendar"></use></svg>{{ $entry->entry_date?->format('d.m.Y') }}
                                    </span>
                                    <span class="news-card__label news-card__label--project text-small">{{ $title }}</span>
                                </div>
                                <div class="news-card__bottom">
                                    <div class="news-card__text">
                                        <p class="news-card__title text-h4 text-dark-blue">{{ $entryTranslation?->title }}</p>
                                    </div>
                                    <span class="news-card__arrow">
                                        <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                                    </span>
                                </div>
                            </a>
                            <script type="application/json">
                                {
                                    "id": {{ $entry->id }},
                                    "title": {!! json_encode($entryTranslation?->title) !!},
                                    "image": {!! json_encode($entryImage ?: asset('assets/images/projects/biography/construction/progress-1.jpg')) !!},
                                    "photos": {!! json_encode($entryPhotos->isNotEmpty() ? $entryPhotos : [asset('assets/images/projects/biography/construction/progress-1.jpg')]) !!},
                                    "date": {!! json_encode($entry->entry_date?->format('d.m.Y')) !!},
                                    "project": {!! json_encode($title) !!}
                                }
                            </script>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        @if($item->youtube_embed_url)
        <section class="project-video" id="project-video">
            <div class="project-video__container">
                <iframe src="{{ $item->youtube_embed_url }}" title="{{ _t('ui.projects.video_title_prefix', 'Статус будівництва') }} {{ $title }}" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen="allowfullscreen"></iframe>
            </div>
        </section>
        @endif

        @if($purchaseTerms->isNotEmpty())
        <section class="project-purchase-terms" id="project-purchase-terms">
            <div class="project-purchase-terms__container">
                <h2 class="project-purchase-terms__title text-h1">{{ _t('ui.projects.purchase_terms_title', 'Умови придбання') }}</h2>
                <div class="project-purchase-terms__cards">
                    @foreach($purchaseTerms as $term)
                        <div class="project-purchase-terms__card">
                            <div class="project-purchase-terms__content">
                                <h3 class="project-purchase-terms__heading text-h2">{{ $term['heading'] ?? '' }}</h3>
                                @if(!empty($term['text']))
                                    <p class="project-purchase-terms__text text-body">{{ $term['text'] }}</p>
                                @endif
                            </div>
                            @if(!empty($term['cta_label']))
                                <div class="project-purchase-terms__cta">
                                    <a class="btn-icon btn-icon--light" href="{{ $term['cta_url'] ?: '#contacts' }}">
                                        <span class="btn-text text-button">
                                            <span class="btn-text__inner">
                                                <span class="btn-text__line">{{ $term['cta_label'] }}</span>
                                                <span class="btn-text__line">{{ $term['cta_label'] }}</span>
                                            </span>
                                        </span>
                                        <span class="btn-icon__box">
                                            <span class="btn-icon__track">
                                                <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                                                <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                                            </span>
                                        </span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        <div class="divider" aria-hidden="true">
            <span class="divider__line"></span>
            <svg class="ui-icon divider__sign" role="presentation" aria-hidden="true">
                <use xlink:href="#icon-logo-sign"></use>
            </svg>
            <span class="divider__line"></span>
        </div>

        @if($relatedItems->isNotEmpty())
        <section class="projects" id="more-projects">
            <div class="projects__head projects__head--plain">
                <h2 class="projects__title text-h1">{{ _t('ui.projects.other_title', 'Інші проєкти') }}</h2>
                <div class="projects__nav">
                    <button class="arrow-btn arrow-btn--left" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}" data-projects-prev>
                        <span class="arrow-btn__track">
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                        </span>
                    </button>
                    <button class="arrow-btn arrow-btn--right" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}" data-projects-next>
                        <span class="arrow-btn__track">
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                            <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                        </span>
                    </button>
                </div>
            </div>
            <div class="projects__slider swiper" data-projects-swiper="data-projects-swiper">
                <div class="swiper-wrapper">
                    @foreach($relatedItems as $related)
                        @php
                            $relatedTranslation = $related->translation(app()->getLocale());
                        @endphp
                        <div class="swiper-slide">
                            <a class="project-card" href="{{ route('projects.show', $related->slug) }}">
                                <div class="project-card__media">
                                    @php
                                        $relatedCover = $related->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::CONSTRUCTION_MAIN);
                                    @endphp
                                    <img class="project-card__img" src="{{ $relatedCover ?: asset('assets/images/projects/luxberry.jpg') }}" alt="{{ $relatedTranslation?->title }}" loading="lazy" />
                                </div>
                                <div class="project-card__labels">
                                    @if($related->price_from)
                                        <span class="project-card__label text-small project-card__label--price">{{ _t('ui.projects.price_from', ['price' => number_format($related->price_from, 0, ' ', ' ')]) }}</span>
                                    @endif
                                    @if($relatedTranslation?->class_label)
                                        <span class="project-card__label text-small project-card__label--class">{{ $relatedTranslation->class_label }}</span>
                                    @endif
                                </div>
                                <div class="project-card__body">
                                    <div class="project-card__info">
                                        <div class="project-card__title text-h3"><span class="btn-text"><span class="btn-text__inner"><span class="btn-text__line">{{ $relatedTranslation?->title }}</span><span class="btn-text__line">{{ $relatedTranslation?->title }}</span></span></span></div>
                                        @if($relatedTranslation?->location)
                                            <div class="project-card__location">
                                                <svg class="ui-icon project-card__pin" role="presentation" aria-hidden="true"><use xlink:href="#icon-pin"></use></svg>
                                                <span class="text-small">{{ $relatedTranslation->location }}</span>
                                            </div>
                                        @endif
                                    </div>
                                    <span class="project-card__arrow"><svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg></span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="projects__actions">
                <a class="btn-icon" href="{{ route('projects.index') }}">
                    <span class="btn-text text-button">
                        <span class="btn-text__inner">
                            <span class="btn-text__line">{{ _t('ui.projects.all_projects', 'Всі проєкти') }}</span>
                            <span class="btn-text__line">{{ _t('ui.projects.all_projects', 'Всі проєкти') }}</span>
                        </span>
                    </span>
                    <span class="btn-icon__box">
                        <span class="btn-icon__track">
                            <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                            <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                        </span>
                    </span>
                </a>
            </div>
        </section>
        @endif
    </div>

    <script defer src="{{ asset('assets/scripts/project.bundle.js') }}"></script>
@endsection
