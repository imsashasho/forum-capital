<div class="block-rich-text">
    @if(!empty($block['data']['title']))
        <h3>{{ $block['data']['title'] }}</h3>
    @endif
    @if(!empty($block['data']['content_html']))
        {!! $block['data']['content_html'] !!}
    @endif
</div>
