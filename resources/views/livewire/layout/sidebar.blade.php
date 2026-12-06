<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    // Reject calls from stale pages; demo account impersonation is retired.
    public function switchDemoUser(string $role): void
    {
        abort(403);
    }

    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div
    class="app-sidebar"
    x-data="workspaceNavigation"
    @toggle-sidebar.window="open = !open"
    @close-sidebar.window="open = false">
    <!-- Mobile overlay -->
    <div x-show="open" x-transition.opacity @click="open = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" style="display: none;"></div>

    <aside id="workspace-navigation" x-trap.noscroll="open" @keydown.escape="open = false"
        :class="[open ? 'translate-x-0' : 'invisible -translate-x-full lg:visible lg:translate-x-0', collapsed ? 'lg:w-20' : 'lg:w-60']"
        class="fixed inset-y-0 left-0 z-40 flex w-60 max-w-[calc(100vw-5rem)] shrink-0 flex-col overflow-visible workspace-rail border-r transition-transform duration-200 ease-in-out lg:translate-x-0 lg:transition-[width]">
        <div class="relative flex h-20 shrink-0 items-center justify-between border-b border-white/10 px-4" :class="collapsed && 'lg:justify-center lg:px-0'">
            <button type="button" @click="toggleSidebar()" :aria-label="toggleLabel" :title="toggleLabel"
                    :aria-expanded="isDesktop ? !collapsed : open" aria-controls="workspace-navigation"
                    class="group flex min-h-11 min-w-0 items-center gap-2.5 rounded-xl text-left">
                <span class="relative grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white group-hover:bg-transparent group-focus-visible:bg-transparent">
                    <img src="{{ asset('images/lendly-icon.png') }}" width="32" height="32" alt="" class="h-8 w-8 object-contain transition-opacity group-hover:opacity-0 group-focus-visible:opacity-0" />
                    <x-icon name="sidebar-toggle" class="absolute h-6 w-6 text-[var(--action-icon-color)] opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
                            ::class="collapsed && isDesktop && 'rotate-180'" aria-hidden="true" />
                </span>
                <span class="min-w-0" :class="collapsed && 'lg:hidden'">
                    <span class="block text-2xl font-extrabold leading-7 tracking-tight text-white">Lendly</span>
                    <span class="block truncate text-xs font-medium leading-4 tracking-wide text-slate-300">{{ auth()->check() ? (auth()->user()->isAdmin() ? __('Admin interface') : ucfirst(auth()->user()->activeInterface()).' interface') : __('Rent · Share · Earn') }}</span>
                </span>
            </button>
            <button type="button" @click="open = false" class="rounded-md p-1 text-slate-300 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Close sidebar">
                <x-icon name="x-mark" class="h-4 w-4" />
            </button>
        </div>

        @if (auth()->check() && ! auth()->user()->isAdmin())
            <form method="POST" action="{{ route('interface.switch') }}" class="border-b border-white/10 px-3 py-3">
                @csrf
                <input type="hidden" name="interface" value="{{ auth()->user()->activeInterface() === 'owner' ? 'renter' : 'owner' }}" />
                <button type="submit" class="flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-white/20 bg-white/10 px-2 text-sm font-semibold text-white hover:bg-white/20 disabled:opacity-60" aria-label="Switch to {{ auth()->user()->activeInterface() === 'owner' ? 'renter' : 'owner' }} interface" title="Switch interface">
                    <span aria-hidden="true">⇄</span><span :class="collapsed && 'lg:hidden'">Switch to {{ auth()->user()->activeInterface() === 'owner' ? 'renter' : 'owner' }}</span>
                </button>
            </form>
        @endif

        <nav aria-label="Workspace navigation" class="flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 py-4">
            @auth
            <x-sidebar-link :href="route(auth()->user()->dashboardRouteName())" :active="request()->routeIs('*.dashboard') || request()->routeIs('dashboard')" icon="home" wire:navigate>
                {{ __('Dashboard') }}
            </x-sidebar-link>
            @endauth

            @if (! auth()->check() || (! auth()->user()->isAdmin() && auth()->user()->activeInterface() === 'renter'))
            <x-sidebar-link :href="route('listings.index')" :active="request()->routeIs('listings.*') && ! request()->routeIs('listings.message', 'listings.contact')" icon="search" wire:navigate>
                {{ __('Browse') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('map')" :active="request()->routeIs('map')" icon="map-pin" wire:navigate>
                {{ __('Map') }}
            </x-sidebar-link>
            @endif

            @auth
            @if (auth()->user()->activeInterface() === 'renter')
            <p class="flex items-center gap-1.5 px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-400" :class="collapsed && 'lg:hidden'">
                Renting
            </p>
            <x-sidebar-link :href="route('renter.cart.index')" :active="request()->routeIs('renter.cart.*')" icon="cart" wire:navigate>
                {{ __('My Cart') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('renter.rental-requests.index')" :active="request()->routeIs('renter.rental-requests.*')" icon="inbox" wire:navigate>
                {{ __('My Requests') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('renter.rentals.index')" :active="request()->routeIs('renter.rentals.*')" icon="archive" wire:navigate>
                {{ __('My Rentals') }}
            </x-sidebar-link>
            @endif

            @if (auth()->user()->activeInterface() === 'owner')
            <p class="flex items-center gap-1.5 px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-400" :class="collapsed && 'lg:hidden'">
                Owning
            </p>
            <x-sidebar-link :href="route('owner.listings.index')" :active="request()->routeIs('owner.listings.*')" icon="tag" wire:navigate>
                {{ __('My Listings') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('owner.rental-requests.index')" :active="request()->routeIs('owner.rental-requests.*')" icon="inbox" wire:navigate>
                {{ __('Rental Requests') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('owner.rentals.index')" :active="request()->routeIs('owner.rentals.*')" icon="archive" wire:navigate>
                {{ __('My Rentals') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('owner.payments.settings')" :active="request()->routeIs('owner.payments.*')" icon="calculator" wire:navigate>
                {{ __('Payment QR') }}
            </x-sidebar-link>
            @endif

            @if (auth()->user()->isRenter() || auth()->user()->isOwner())
            <div class="mt-4 border-t border-white/10 pt-3">
                @php($unreadMessages = auth()->user()->unreadMessagesCount())
                <x-sidebar-link :href="route('messages.index')" :active="request()->routeIs('messages.*', 'listings.message', 'listings.contact', 'listing-conversations.show', 'rental-requests.chat')" icon="chat" wire:navigate>
                    {{ __('Messages') }}
                    @if ($unreadMessages > 0)
                    <x-slot:badge>{{ $unreadMessages > 9 ? '9+' : $unreadMessages }}</x-slot:badge>
                    @endif
                </x-sidebar-link>
            </div>
            @endif

            @if (auth()->user()->isAdmin())
            <p class="flex items-center gap-1.5 px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-400" :class="collapsed && 'lg:hidden'">
                Administration
            </p>
            <x-sidebar-link :href="route('admin.listings.index')" :active="request()->routeIs('admin.listings.*')" icon="list" wire:navigate>
                {{ __('Listings') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('admin.identity-submissions.index')" :active="request()->routeIs('admin.identity-submissions.*')" icon="user-circle" wire:navigate>
                {{ __('ID Reviews') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('admin.rentals.index')" :active="request()->routeIs('admin.rentals.*')" icon="archive" wire:navigate>
                {{ __('Transactions') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('admin.damage-reports.index')" :active="request()->routeIs('admin.damage-reports.*')" icon="exclamation-triangle" wire:navigate>
                {{ __('Damage Reports') }}
            </x-sidebar-link>
            <x-sidebar-link :href="route('admin.disputes.index')" :active="request()->routeIs('admin.disputes.*')" icon="scale" wire:navigate>
                {{ __('Disputes') }}
            </x-sidebar-link>
            @endif
            @endauth
        </nav>

        <div class="relative shrink-0 border-t border-white/10 p-3">
            @auth
            <button type="button" wire:click="logout" wire:loading.attr="disabled" wire:target="logout"
                    aria-label="{{ __('Log out') }}" title="{{ __('Log out') }}" class="workspace-link disabled:opacity-60"
                    :class="collapsed && 'lg:justify-center lg:px-0'">
                <x-icon name="logout" class="h-5 w-5 shrink-0" aria-hidden="true" />
                <span :class="collapsed && 'lg:hidden'">{{ __('Log out') }}</span>
            </button>
            @else
            <div class="space-y-2" :class="collapsed && 'lg:hidden'">
                <a href="{{ route('login') }}" wire:navigate class="block rounded-lg border border-white/20 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-white/10">
                    {{ __('Log in') }}
                </a>
                <a href="{{ route('register') }}" wire:navigate class="block rounded-lg bg-blue-600 px-4 py-2 text-center text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                    {{ __('Get started') }}
                </a>
            </div>

            <a href="{{ route('login') }}" wire:navigate :class="collapsed && 'lg:flex'" class="hidden items-center justify-center rounded-lg p-2 text-slate-300 hover:bg-white/10" title="{{ __('Log in') }}">
                <x-icon name="user-circle" class="h-6 w-6" />
            </a>
            @endauth
        </div>
    </aside>
</div>
