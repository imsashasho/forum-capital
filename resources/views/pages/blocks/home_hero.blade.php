@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? 'Вища ліга девелопменту';
    $subtitle = $data['subtitle'] ?? 'Створюємо проєкти для комфортного життя та інвестицій за найвищими стандартами ринку.';
    $stats = !empty($data['stats']) ? $data['stats'] : [
        ['value' => '25+', 'label' => 'років експертизи у девелопменті'],
        ['value' => '17', 'label' => 'проєктів виконано'],
        ['value' => '100%', 'label' => 'дозвільної документації для поточних проєктів'],
        ['value' => '4', 'label' => 'проєкти житлової нерухомості в роботі'],
        ['value' => '400 000', 'unit' => 'м²', 'label' => 'площа побудованої нерухомості'],
    ];
    $ctas = !empty($data['ctas']) ? $data['ctas'] : [
        ['text' => 'Переглянути проєкти', 'url' => '#projects']
    ];
    $image = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($data['image'] ?? null) ?? asset('assets/images/hero-poster.jpg');
    $video = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($data['video'] ?? null) ?? asset('assets/images/hero.mp4');
@endphp

<section class="hero" id="hero">
    <div class="hero__bg">
        <video class="hero__video" autoplay muted loop playsinline poster="{{ $image }}">
            <source src="{{ $video }}" type="video/mp4">
        </video>
        <span class="hero__overlay"></span>
    </div>
    <div class="hero__inner">
        <div class="hero__main">
            @if($title)
                <h1 class="hero__title text-h1 text-dark-blue">{{ $title }}</h1>
            @endif
            @if($subtitle)
                <p class="hero__text text-body text-dark-blue">{{ $subtitle }}</p>
            @endif
            
            @if(count($ctas) > 0)
                <div class="hero__btn">
                    @foreach($ctas as $cta)
                        <a class="btn-icon" href="{{ $cta['url'] }}">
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
                    @endforeach
                </div>
            @endif
            
            <a class="hero__scroll" href="#projects">
                <span class="btn-square hero__scroll-btn">
                    <span class="btn-square__track">
                        <svg class="ui-icon" role="presentation" aria-hidden="true">
                            <use xlink:href="#icon-arrow-down"></use>
                        </svg>
                        <svg class="ui-icon" role="presentation" aria-hidden="true">
                            <use xlink:href="#icon-arrow-down"></use>
                        </svg>
                    </span>
                </span>
                <span class="text-button">{{ _t('ui.about.scroll', 'Гортай') }}</span>
            </a>
        </div>
        <aside class="hero__aside">
            <div class="hero__stats">
                @foreach($stats as $stat)
                    <div class="hero__stat">
                        <div class="hero__stat-num">
                            <span class="text-h1 text-brand-4" data-hero-count="{{ $stat['value'] ?? '' }}">{{ $stat['value'] ?? '' }}</span>
                            @if(!empty($stat['unit']))
                                <span class="hero__stat-unit text-h2 text-brand-4">{{ $stat['unit'] }}</span>
                            @endif
                        </div>
                        <p class="hero__stat-label text-body-medium text-gray">{{ $stat['label'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </aside>
    </div>
</section>
