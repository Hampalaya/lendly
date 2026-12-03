<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="relative shrink-0" x-data="{ open: false }" x-id="['account-dropdown']"
     @profile-updated.window="$wire.$refresh()" @click.outside="open = false"
     @focusout="if (!$el.contains($event.relatedTarget)) open = false"
     @keydown.escape="if (open) { open = false; $refs.trigger.focus(); $event.stopPropagation() }">
    @auth
        @php($user = auth()->user())
        <button type="button" x-ref="trigger" @click="open = !open"
                @keydown.arrow-down.prevent="open = true; $nextTick(() => $refs.profile.focus())"
                aria-label="{{ __('Account menu') }}" title="{{ __('Account menu') }}"
                :aria-controls="$id('account-dropdown')" :aria-expanded="open"
                class="page-header__icon group">
            <span aria-hidden="true" class="relative grid h-8 w-8 place-items-center overflow-hidden rounded-full border border-blue-200 bg-blue-100 text-sm font-bold leading-none text-blue-800 group-hover:border-blue-500">
                {{ Str::of($user->name)->trim()->substr(0, 1)->upper() }}
                @if ($user->avatar_path)
                    <img wire:key="header-avatar-{{ $user->avatar_path }}" src="{{ $user->avatarUrl() }}" alt=""
                         x-on:error="$el.style.display = 'none'" class="absolute inset-0 h-full w-full object-cover" />
                @endif
            </span>
        </button>

        <div x-show="open" x-cloak x-transition.opacity :id="$id('account-dropdown')"
             class="absolute right-0 top-full z-50 mt-2 w-56 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl">
            <p class="mb-1 break-words border-b border-slate-200 px-3 py-2.5 text-sm font-bold text-slate-900">{{ $user->name }}</p>
            <a href="{{ route('profile') }}" wire:navigate x-ref="profile" @click="open = false"
               class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-blue-50 focus-visible:bg-blue-50">
                <x-icon name="user-circle" class="h-5 w-5" aria-hidden="true" /> {{ __('Profile') }}
            </a>
            <button type="button" wire:click="logout" wire:loading.attr="disabled" wire:target="logout"
                    class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-blue-50 focus-visible:bg-blue-50 disabled:opacity-60">
                <x-icon name="logout" class="h-5 w-5" aria-hidden="true" /> {{ __('Log out') }}
            </button>
        </div>
    @endauth
</div>
