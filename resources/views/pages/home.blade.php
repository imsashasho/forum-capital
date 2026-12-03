@extends('layouts.app')

@section('body_class', 'index')

@section('content')
    @if(!empty($showLocaleFallbackNotice))
        <div class="locale-fallback-notice">
            {{ __('ui.pages.locale_fallback_notice') }}
        </div>
    @endif

    <div class="container">
        <div class="blur-band blur-band--section blur-band--home-top" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>
        <div class="blur-band blur-band--section blur-band--home-bottom" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>
        
        @include('pages.blocks.home_hero', ['block' => ['data' => $customFields['home_hero'] ?? []]])
        @include('pages.blocks.home_projects', ['block' => ['data' => $customFields['home_projects'] ?? []]])
        @include('pages.blocks.home_about', ['block' => ['data' => $customFields['home_about'] ?? []]])
        @include('pages.blocks.home_partners', ['block' => ['data' => $customFields['home_partners'] ?? []]])
        @include('pages.blocks.home_news', ['block' => ['data' => $customFields['home_news'] ?? []]])
    </div>
@endsection
