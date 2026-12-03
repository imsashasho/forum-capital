@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? 'Наші партнери';
    $items = !empty($data['items']) ? $data['items'] : [
        ['image' => 'assets/images/partners/masterbud.png'],
        ['image' => 'assets/images/partners/budcapital.svg'],
        ['image' => 'assets/images/partners/bigroup.svg'],
        ['image' => 'assets/images/partners/gerb.svg'],
        ['image' => 'assets/images/partners/zavod.png'],
        ['image' => 'assets/images/partners/rezult.svg'],
        ['image' => 'assets/images/partners/partner7.png'],
    ];
@endphp

<section class="partners" id="partners">
    <img class="partners__sign" src="{{ asset('assets/images/partners/sign.svg') }}" alt="" aria-hidden="true" data-parallax data-parallax-type="smooth" data-speed="0.3" data-y-percent="-12">
    
    @if($title)
        <h2 class="partners__title text-h1">{{ $title }}</h2>
    @endif
    
    @if(count($items) > 0)
        <div class="partners__card">
            <button class="arrow-btn arrow-btn--left partners__arrow" type="button" aria-label="{{ _t('ui.common.back', 'Назад') }}" data-partners-prev>
                <span class="arrow-btn__track">
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                </span>
            </button>
            <div class="partners__slider swiper" data-partners-swiper>
                <div class="swiper-wrapper">
                    @foreach($items as $item)
                        @php
                            $image = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($item['image'] ?? null) ?? '';
                        @endphp
                        @if($image)
                            <div class="swiper-slide partners__logo">
                                <img class="partners__img" src="{{ $image }}" alt="{{ $title }}" loading="lazy">
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
            <button class="arrow-btn arrow-btn--right partners__arrow" type="button" aria-label="{{ _t('ui.common.next', 'Вперед') }}" data-partners-next>
                <span class="arrow-btn__track">
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                    <svg class="ui-icon" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                </span>
            </button>
        </div>
    @endif
</section>
