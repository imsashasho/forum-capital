<div class="block-hero">
    @if(!empty($block['data']['title']))
        <h2>{{ $block['data']['title'] }}</h2>
    @endif
    @if(!empty($block['data']['subtitle']))
        <p>{{ $block['data']['subtitle'] }}</p>
    @endif
</div>
