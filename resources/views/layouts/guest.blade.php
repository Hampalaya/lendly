<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Lendly') }} — {{ request()->routeIs('register') ? 'Create your account' : 'Welcome back' }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/lendly-icon.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php($isLogin = request()->routeIs('login'))
    @php($isRegister = request()->routeIs('register'))
    <body class="bg-white font-sans text-slate-900 antialiased">
        <a href="#account-form" class="skip-link">Skip to account form</a>
        @auth
            <x-public-header />
        @endauth
        <main @class(['auth-layout', 'auth-layout--login' => $isLogin, 'auth-layout--register' => $isRegister])>
            @unless ($isRegister)
                <aside class="auth-photo">
                    <img src="{{ asset('images/rental-hero.png') }}" alt="" />
                    @if ($isLogin)
                        <x-brand class="auth-photo__brand" />
                    @endif
                    <div class="auth-photo__copy">
                        <p class="section-kicker">Neighborhood rentals</p>
                        <p>Borrow what you need.<br>Share what you have.</p>
                    </div>
                </aside>
            @endunless
            <section id="account-form" tabindex="-1" class="auth-content">
                <div class="w-full {{ $isRegister ? 'max-w-2xl' : 'max-w-md' }}">
                    @if ($isRegister)
                        <a href="{{ route('login') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                            <x-icon name="chevron-down" class="h-4 w-4 rotate-90" aria-hidden="true" /> Back to login
                        </a>
                    @endif
                    @guest
                        <x-brand class="auth-content__brand mb-6" />
                    @endguest
                    {{ $slot }}
                </div>
            </section>
        </main>
    </body>
</html>
