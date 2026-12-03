@php
    $data = $block['data'] ?? [];
    $introText1 = $data['intro_text_1'] ?? '';
    $introText2 = $data['intro_text_2'] ?? '';
    $introText3 = $data['intro_text_3'] ?? '';
    $items = $data['items'] ?? [];
    // The first two cards sit side-by-side in their own "strip" wrapper in the
    // reference design; everything after that flows in the normal mosaic grid.
    $stripItems = array_slice($items, 0, 2);
    $restItems = array_slice($items, 2);
@endphp
<section class="about about--plain" id="about">
    <div class="about__intro">
        <a class="logo about__lockup logo--lg" href="{{ route('pages.home') }}" aria-label="Forum Capital">
            <span class="logo__sign"></span>
            <span class="logo__text">
                <span class="logo__col logo__col--forum"><span class="logo__word"></span><span class="logo__word"></span></span>
                <span class="logo__col logo__col--capital"><span class="logo__word"></span><span class="logo__word"></span></span>
            </span>
        </a>
        <div class="about__text">
            @if($introText1)
                <p class="text-body">{{ $introText1 }}</p>
            @endif
            @if($introText2)
                <p class="text-body">{{ $introText2 }}</p>
            @endif
            @if($introText3)
                <p class="text-body">{{ $introText3 }}</p>
            @endif
        </div>
    </div>
    <div class="about__grid">
        @if(count($stripItems) > 0)
            <div class="about__strip">
                @foreach($stripItems as $item)
                    @php
                        $stripText = $item['text'] ?? '';
                        $stripImage = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($item['image'] ?? null);
                    @endphp
                    <div class="object-card">
                        @if($stripImage)
                            <div class="object-card__media">
                                <img class="object-card__img" src="{{ $stripImage }}" alt="{{ $stripText }}" loading="lazy" />
                            </div>
                        @endif
                        <div class="object-card__caption text-body-medium">
                            <span class="btn-text">
                                <span class="btn-text__inner">
                                    <span class="btn-text__line">{{ $stripText }}</span>
                                    <span class="btn-text__line">{{ $stripText }}</span>
                                </span>
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        @foreach($restItems as $item)
            @php
                $type = $item['type'] ?? 'card';
                $text = $item['text'] ?? '';
                $image = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($item['image'] ?? null);
            @endphp
            @if($type === 'label')
                <div class="about__label">
                    <p class="text-h2">{{ $text }}</p>
                </div>
            @elseif($type === 'empty')
                <div class="about__empty"></div>
            @else
                <div class="object-card">
                    @if($image)
                        <div class="object-card__media">
                            <img class="object-card__img" src="{{ $image }}" alt="{{ $text }}" loading="lazy" />
                        </div>
                    @endif
                    <div class="object-card__caption text-body-medium">
                        <span class="btn-text">
                            <span class="btn-text__inner">
                                <span class="btn-text__line">{{ $text }}</span>
                                <span class="btn-text__line">{{ $text }}</span>
                            </span>
                        </span>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</section>
