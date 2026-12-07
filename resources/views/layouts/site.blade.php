<!doctype html>
<html lang="ru">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        document.documentElement.classList.add('js');
    </script>
    @include('partials.seo')
    @include('partials.json-ld')
    @stack('structured')

    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link rel="preload" href="{{ asset('fonts/gothampro.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/gothampro_bold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/cormorant-infant-cyrillic.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/montserrat-cyrillic.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/site/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site/pages.css') }}">
    @stack('head')
</head>

<body class="@yield('body_class')">
    <a class="skip-link" href="#main">Перейти к содержанию</a>

    @include('partials.header')

    @include('partials.flash')

    <main id="main">
        @hasSection('breadcrumbs')
            <div class="container">
                @yield('breadcrumbs')
            </div>
        @endif

        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.to-top')
    @include('partials.cookie-consent')

    <script src="{{ asset('js/site/app.js') }}" defer></script>
    @stack('scripts')
</body>

</html>
