<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-status="local">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <meta name="format-detection" content="telephone=no">
    <meta name="format-detection" content="date=no">
    <meta name="format-detection" content="address=no">
    <meta name="format-detection" content="email=no">
    <meta content="notranslate" name="google">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('seo_title', isset($page) ? ($page->getSeoTitleForLocale() ?? $page->getTitleForLocale() ?? config('app.name')) : config('app.name'))</title>

    @hasSection('seo_description')
        <meta name="description" content="@yield('seo_description')">
    @elseif(isset($page) && !empty($page->getSeoDescriptionForLocale()))
        <meta name="description" content="{{ $page->getSeoDescriptionForLocale() }}">
    @endif

    @if(isset($page) && !empty($page->getCanonicalForLocale()))
        <link rel="canonical" href="{{ $page->getCanonicalForLocale() }}">
    @endif

    @if(isset($page) && !empty($page->getRobotsForLocale()))
        <meta name="robots" content="{{ $page->getRobotsForLocale() }}">
    @elseif(!empty(app_setting('global_meta_robots')))
        <meta name="robots" content="{{ app_setting('global_meta_robots') }}">
    @endif

    {{-- Фавікон — лише той, що завантажений в адмінці. Статичні іконки з
         assets/static лишились від шаблону іншого проєкту, тож на них не
         посилаємось. /favicon.ico теж віддає адмінський файл (routes/web.php). --}}
    @if($faviconUrl ?? null)
        <link rel="icon" href="{{ $faviconUrl }}" @if($faviconMime ?? null) type="{{ $faviconMime }}" @endif>
        <link rel="shortcut icon" href="{{ $faviconUrl }}">
        @if(($faviconMime ?? '') !== 'image/svg+xml')
            <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
        @endif
    @endif
    <meta name="theme-color" content="#ffffff">

    <!-- CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('assets/styles/main.min.css') }}">
    @stack('styles')

    <!-- JS -->
    @if(!empty($googleMapsApiKey))
        <script>window.GOOGLE_MAPS_API_KEY = "{{ $googleMapsApiKey }}";</script>
    @endif
    <script defer src="{{ asset('assets/scripts/vendors.bundle.js') }}"></script>
    <script defer src="{{ asset('assets/scripts/index.bundle.js') }}"></script>
    <script defer src="{{ asset('assets/scripts/homepage.bundle.js') }}"></script>

    <script>
        (function() {
            var hide = ['.projects__head', '.projects__slider', '.projects__actions',
                '.about__intro', '.partners__title', '.partners__card',
                '.news__title', '.news__slider', '.news__more', '.inner__title',
                '.projects-page__tabs', '.map-section__title',
                '.projects-page__grid > *', '.news-page-list > *', '.footer__cards > *',
                '[data-reveal]'
            ];
            var hideDesktop = ['.about__grid > *'];
            var root = document.documentElement;
            var pre = function(list) {
                return '.has-anim ' + list.join(',.has-anim ');
            };
            root.classList.add('has-anim');
            var style = document.createElement('style');
            style.textContent = pre(hide) + '{opacity:0}' +
                '@media(min-width:1025px){' + pre(hideDesktop) + '{opacity:0}}';
            document.head.appendChild(style);
            window.__animFallback = setTimeout(function() {
                root.classList.remove('has-anim');
            }, 2500);
        })();
    </script>
</head>

<body class="@yield('body_class')" id="@yield('body_id', 'index')">
    @include('partials.svg-sprites')
    
    @include('partials.preloader')
    @include('partials.page-bg')

    @include('partials.header')

    <div class="page__inner">
        <div class="page__content">
            @yield('content')
        </div>
        @include('partials.footer')
    </div>

    @include('partials.modals')

    @stack('scripts')
</body>
</html>
