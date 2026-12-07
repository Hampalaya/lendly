<?php

use App\Rules\GmailAddress;
use App\Support\AuthEmail;
use App\Support\ConversationNames;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public ?string $chat_display_name = null;
    public string $email = '';
    public string $phone = '';
    public string $address = '';

    public $avatar = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->chat_display_name = Auth::user()->chat_display_name;
        $this->email = Auth::user()->email;
        $this->phone = Auth::user()->phone ?? '';
        $this->address = Auth::user()->address ?? '';
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $this->email = trim($this->email);
        $chatName = trim($this->chat_display_name ?? '');
        $this->chat_display_name = $chatName === '' ? null : $chatName;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'chat_display_name' => ['nullable', 'string', 'max:255', 'not_regex:'.ConversationNames::EMAIL_PATTERN],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', ...($this->email === $user->email ? [] : [new GmailAddress($user->id)])],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'chat_display_name.not_regex' => 'Use a name without an email address.',
        ]);

        if ($this->email !== $user->email) {
            $validated['email'] = AuthEmail::normalize($validated['email']);

            if ($validated['email'] === AuthEmail::normalize($user->email)) {
                $validated['email'] = $user->email;
            }
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    public function updateAvatar(): bool
    {
        $this->validate([
            'avatar' => ['required', 'image', 'max:2048'],
        ]);

        $user = Auth::user();

        $disk = Storage::disk('public');
        $path = $disk->putFile('avatars', $this->avatar);
        if (! $path) {
            throw ValidationException::withMessages(['avatar' => 'Your photo could not be saved. Try again.']);
        }
        $previous = $user->avatar_path;
        try {
            $user->update(['avatar_path' => $path]);
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
        if ($previous && $previous !== $path) {
            $disk->delete($previous);
        }

        $this->reset('avatar');

        $this->dispatch('profile-updated', name: $user->name);

        return true;
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
            $this->dispatch('profile-updated', name: $user->name);
        }
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $this->resetErrorBag('verification');
        Session::forget('status');
        $throttleKey = 'verification:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            throw ValidationException::withMessages([
                'verification' => 'Please wait '.RateLimiter::availableIn($throttleKey).' seconds before requesting another verification email.',
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('verification', 'We could not send your verification email. Please try again shortly.');

            return;
        }

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<div class="space-y-5 pb-8">
    <section class="text-center" aria-labelledby="account-profile-name">
        <div x-data="profilePhoto" class="profile-cover px-4 py-6 sm:py-8">
            <button type="button" x-ref="photoButton" data-saved-src="{{ auth()->user()->avatarUrl() }}" @click="openEditor()"
                :aria-label="pending || $el.dataset.savedSrc ? 'Edit profile photo' : 'Choose profile photo'"
                class="group relative mx-auto block h-32 w-32 overflow-hidden rounded-full bg-blue-100 ring-4 ring-white sm:h-40 sm:w-40">
                <template x-if="pending">
                    <img :src="pending" alt="Selected profile photo" class="absolute inset-0 h-full w-full bg-blue-100 object-cover" />
                </template>
                @if (auth()->user()->avatar_path)
                    <img src="{{ auth()->user()->avatarUrl() }}" alt="Your profile photo" class="h-full w-full object-cover" />
                @else
                    <span class="grid h-full w-full place-items-center text-5xl font-bold text-blue-700 sm:text-6xl" aria-hidden="true">{{ Str::of(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                @endif
                <span class="absolute inset-x-0 bottom-0 bg-slate-900/70 py-2 text-xs font-semibold text-white opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100" aria-hidden="true" x-text="pending || $refs.photoButton.dataset.savedSrc ? 'Edit photo' : 'Choose photo'"></span>
            </button>
            <p class="mt-4 text-sm font-semibold text-blue-700">{{ auth()->user()->isAdmin() ? 'Administrator' : 'Community member' }}</p>
            <h2 id="account-profile-name" class="mt-1 break-words text-2xl font-extrabold tracking-tight text-slate-900">{{ auth()->user()->name }}</h2>
            <p class="mt-1 break-all text-sm text-slate-600">{{ auth()->user()->email }}</p>
            <p class="mt-1 text-sm text-slate-600">Member since {{ auth()->user()->created_at->copy()->setTimezone('Asia/Manila')->format('M Y') }}</p>
            <div class="mt-3 flex flex-wrap justify-center items-center gap-2">
                <label class="relative inline-flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100 focus-within:ring-4 focus-within:ring-blue-100">
                    <x-icon name="camera" class="h-4 w-4" aria-hidden="true" />
                    Change photo
                    <input type="file" x-ref="file" @change="selectFile($el)" accept="image/*" aria-describedby="avatar-help" class="sr-only" />
                </label>
                @if (auth()->user()->avatar_path)
                    <button type="button" x-show="!pending" wire:click="removeAvatar" wire:confirm="Remove your profile photo?" wire:loading.attr="disabled" wire:target="removeAvatar" class="inline-flex min-h-10 items-center justify-center rounded-lg px-3 py-2 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:opacity-60">Remove</button>
                @endif
            </div>
            <p x-cloak x-show="error && !$refs.editor.open" x-text="error" class="mt-2 text-sm text-rose-700" role="alert"></p>
            <p id="avatar-help" class="mt-2 text-xs text-slate-500">Choose an image up to 2 MB. You can adjust the crop before saving.</p>
            <dialog id="profile-photo-editor" x-ref="editor" wire:ignore.self @close="closeEditor()" @cancel="if (saving) $event.preventDefault()"
                aria-labelledby="profile-photo-editor-title" class="profile-dialog fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-sm overflow-y-auto rounded-3xl border border-slate-200 bg-white p-5 text-left shadow-2xl backdrop:bg-slate-900/50">
                <h2 id="profile-photo-editor-title" class="text-xl font-bold text-slate-900">Edit profile photo</h2>
                <p id="avatar-position-help" class="mt-1 text-sm text-slate-600">Drag to position. Pinch or scroll on the photo to zoom.<span class="sr-only"> Use the arrow keys to move the photo when the preview is focused.</span></p>
                <div class="relative mx-auto my-4 aspect-square w-56 max-w-full">
                    <canvas x-ref="canvas" width="512" height="512" tabindex="0" aria-label="Profile photo crop preview" aria-describedby="avatar-position-help"
                        @pointerdown="startDrag($event)" @pointermove="moveDrag($event)" @lostpointercapture="endDrag($event)" @wheel.prevent="wheelZoom($event)" @keydown="moveWithKeys($event)"
                        class="block h-full w-full touch-none cursor-grab rounded-full bg-blue-100 active:cursor-grabbing"></canvas>
                    <span aria-hidden="true" class="profile-crop-grid"></span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <div role="group" aria-label="Photo zoom" class="inline-flex items-center rounded-full bg-slate-100">
                        <button type="button" aria-label="Zoom out" @click="setZoom(zoom - 0.25)" :disabled="!ready || saving || zoom <= 1" class="h-11 w-11 rounded-full text-xl text-slate-800 hover:bg-blue-100 disabled:opacity-35">−</button>
                        <output aria-label="Zoom level" aria-live="off" class="min-w-12 text-center text-sm font-semibold tabular-nums" x-text="Math.round(zoom * 100) + '%'"></output>
                        <button type="button" aria-label="Zoom in" @click="setZoom(zoom + 0.25)" :disabled="!ready || saving || zoom >= 3" class="h-11 w-11 rounded-full text-xl text-slate-800 hover:bg-blue-100 disabled:opacity-35">+</button>
                    </div>
                    <button type="button" @click="resetCrop()" :disabled="!ready || saving" class="min-h-11 rounded-lg px-2 text-sm font-semibold text-blue-700 hover:underline">Reset</button>
                </div>
                <p x-show="error" x-text="error" role="alert" class="mt-2 text-sm text-rose-700"></p>
                <div class="mt-4 flex justify-end gap-2">
                    <x-secondary-button @click="$refs.editor.close()" ::disabled="saving">Cancel</x-secondary-button>
                    <button type="button" class="ui-button ui-button--primary" :disabled="!ready || saving" @click="save()" x-text="saving ? 'Saving…' : 'Save photo'"></button>
                </div>
            </dialog>
            <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ auth()->user()->hasVerifiedEmail() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ auth()->user()->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }}</span>
                @unless (auth()->user()->isAdmin())
                    @if (auth()->user()->hasVerifiedIdentity())
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ auth()->user()->identity_verification_environment === 'manual' ? 'ID reviewed' : 'Identity verified' }}</span>
                    @elseif (auth()->user()->hasTestedIdentity())
                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Test identity check completed</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Identity not verified</span>
                    @endif
                @endunless
            </div>
        </div>

        <div class="profile-content-width mt-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-3 text-left">
            @unless (auth()->user()->isAdmin())
                <nav aria-label="Profile links" class="flex flex-col items-start sm:flex-row sm:flex-wrap sm:gap-x-5">
                    <a href="{{ route('identity.verify') }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-semibold text-blue-700 underline-offset-4 hover:underline">{{ auth()->user()->hasVerifiedIdentity() ? 'View identity verification' : 'Verify your identity' }}</a>
                    <a href="{{ route('users.show', auth()->user()) }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-semibold text-blue-700 underline-offset-4 hover:underline">View public profile</a>
                </nav>
            @endunless
            <div class="col-start-2 flex flex-col items-end sm:flex-row sm:gap-x-3" role="group" aria-label="Account actions">
                <livewire:profile.update-password-form />
                <livewire:profile.delete-user-form />
            </div>
        </div>
    </section>

    <section id="profile-information" class="profile-content-width border-t border-slate-300 pt-6" aria-labelledby="profile-information-title">
        <header class="mb-5 text-left">
            <h2 id="profile-information-title" class="text-2xl font-extrabold tracking-tight text-slate-900">Personal details</h2>
            <p class="mt-1 text-sm leading-6 text-slate-600">Keep your account and contact information up to date.</p>
        </header>

        <form wire:submit="updateProfileInformation" class="space-y-5">
            <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700">Full name <x-required-mark /></label>
                    <input wire:model="name" id="name" name="name" type="text" autocomplete="name" required class="profile-input" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <label for="phone" class="block text-sm font-semibold text-slate-700">Phone number <span class="font-normal text-slate-500">(optional)</span></label>
                    <input wire:model="phone" id="phone" name="phone" type="tel" autocomplete="tel" class="profile-input" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">Email <x-required-mark /></label>
                    <input wire:model="email" id="email" name="email" type="email" autocomplete="username" required class="profile-input" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div>
                    <label for="address" class="block text-sm font-semibold text-slate-700">Address <span class="font-normal text-slate-500">(optional)</span></label>
                    <input wire:model="address" id="address" name="address" type="text" autocomplete="street-address" class="profile-input" />
                    <x-input-error :messages="$errors->get('address')" class="mt-2" />
                </div>
                <div class="sm:col-span-2">
                    <label for="chat-display-name" class="block text-sm font-semibold text-slate-700">Chat display name <span class="font-normal text-slate-500">(optional)</span></label>
                    <input wire:model="chat_display_name" id="chat-display-name" name="chat_display_name" type="text" maxlength="255" autocomplete="nickname" aria-describedby="chat-display-name-help" class="profile-input" />
                    <p id="chat-display-name-help" class="mt-2 text-sm text-slate-600">Shown in Messages. Leave blank to use your Google name when available, or your Lendly full name.</p>
                    <x-input-error :messages="$errors->get('chat_display_name')" class="mt-2" />
                </div>
            </div>
            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm font-medium text-amber-800">{{ __('Your email address is unverified.') }}</p>
                    <button type="button" wire:click="sendVerification" wire:loading.attr="disabled" wire:target="sendVerification" class="mt-2 inline-flex min-h-10 items-center rounded-lg text-sm font-semibold text-blue-700 underline underline-offset-4 transition hover:text-blue-900 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:opacity-60">{{ __('Re-send verification email') }}</button>
                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-sm font-medium text-green-700" role="status">{{ __('A new verification link has been sent to your email address.') }}</p>
                    @endif
                    <x-input-error :messages="$errors->get('verification')" class="mt-2" />
                </div>
            @endif
            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-action-message on="profile-updated" class="text-emerald-700" role="status">Changes saved.</x-action-message>
                <x-primary-button wire:loading.attr="disabled" wire:target="updateProfileInformation">Save changes</x-primary-button>
            </div>
        </form>
    </section>
</div>
