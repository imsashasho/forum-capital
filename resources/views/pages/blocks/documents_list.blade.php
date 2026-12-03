<div class="block-documents-list">
    @if(!empty($block['data']['title']))
        <h3>{{ $block['data']['title'] }}</h3>
    @endif
    @if(!empty($block['data']['items']))
        <ul>
            @foreach($block['data']['items'] as $item)
                <li>
                    <span>{{ $item['title'] ?? '' }}</span>
                    @if(!empty($item['description']))
                        <p>{{ $item['description'] }}</p>
                    @endif
                    @if(!empty($item['file']))
                        <a href="{{ Storage::url($item['file']) }}">Download</a>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
