<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Lendly') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/lendly-icon.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="workspace-body font-sans text-slate-900 antialiased">
        <a href="#main-content" class="skip-link">Skip to content</a>
        <div x-data class="min-h-screen lg:flex">
            <livewire:layout.sidebar />

            <div class="min-w-0 flex-1">
                <main id="main-content" tabindex="-1">
                    <x-email-verification-reminder />
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
