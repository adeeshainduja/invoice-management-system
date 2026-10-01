<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Quotation & Invoice System')</title>

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    @yield('styles')

    <style>
        /* SPA Navigation Progress Bar */
        .spa-loading-bar {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(90deg, #2563eb, #3b82f6, #60a5fa);
            z-index: 999999;
            opacity: 0;
            transition: width 0.3s ease, opacity 0.2s ease;
            pointer-events: none;
        }
        .spa-loading-bar.is-loading {
            opacity: 1;
            width: 75%;
            transition: width 1.2s cubic-bezier(0.1, 0.5, 0.1, 1);
        }
        .spa-loading-bar.is-finished {
            opacity: 1;
            width: 100%;
            transition: width 0.15s ease, opacity 0.3s ease 0.15s;
        }
        #page-content.spa-loading {
            opacity: 0.6;
            transition: opacity 0.15s ease;
            pointer-events: none;
        }
    </style>

    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div id="spa-loading-bar" class="spa-loading-bar"></div>

@include('partials.sidebar')

<div class="page content-wrapper">
    @include('partials.topbar')

    <main id="page-content" class="@yield('main_class')">
        @yield('content')
    </main>
</div>

<div id="page-scripts-container" style="display:none;">
    @yield('scripts')
</div>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>
<script src="{{ asset('js/spa-navigation.js') }}"></script>
</body>
</html>
