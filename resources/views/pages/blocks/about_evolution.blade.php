@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? 'Еволюція досвіду';
    $subtitle = $data['subtitle'] ?? 'Шлях до Forum Capital';
    $items = $data['items'] ?? [];
@endphp
<section class="evolution" id="evolution">
    <div class="evolution__head">
        <h2 class="evolution__title text-h1">{{ $title }}</h2>
        @if($subtitle)
            <p class="evolution__subtitle text-h3 text-gray">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="evolution__body">
        <span class="evolution__wave" aria-hidden="true"></span>
        <ol class="evolution__list">
            @foreach($items as $item)
                @php
                    $year = $item['year'] ?? '';
                    $desc = $item['desc'] ?? '';
                    $image = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($item['image'] ?? null);
                @endphp
                <li class="evolution-item">
                    <div class="evolution-item__media">
                        @if($image)
                            <img class="evolution-item__img" src="{{ $image }}" alt="" loading="lazy">
                        @endif
                        <span class="evolution-item__tint" aria-hidden="true"></span>
                    </div>
                    <div class="evolution-item__text">
                        <p class="evolution-item__year text-h3">{{ $year }}</p>
                        <p class="evolution-item__desc text-body">{{ $desc }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
