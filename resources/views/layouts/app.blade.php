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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Global SweetAlert notification helper
    window.showAppAlert = function(type, title, text) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: type,
                title: title,
                text: text,
                confirmButtonColor: '#1f73df',
                confirmButtonText: 'OK',
            });
        } else {
            alert(title + (text ? '\n' + text : ''));
        }
    };

    @if(session('success'))
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: {!! json_encode(session('success')) !!},
                confirmButtonColor: '#1f73df',
                timer: 3500,
                timerProgressBar: true
            });
        });
    @endif

    @if(session('error'))
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: {!! json_encode(session('error')) !!},
                confirmButtonColor: '#dc2626'
            });
        });
    @endif

    @if($errors->any())
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Action Failed',
                html: {!! json_encode('<div style="text-align: left; font-size: 13.5px;"><ul style="padding-left: 20px; margin: 8px 0;">' . implode('', array_map(fn($e) => '<li>' . e($e) . '</li>', $errors->all())) . '</ul></div>') !!},
                confirmButtonColor: '#dc2626'
            });
        });
    @endif
</script>
<script src="{{ asset('js/spa-navigation.js') }}"></script>
</body>
</html>
