@php
    $data = $block['data'] ?? [];
    $title_top = $data['title_top'] ?? 'Forum Capital —';
    $title_bottom = $data['title_bottom'] ?? 'досвід, що формує довіру';
    $text1 = $data['text_1'] ?? '';
    $text2 = $data['text_2'] ?? '';
    
    $image = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($data['image'] ?? null) ?? asset('assets/images/about/watermark.svg');
    $items = !empty($data['items']) ? $data['items'] : [
        ['type' => 'card', 'text' => 'InterContinental Kyiv', 'image' => asset('assets/images/about/intercontinental.jpg')],
        ['type' => 'card', 'text' => 'Fairmont Grand Hotel Kyiv', 'image' => asset('assets/images/about/fairmont.jpg')],
        ['type' => 'label', 'text' => 'П’ятизіркові готелі'],
        ['type' => 'empty'],
        ['type' => 'label', 'text' => 'Бутік та дизайн готелі'],
        ['type' => 'card', 'text' => 'Riviera House', 'image' => asset('assets/images/about/riviera.jpg')],
        ['type' => 'card', 'text' => 'Alfavito Hotel Kyiv', 'image' => asset('assets/images/about/alfavito.jpg')],
        ['type' => 'card', 'text' => '11 Mirrors Design Hotel Kyiv', 'image' => asset('assets/images/about/mirrors.jpg')],
        ['type' => 'card', 'text' => 'Бізнес-центр Leonardo', 'image' => asset('assets/images/about/leonardo.jpg')],
        ['type' => 'card', 'text' => 'Торговий центр 4ROOM', 'image' => asset('assets/images/about/fourroom.jpg')],
        ['type' => 'label', 'text' => 'Комерційна нерухомість']
    ];
@endphp

<section class="about" id="about">
    <div class="about__intro">
        @if($image)
            <img class="about__watermark" src="{{ $image }}" alt="" aria-hidden="true" data-parallax data-parallax-type="smooth" data-speed="0.35" data-y-percent="14">
        @endif
        
        <div class="about__heading">
            @if($title_top)
                <p class="about__accent text-h1 text-brand-4">{{ $title_top }}</p>
            @endif
            @if($title_bottom)
                <p class="about__title text-h1">{{ $title_bottom }}</p>
            @endif
        </div>
        
        <a class="logo about__lockup logo--lg" href="{{ url('/') }}" aria-label="{{ config('app.name') }}">
            <span class="logo__sign"></span>
            <span class="logo__text">
                <span class="logo__col logo__col--forum">
                    <span class="logo__word"></span>
                    <span class="logo__word"></span>
                </span>
                <span class="logo__col logo__col--capital">
                    <span class="logo__word"></span>
                    <span class="logo__word"></span>
                </span>
            </span>
        </a>
        
        @if($text1 || $text2)
            <div class="about__text">
                @if($text1)
                    <p class="text-body">{{ $text1 }}</p>
                @endif
                @if($text2)
                    <p class="text-body">{{ $text2 }}</p>
                @endif
            </div>
        @endif
    </div>
    
    <div class="about__grid">
        @foreach($items as $item)
            @php
                $type = $item['type'] ?? 'empty';
                $itemText = $item['text'] ?? '';
                $itemImage = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($item['image'] ?? null);
            @endphp
            
            @if($type === 'card' && $itemImage)
                <div class="object-card">
                    <div class="object-card__media">
                        <img class="object-card__img" src="{{ $itemImage }}" alt="{{ $itemText }}" loading="lazy">
                    </div>
                    <div class="object-card__caption text-body-medium">
                        <span class="btn-text">
                            <span class="btn-text__inner">
                                <span class="btn-text__line">{{ $itemText }}</span>
                                <span class="btn-text__line">{{ $itemText }}</span>
                            </span>
                        </span>
                    </div>
                </div>
            @elseif($type === 'label')
                <div class="about__label">
                    <p class="text-h2">{{ $itemText }}</p>
                </div>
            @elseif($type === 'empty')
                <div class="about__empty"></div>
            @endif
        @endforeach
        
        <div class="about__cta">
            <a class="btn-icon" href="{{ route('pages.show', 'about') }}">
                <span class="btn-text text-button">
                    <span class="btn-text__inner">
                        <span class="btn-text__line">{{ _t('ui.home.about_cta', 'Більше про забудовника') }}</span>
                        <span class="btn-text__line">{{ _t('ui.home.about_cta', 'Більше про забудовника') }}</span>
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
</section>
