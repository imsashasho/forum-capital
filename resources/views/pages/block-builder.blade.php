@extends('layouts.app')

@section('body_class', 'page-block-builder')

@section('content')
    @if(!empty($showLocaleFallbackNotice))
        <div class="locale-fallback-notice">
            {{ _t('ui.pages.locale_fallback_notice') }}
        </div>
    @endif

    @foreach($renderedBlocks as $block)
        {!! $block !!}
    @endforeach
@endsection
