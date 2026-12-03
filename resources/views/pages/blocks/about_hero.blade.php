@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? 'Про нас';
    $text = $data['text'] ?? '';
    $poster = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($data['poster'] ?? null) ?? asset('assets/images/hero-poster.jpg');
    $video = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($data['video'] ?? null) ?? asset('assets/images/hero.mp4');
@endphp
<section class="about-hero" id="about-hero">
    <div class="about-hero__bg">
        <video class="about-hero__video" autoplay muted loop playsinline poster="{{ $poster }}">
            <source src="{{ $video }}" type="video/mp4">
        </video>
        <span class="about-hero__overlay"></span>
    </div>
    <div class="about-hero__inner">
        <h1 class="about-hero__title text-h1">{{ $title }}</h1>
        @if($text)
            <p class="about-hero__text text-h2 text-gray">{{ $text }}</p>
        @endif
    </div>
    <a class="about-hero__scroll" href="#about">
        <span class="btn-square about-hero__scroll-btn">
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
</section>
