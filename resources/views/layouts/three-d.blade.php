<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-mode="{{ (request()->getHost() === 'localhost' || filter_var(request()->getHost(), FILTER_VALIDATE_IP) !== false) ? 'local' : 'prod' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', '3D Admin'))</title>

    @if($faviconUrl ?? null)
        <link rel="icon" href="{{ $faviconUrl }}" @if($faviconMime ?? null) type="{{ $faviconMime }}" @endif>
    @endif

    {{-- $s3dHot: чи запущено Vite dev-сервер (`npm run dev` створює public/hot). --}}
    @php($s3dHot = file_exists(public_path('hot')))

    @if ($s3dHot)
        {{-- Dev: JS+SCSS з Vite dev-сервера → працює hot reload (HMR). --}}
        @vite('resources/s3d/s3d/scripts/index-app.js')
    @else
        {{-- Prod: зібрані файли з public/build/assets/s3d (без залежності від
             manifest). Шлях має збігатися з тим, куди пише Vite: buildDirectory
             'build' з laravel-vite-plugin + entryFileNames/assetFileNames
             'assets/s3d/...' у vite.config.js. --}}
        <link rel="stylesheet" href="{{ asset('build/assets/s3d/styles/s3d.min.css') }}">
        <link rel="stylesheet" href="{{ asset('build/assets/s3d/styles/s3d.min2.css') }}">
    @endif

    @stack('head_scripts')
    @stack('styles')
</head>
<body class="@yield('body_class')">
    @yield('content')
    @stack('scripts')

    @unless ($s3dHot)
        <script type="module" src="{{ asset('build/assets/s3d/scripts/index-app.js') }}"></script>
    @endunless
</body>
</html>
