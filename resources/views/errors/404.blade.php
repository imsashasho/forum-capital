@extends('layouts.app')

@section('seo_title', _t('ui.error404.title'))
@section('body_class', 'not-found-page')

@section('content')
    <div class="container">
        <div class="blur-band blur-band--section" style="--band-top: -24.27vw" aria-hidden="true">
            <canvas class="blur-band__canvas" data-blob-field="section"></canvas>
        </div>
        <section class="not-found" id="not-found">
            <div class="not-found__bg">
                <img class="not-found__img" src="{{ asset('assets/images/404-bg.jpg') }}" alt="" loading="eager">
            </div>
            <div class="not-found__inner">
                <p class="not-found__code" aria-hidden="true">404</p>
                <div class="not-found__content">
                    <div class="not-found__text">
                        <h1 class="not-found__title text-h1">{{ _t('ui.error404.title') }}</h1>
                        <p class="not-found__subtitle text-h3">{{ _t('ui.error404.subtitle') }}</p>
                    </div>
                    <div class="not-found__actions">
                        <a class="btn-icon btn-icon--light" href="{{ public_localized_route('pages.home') }}">
                            <span class="btn-text text-button">
                                <span class="btn-text__inner">
                                    <span class="btn-text__line">{{ _t('ui.error404.home') }}</span>
                                    <span class="btn-text__line">{{ _t('ui.error404.home') }}</span>
                                </span>
                            </span>
                            <span class="btn-icon__box">
                                <span class="btn-icon__track">
                                    <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                                    <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-left"></use></svg>
                                </span>
                            </span>
                        </a>
                        <a class="btn-icon" href="{{ public_localized_route('projects.index') }}">
                            <span class="btn-text text-button">
                                <span class="btn-text__inner">
                                    <span class="btn-text__line">{{ _t('ui.error404.projects') }}</span>
                                    <span class="btn-text__line">{{ _t('ui.error404.projects') }}</span>
                                </span>
                            </span>
                            <span class="btn-icon__box">
                                <span class="btn-icon__track">
                                    <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                                    <svg class="ui-icon btn-icon__ico" role="presentation" aria-hidden="true"><use xlink:href="#icon-arrow-right"></use></svg>
                                </span>
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
