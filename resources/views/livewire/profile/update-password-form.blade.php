<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);
        session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie(Auth::user()->getAuthPassword()));

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }

    public function clearForm(): void
    {
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->resetValidation();
    }
}; ?>

<div id="profile-security" class="flex items-center gap-2">
    <x-profile-action-dialog id="profile-password-dialog" :label="__('Password & security')" trigger-label="Password" icon="lock"
        x-on:password-updated.window="$refs.dialog.close()">
        <form wire:submit="updatePassword" x-data="passwordStrength($wire, 'password')" class="space-y-3">
            @if (auth()->user()->google_id)
                <p class="rounded-xl bg-blue-50 px-3 py-2 text-sm text-blue-800">Only use Google to sign in? Sign out and choose <strong>Forgot password?</strong> to set your first Lendly password by email.</p>
            @endif
            <div class="profile-password-fields grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label required for="update_password_current_password" :value="__('Current Password')" />
                    <x-password-input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" class="mt-2 block min-h-11 w-full bg-slate-50/50" autocomplete="current-password" required />
                    <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
                </div>

                <div>
                    <x-input-label required for="update_password_password" :value="__('New Password')" />
                    <x-password-input wire:model="password" id="update_password_password" name="password" type="password" aria-describedby="update_password_password_requirements" class="mt-2 block min-h-11 w-full bg-slate-50/50" autocomplete="new-password" required />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div>
                    <x-input-label required for="update_password_password_confirmation" :value="__('Confirm Password')" />
                    <x-password-input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-2 block min-h-11 w-full bg-slate-50/50" autocomplete="new-password" required />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>
            </div>

            <x-password-strength id="update_password_password_requirements" />
            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-3">
                <x-secondary-button x-on:click="$refs.dialog.close()">Cancel</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="updatePassword">Update password</x-primary-button>
            </div>
        </form>
    </x-profile-action-dialog>
    <x-action-message on="password-updated" class="order-first text-emerald-700" role="status">Password updated.</x-action-message>
</div>
