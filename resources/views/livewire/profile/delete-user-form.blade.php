<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        Auth::user()->closeAccount();
        $logout();

        $this->redirect('/', navigate: true);
    }

    public function clearForm(): void
    {
        $this->reset('password');
        $this->resetValidation();
    }
}; ?>

<div id="profile-account">
    @php($accountError = session('errors')?->first('account'))
    <x-profile-action-dialog id="confirm-user-deletion" label="Delete account" trigger-label="Delete" icon="trash" danger :show="(bool) $accountError">
        @if (auth()->user()->google_id)
            <form id="confirm-google-account-deletion" method="POST" action="{{ route('profile.delete-with-google') }}">
                @csrf
            </form>
        @endif
        <form wire:submit="deleteUser">
            <p class="text-sm leading-6 text-slate-600">
                Deleting your account removes your profile and listings. Other members keep their shared rental and conversation history.
                Settle all requests, rentals, deposits, damage claims, and disputes first. Download any information you wish to keep.
            </p>
            <p class="mt-3 text-sm font-medium text-slate-700">
                @if (auth()->user()->google_id)
                    {{ __('Confirm with your Lendly password or your linked Google account.') }}
                @else
                    {{ __('Enter your password to confirm account deletion.') }}
                @endif
            </p>

            <div class="mt-6">
                <x-input-label required for="delete_account_password" value="{{ __('Password') }}" />

                <x-password-input
                    wire:model="password"
                    id="delete_account_password"
                    name="password"
                    type="password"
                    class="mt-2 block min-h-11 w-full"
                    autocomplete="current-password"
                    required
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                <x-input-error :messages="$errors->get('account') ?: $accountError" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                <x-secondary-button class="min-h-11" x-on:click="$refs.dialog.close()">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="min-h-11" wire:loading.attr="disabled" wire:target="deleteUser">
                    {{ __('Delete Account') }}
                </x-danger-button>
                @if (auth()->user()->google_id)
                    <x-danger-button form="confirm-google-account-deletion" class="min-h-11">
                        {{ __('Delete with Google') }}
                    </x-danger-button>
                @endif
            </div>
        </form>
    </x-profile-action-dialog>
</div>
