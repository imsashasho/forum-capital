@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? 'Новини';
    $ctas = !empty($data['ctas']) ? $data['ctas'] : [
        ['text' => 'Більше новин', 'url' => route('news.index')]
    ];
    
    // Fetch latest news
    $newsList = \App\Modules\News\Models\News::with('translations', 'media', 'construction.translations')->where('status', 'published')->orderBy('published_at', 'desc')->take(3)->get();
@endphp

<section class="news" id="news">
    @if($title)
        <h2 class="news__title text-h1">{{ $title }}</h2>
    @endif
    
    @if($newsList->count() > 0)
        <div class="news__nav">
            <button class="arrow-btn arrow-btn--left" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}" data-news-prev>
                <span class="arrow-btn__track">
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                </span>
            </button>
            <button class="arrow-btn arrow-btn--right" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}" data-news-next>
                <span class="arrow-btn__track">
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                </span>
            </button>
        </div>
        
        <div class="news__slider swiper" data-news-swiper>
            <div class="swiper-wrapper">
                @foreach($newsList as $news)
                    @php
                        $translation = $news->translation();
                        $image = $news->getFirstMediaUrl(\App\Modules\Shared\Support\Media\MediaCollections::NEWS_THUMBNAIL);
                        $newsConstruction = $news->construction?->translation();
                    @endphp
                    <div class="swiper-slide">
                        <a class="news-card" href="{{ route('news.show', $news->slug) }}">
                            <div class="news-card__media">
                                @if($image)
                                    <img class="news-card__img" src="{{ $image }}" alt="{{ $translation?->title }}" loading="lazy">
                                @endif
                            </div>
                            <div class="news-card__labels">
                                <span class="news-card__label news-card__label--date text-small">
                                    <svg class="ui-icon news-card__label-ico" role="presentation" aria-hidden="true">
                                        <use xlink:href="#icon-calendar"></use>
                                    </svg>
                                    {{ $news->published_at?->format('d.m.Y') }}
                                </span>
                                @if($newsConstruction)
                                    <span class="news-card__label news-card__label--project text-small">{{ $newsConstruction->title }}</span>
                                @endif
                            </div>
                            <div class="news-card__bottom">
                                <div class="news-card__text">
                                    <p class="news-card__title text-h4 text-dark-blue">{{ $translation?->title }}</p>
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
    @endif
    
    @if(count($ctas) > 0)
        @php
            $cta = $ctas[0];
        @endphp
        <a class="btn-icon news__more" href="{{ $cta['url'] }}">
            <span class="btn-text text-button">
                <span class="btn-text__inner">
                    <span class="btn-text__line">{{ $cta['text'] }}</span>
                    <span class="btn-text__line">{{ $cta['text'] }}</span>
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
    @endif
</section>
