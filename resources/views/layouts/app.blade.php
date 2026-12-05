<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark" class="h-full scroll-smooth dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Fincab — Control Presupuestario y Priorización de Deudas' }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <!-- Styles & Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full w-full max-w-full overflow-x-hidden bg-zinc-950 text-zinc-100 antialiased font-sans touch-callout-none">
        <div class="min-h-screen-safe w-full max-w-full overflow-x-hidden flex flex-col justify-between">
            <main class="flex-1 flex flex-col w-full max-w-full overflow-x-hidden">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </body>
</html>
