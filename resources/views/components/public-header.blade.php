<header class="relative z-30 border-b border-slate-200 bg-white">
    <nav aria-label="Primary navigation" class="public-wrap flex min-h-16 items-center justify-between gap-3 py-3">
        <x-brand />
        <div class="flex items-center gap-1 text-sm font-semibold sm:gap-4">
            <a href="{{ route('listings.index') }}" wire:navigate class="page-header__login hidden sm:inline-flex">Browse items</a>
            @auth
                <a href="{{ route(auth()->user()->dashboardRouteName()) }}" wire:navigate class="ui-button ui-button--primary">Dashboard</a>
                <livewire:layout.account-menu />
            @else
                <a href="{{ route('login') }}" wire:navigate class="page-header__login">Log in</a>
                <a href="{{ route('register') }}" wire:navigate class="ui-button ui-button--primary">Get started</a>
            @endauth
        </div>
    </nav>
</header>
