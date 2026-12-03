@extends('layouts.three-d')

@section('title', '3D Module')
@section('body_class', 'page-three-d')

@section('content')
    <div class="page__content">
        <div class="js-s3d__slideModule s3d__slideModule scroll">
            <div class="s3d__flyby-container" id="js-s3d__wrapper"></div>
        </div>
    </div>

    <div class="js-s3d-flat__buttons-type" style="display: none;"></div>

    @if(!empty($aiAgentEnabled))
        @include('three-d.partials.ai-agent-widget')
    @endif
    @if(!empty($aiAgentEnabled))
        <link rel="stylesheet" href="{{ versioned_asset('modules/ai-agent/styles.css') }}">
        <style>
            #ai-chat {
                --ai-accent-1: {{ $aiAgentConfig['accentColor1'] ?? '#4f46e5' }};
                --ai-accent-2: {{ $aiAgentConfig['accentColor2'] ?? '#2365f3' }};
            }
        </style>
        <script>
            window.aiAgentConfig = @json($aiAgentConfig ?? ['voiceLang' => 'uk-UA']);
        </script>
        <script defer src="{{ versioned_asset('modules/ai-agent/ui-helpers.js') }}"></script>
        <script defer src="{{ versioned_asset('modules/ai-agent/chat-ui.js') }}"></script>
        <script defer src="{{ versioned_asset('modules/ai-agent/script.js') }}"></script>
        <script defer src="{{ versioned_asset('modules/ai-agent/wake-word.js') }}"></script>
        <script defer src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
        <script defer src="{{ versioned_asset('modules/ai-agent/sphere-toggle.js') }}"></script>
    @endif
@endsection

