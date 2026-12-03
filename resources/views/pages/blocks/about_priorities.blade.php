@php
    $data = $block['data'] ?? [];
    $title = $data['title'] ?? 'Наші фундаментальні пріоритети:';
    $items = $data['items'] ?? [];
@endphp
<div class="divider" aria-hidden="true">
    <span class="divider__line"></span>
    <svg class="ui-icon divider__sign" role="presentation" aria-hidden="true">
        <use xlink:href="#icon-logo-sign"></use>
    </svg>
    <span class="divider__line"></span>
</div>

<section class="priorities" id="priorities">
    <h2 class="priorities__title text-h1">{{ $title }}</h2>
    <div class="priorities__grid">
        @foreach($items as $item)
            @php
                $itemTitle = $item['title'] ?? '';
                $itemText = $item['text'] ?? '';
                $itemImage = \App\Modules\Shared\Support\Media\BlockAssetUrl::resolve($item['image'] ?? null);
            @endphp
            <article class="priority-card">
                <div class="priority-card__media">
                    @if($itemImage)
                        <img class="priority-card__img" src="{{ $itemImage }}" alt="{{ $itemTitle }}" loading="lazy">
                    @endif
                    <span class="priority-card__tint" aria-hidden="true"></span>
                </div>
                <div class="priority-card__body">
                    <h3 class="priority-card__title text-h3 text-brand-4">{{ $itemTitle }}</h3>
                    <p class="priority-card__text text-body text-dark-blue">{{ $itemText }}</p>
                </div>
            </article>
        @endforeach
    </div>
</section>
