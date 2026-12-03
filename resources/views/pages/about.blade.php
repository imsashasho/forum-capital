@extends('layouts.app')

@section('body_class', 'about-page')

@section('body_id', 'about-page')

@section('content')
    <div class="container">
        <div class="blur-band blur-band--top" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="top"></canvas>
            <img class="blur-band__logo" src="{{ asset('assets/images/bg/watermark.svg') }}" alt="">
        </div>
        <div class="blur-band blur-band--section" style="--band-top: 60vw" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>
        <div class="blur-band blur-band--section" style="--band-top: 140vw" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>

        @include('pages.blocks.about_hero', ['block' => ['data' => $customFields['about_hero'] ?? []]])
        @include('pages.blocks.about_grid', ['block' => ['data' => $customFields['about_grid'] ?? []]])
        @include('pages.blocks.about_priorities', ['block' => ['data' => $customFields['about_priorities'] ?? []]])
        @include('pages.blocks.about_evolution', ['block' => ['data' => $customFields['about_evolution'] ?? []]])
        @include('pages.blocks.about_today', ['block' => ['data' => $customFields['about_today'] ?? []]])
    </div>
@endsection
