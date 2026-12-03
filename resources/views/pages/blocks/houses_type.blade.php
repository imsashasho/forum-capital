@props(['block' => []])

@php
    $data = $block['data'] ?? [];
    $titleTop = $data['title_top'] ?? null;
    $titleBottom = $data['title_bottom'] ?? null;
    $subtitle = $data['subtitle'] ?? null;
    $houses = $data['houses'] ?? [];
@endphp

<section class="page-block page-block-houses-type" id="block-{{ $block['id'] ?? 'houses' }}">
    <div class="container">
        @if($titleTop)
            <div class="houses-type-title-top">{{ $titleTop }}</div>
        @endif
        @if($titleBottom)
            <h2 class="houses-type-title-bottom">{{ $titleBottom }}</h2>
        @endif
        @if($subtitle)
            <p class="houses-type-subtitle">{{ $subtitle }}</p>
        @endif

        @if(!empty($houses))
            <div class="houses-list">
                @foreach($houses as $index => $house)
                    <div class="house-card">
                        <h3>{{ $house['title'] ?? '' }}</h3>
                        <div class="house-text">{{ $house['text'] ?? '' }}</div>
                        @if(!empty($house['specs']))
                            <ul class="house-specs">
                                @foreach($house['specs'] as $key => $val)
                                    <li><strong>{{ $key }}:</strong> {{ $val }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if(!empty($house['floor_plan_gallery']))
                            <div class="floor-plan-gallery" data-houses-popup-template="house-{{ $index }}-floor-plan">
                                <span>Floor Plan</span>
                                @foreach($house['floor_plan_gallery'] as $img)
                                    <img src="{{ Storage::url($img) }}" alt="Floor Plan">
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
