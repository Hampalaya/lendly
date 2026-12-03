<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Lendly') }} — Rent anything, from anyone nearby</title>
        <link rel="icon" type="image/png" href="{{ asset('images/lendly-icon.png') }}">
        <meta name="description" content="Find useful items nearby, rent for only as long as you need, or earn from the things you already own with Lendly.">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-slate-900 antialiased">
        <a href="#main-content" class="skip-link">Skip to content</a>
        <x-public-header />
        <main id="main-content" tabindex="-1">
            <section class="public-wrap home-hero" aria-labelledby="home-title">
                <div class="home-hero__copy">
                    <p class="section-kicker">Neighborhood rentals</p>
                    <h1 id="home-title">Borrow what<br>you <em>need.</em></h1>
                    <p class="home-intro">Find tools, cameras and outdoor gear to rent from people nearby. Pick it up, put it to use, then bring it back.</p>
                    <form action="{{ route('listings.index') }}" method="get" role="search" class="home-search">
                        <x-icon name="search" class="h-5 w-5 shrink-0 text-slate-500" aria-hidden="true" />
                        <label for="home-search" class="sr-only">Search rental items</label>
                        <input type="search" id="home-search" name="q" placeholder="What would you like to rent?" />
                        <button type="submit" class="ui-button ui-button--primary">Search</button>
                    </form>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <a href="{{ route('listings.index') }}" class="home-text-link">Browse all items</a>
                        <span class="mx-1 h-4 w-px bg-slate-300" aria-hidden="true"></span>
                        <a href="{{ route('map') }}" class="home-text-link"><x-icon name="map-pin" class="h-4 w-4" /> Explore the map</a>
                    </div>
                </div>
                <figure class="home-gear">
                    <img src="{{ asset('images/rental-hero-square.png') }}" alt="A drill, camera, backpack, helmet and projector arranged on display." width="720" height="720" fetchpriority="high" />
                    <figcaption>
                        <div class="home-gear__card home-gear__card--nearby animate-float-slow">
                            <span class="home-gear__icon bg-blue-100 text-blue-700"><x-icon name="map-pin" aria-hidden="true" /></span>
                            <div><strong>Right around the corner</strong><span>Search by distance</span></div>
                        </div>
                        <div class="home-gear__card home-gear__card--community animate-float-reverse">
                            <span class="home-gear__icon bg-amber-100 text-amber-800"><x-icon name="star" aria-hidden="true" /></span>
                            <div><strong>Community powered</strong><span>Rent with confidence</span></div>
                        </div>
                    </figcaption>
                </figure>
            </section>
            <section id="how-it-works" class="home-guide">
                <div class="public-wrap home-guide__inner">
                    <div>
                        <p class="section-kicker">How Lendly works</p>
                        <h2 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Renting or listing?</h2>
                    </div>
                    <div class="home-guide__steps">
                        <details open>
                            <summary>Rent an item <x-icon name="chevron-down" class="h-5 w-5" /></summary>
                            <p>Choose an available item and rental period. Send the owner a request, then follow your booking for payment and handover details.</p>
                            <a href="{{ route('listings.index') }}" class="home-text-link">Explore nearby items</a>
                        </details>
                        <details>
                            <summary>List an item <x-icon name="chevron-down" class="h-5 w-5" /></summary>
                            <p>Use the owner interface to add photos, set your rates and choose availability. Review incoming requests and arrange each handover.</p>
                            @auth
                                <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="home-text-link">Open your dashboard</a>
                            @else
                                <a href="{{ route('register') }}" class="home-text-link">Create an account</a>
                            @endauth
                        </details>
                    </div>
                </div>
            </section>
        </main>
        <footer class="public-wrap flex flex-wrap items-center justify-between gap-4 py-6 text-sm text-slate-600">
            <x-brand /><p>&copy; {{ date('Y') }} Lendly</p>
        </footer>
    </body>
</html>
