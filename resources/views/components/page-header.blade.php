@props(['eyebrow' => null, 'title', 'subtitle' => null, 'maxWidth' => 'w-full', 'panel' => false])

@php($showCart = auth()->check() && ! auth()->user()->isAdmin() && auth()->user()->activeInterface() === 'renter')

<header {{ $attributes->class(['page-header', 'page-header--panel' => $panel]) }}>
    <div class="page-header__inner">
        <button type="button" @click="$dispatch('toggle-sidebar')" aria-controls="workspace-navigation" aria-label="Open navigation" class="page-header__menu">
            <x-icon name="menu" class="h-5 w-5" aria-hidden="true" />
        </button>
        <div class="page-header__copy {{ $maxWidth }}">
            @if ($eyebrow)
                <p class="page-header__eyebrow">{{ $eyebrow }}</p>
            @endif
            <h1 class="page-header__title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="page-header__subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        <nav class="page-header__actions" aria-label="{{ auth()->check() ? 'Account shortcuts' : 'Account access' }}">
            @auth
                <x-page-account-shortcuts :show-cart="$showCart" />
            @else
                <a href="{{ route('login') }}" wire:navigate class="page-header__login">Log in</a>
                <a href="{{ route('register') }}" wire:navigate class="ui-button ui-button--primary">Join Lendly</a>
            @endauth
        </nav>

        @if (isset($actions) || isset($shortcuts))
            <div class="page-header__task">{{ $shortcuts ?? $actions }}</div>
        @endif
    </div>
</header>
