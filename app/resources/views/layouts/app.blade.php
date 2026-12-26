<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SnowNotes — Снежные заметки')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('static/img/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,500;0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('static/css/app.css') }}">
    @stack('styles')
</head>
<body>
    @include('layouts.partials.winter-scene')

    <header class="top-bar">
        <div class="top-actions">
            @yield('header-actions')
        </div>
    </header>

    {{-- Всплывающие уведомления --}}
    <div class="toast-stack" aria-live="polite">
        @if (session('status'))
            <div class="toast" data-auto-dismiss="3200">
                <span>❄</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="toast toast--error" role="alert">
                <strong>Не удалось бросить снежок:</strong>
                @foreach ($errors->all() as $error)
                    <span>• {{ $error }}</span>
                @endforeach
            </div>
        @endif
    </div>

    <main class="app-main">
        @yield('content')
    </main>

    <script src="{{ asset('static/js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
