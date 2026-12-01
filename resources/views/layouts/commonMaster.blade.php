<!DOCTYPE html>
@php
    use App\Models\Configuracion;
    $menuFixed =
        $configData['layout'] === 'vertical'
            ? $menuFixed ?? ''
            : ($configData['layout'] === 'front'
                ? ''
                : $configData['headerType']);
    $navbarType =
        $configData['layout'] === 'vertical'
            ? $configData['navbarType'] ?? ''
            : ($configData['layout'] === 'front'
                ? 'layout-navbar-fixed'
                : '');
    $isFront = ($isFront ?? '') == true ? 'Front' : '';
    $contentLayout = isset($container) ? ($container === 'container-xxl' ? 'layout-compact' : 'layout-wide') : '';
    $configuracion=Configuracion::find(1);
@endphp

<html lang="{{ session()->get('locale') ?? app()->getLocale() }}"
    class="{{ $configData['style'] }}-style {{ $contentLayout ?? '' }} {{ $navbarType ?? '' }} {{ $menuFixed ?? '' }} {{ $menuCollapsed ?? '' }} {{ $menuFlipped ?? '' }} {{ $menuOffcanvas ?? '' }} {{ $footerFixed ?? '' }} {{ $customizerHidden ?? '' }}"
    dir="{{ $configData['textDirection'] }}" data-theme="{{ $configData['theme'] }}"
    data-assets-path="{{ asset('/assets') . '/' }}" data-base-url="{{ url('/') }}" data-framework="laravel"
    data-template="{{ $configData['layout'] . '-menu-' . $configData['themeOpt'] . '-' . $configData['styleOpt'] }}"
    data-style="{{ $configData['styleOptVal'] }}">

<head>
    <meta charset="utf-8" />

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>@yield('title') |
        {{ config('variables.templateName') ? config('variables.templateName') : 'TemplateName' }} -
        {{ config('variables.templateSuffix') ? config('variables.templateSuffix') : 'TemplateSuffix' }}
    </title>
    <meta name="description"
        content="{{ config('variables.templateDescription') ? config('variables.templateDescription') : '' }}" />
    <meta name="keywords"
        content="{{ config('variables.templateKeyword') ? config('variables.templateKeyword') : '' }}">


    <!-- laravel CRUD token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Canonical SEO -->
    <link rel="canonical" href="{{ config('variables.productPage') ? config('variables.productPage') : '' }}">
    @php
        $pwaCacheVersion = substr(md5(implode('|', [
            (string) ($configuracion?->nombre_app_personalizado ?? ''),
            (string) ($configuracion?->favicon_app ?? ''),
            (string) ($configuracion?->logo_app ?? ''),
            (string) ($configuracion?->logo_app_negro ?? ''),
            (string) ($configuracion?->updated_at ?? ''),
        ])), 0, 8);
    @endphp
    <!-- Favicon -->
     @if ($configuracion && $configuracion->logo_personalizado && $configuracion->favicon_app)
    <link rel="icon" type="image/x-icon" href="{{ tenant_asset('img/branding/'.$configuracion->favicon_app) }}?v={{ $pwaCacheVersion }}" />
  @else
    <link rel="icon" type="image/x-icon" href="{{ Storage::disk('global_media')->url('favicon-redil.ico') }}?v={{ $pwaCacheVersion }}" />
  @endif

    <!-- PWA Config (Estrategia Segura) -->
    <meta name="theme-color" content="{{ config('variables.templateNameColor') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('variables.templateName') }}">
    <link rel="apple-touch-icon" href="{{ url('/pwa-icon.png') }}?v={{ $pwaCacheVersion }}">
    <link rel="manifest" href="{{ url('/manifest.json') }}?v={{ $pwaCacheVersion }}">
    <script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4="
        crossorigin="anonymous"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">


    <!-- Include Styles -->
    <!-- $isFront is used to append the front layout styles only on the front layout otherwise the variable will be blank -->
    @include('layouts/sections/styles' . $isFront)

    <!-- Include Scripts for customizer, helper, analytics, config -->
    <!-- $isFront is used to append the front layout scriptsIncludes only on the front layout otherwise the variable will be blank -->
    @include('layouts/sections/scriptsIncludes' . $isFront)

    @livewireStyles
    @livewireScripts
    <link rel="stylesheet" href="{{ asset('storage/' . (tenant('id') ?? 'global') . '/theme/_custom-variables.css') }}"
        data-navigate-track="reload">
</head>

<body>

    <!-- Layout Content -->
    @yield('layoutContent')
    <!--/ Layout Content -->

    @if (auth()->check() && empty($isFront))
        @include('layouts/sections/navbar/modal-cambiar-contrasena')
        @can('personas.opcion_auto_dar_de_baja')
            @include('layouts/sections/navbar/modal-auto-baja')
        @endcan
    @endif



    <!-- Include Scripts -->
    <!-- $isFront is used to append the front layout scripts only on the front layout otherwise the variable will be blank -->
    @include('layouts/sections/scripts' . $isFront)
    <!-- Stack for additional scripts -->
    @stack('scripts')

    <!-- PWA Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.redilServiceWorkerRegistration = navigator.serviceWorker
                .register('/sw.js?v=6', { updateViaCache: 'none' })
                .catch(() => null);
        }
    </script>
    @auth
        <script>window.VAPID_PUBLIC_KEY = @js(filled(config('webpush.vapid.private_key')) ? config('webpush.vapid.public_key') : null);</script>
        <script src="{{ asset('assets/js/pwa-push.js') }}?v=8"></script>
    @endauth
</body>

</html>
