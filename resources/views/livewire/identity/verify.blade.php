<div x-data="{
    stream: null, cameraOpen: false, uploading: false, cameraError: '', cameraNotice: '',
    async startCamera() {
        this.cameraError = ''; this.cameraNotice = '';
        if (!$wire.consent) return;
        if (!navigator.mediaDevices?.getUserMedia) {
            this.cameraError = 'Camera access needs HTTPS or localhost. You can upload a selfie instead.';
            return;
        }
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            if (!$wire.consent || !this.$root.isConnected) { this.stopCamera(); return; }
            this.cameraOpen = true;
            await this.$nextTick();
            this.$refs.selfieVideo.srcObject = this.stream;
            await this.$refs.selfieVideo.play();
        } catch (error) {
            this.stopCamera();
            this.cameraError = 'The camera could not open. Allow camera access or upload a clear selfie.';
        }
    },
    stopCamera() {
        this.stream?.getTracks().forEach(track => track.stop());
        this.stream = null; this.cameraOpen = false;
    },
    captureSelfie() {
        const video = this.$refs.selfieVideo;
        if (!video.videoWidth || !video.videoHeight) { this.cameraError = 'Wait for the camera preview before taking the photo.'; return; }
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth; canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        this.uploading = true;
        this.stopCamera();
        canvas.toBlob(blob => {
            if (!blob || !$wire.consent) { this.uploading = false; return; }
            $wire.upload('selfie', new File([blob], 'selfie.jpg', { type: 'image/jpeg' }),
                () => { this.uploading = false; this.cameraNotice = 'Selfie captured. It will be included when you submit for review.'; },
                () => { this.uploading = false; this.cameraError = 'The selfie could not upload. Please try again or choose a file.'; });
        }, 'image/jpeg', 0.9);
    },
    destroy() { this.stopCamera(); }
}" x-effect="if (!$wire.consent) stopCamera()" @keydown.escape.window="stopCamera()" @identity-submitted.window="stopCamera(); cameraNotice = ''">
    <x-page-header eyebrow="Account" title="ID review" subtitle="Submit a photo ID and selfie for a Lendly administrator to review." />

    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        @php($pendingReview = $submission?->status === 'pending' && $submission->created_at->gt(now()->subDays(30)))
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('profile') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                <x-icon name="chevron-down" class="h-4 w-4 rotate-90" aria-hidden="true" /> Back to profile
            </a>
            @if (! $verified && ! $pendingReview)
                <div class="ml-auto flex items-center gap-2">
                    <button type="button" x-ref="consentTrigger" @click="$refs.consentDialog.showModal()" aria-haspopup="dialog" aria-controls="identity-consent-dialog"
                        :class="$wire.consent ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-700'"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full border px-4 text-sm font-semibold">
                        <span x-show="!$wire.consent"><x-icon name="lock" class="h-4 w-4" aria-hidden="true" /></span>
                        <span x-cloak x-show="$wire.consent"><x-icon name="check" class="h-4 w-4" aria-hidden="true" /></span>
                        <span x-text="$wire.consent ? 'Consent given' : 'Privacy and consent'">Privacy and consent</span>
                    </button>
                    <button type="button" @click="$refs.nextDialog.showModal()" aria-label="What happens next" title="What happens next" aria-haspopup="dialog" aria-controls="identity-next-dialog"
                        class="ui-button ui-button--icon ui-button--secondary rounded-full">
                        <x-icon name="information-circle" aria-hidden="true" />
                    </button>
                </div>
            @endif
        </div>

        @if ($verified)
            <section class="rounded-3xl border border-emerald-200 bg-white p-6 shadow-sm sm:p-10" role="status" aria-labelledby="identity-result-title">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $member->identity_verification_environment === 'manual' ? 'ID reviewed' : 'Identity verified' }}</p>
                <h2 id="identity-result-title" class="mt-2 text-2xl font-bold text-slate-900">Your identity check is complete.</h2>
                <p class="mt-3 text-sm leading-6 text-slate-600">Your account can rent and list items. This Lendly review covers both interfaces; it is not a government-issued verification badge.</p>
                <a href="{{ route($member->dashboardRouteName()) }}" wire:navigate class="mt-6 inline-flex min-h-11 items-center rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">Continue to dashboard</a>
            </section>
        @elseif ($pendingReview)
            <section class="rounded-3xl border border-blue-200 bg-white p-6 shadow-sm sm:p-10" role="status" aria-labelledby="identity-pending-title">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Awaiting administrator review</p>
                <h2 id="identity-pending-title" class="mt-2 text-2xl font-bold text-slate-900">Your ID and selfie have been submitted.</h2>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">An administrator will check your photo ID, account name, and selfie. You can browse while your submission is pending. Renting and listing unlock after approval.</p>
                <p class="mt-3 text-xs text-slate-500">Submitted {{ $submission->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }} (Philippine time). Check this page for the decision.</p>
                <details class="mt-5 rounded-xl border border-slate-200 p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-blue-700">View submitted photos</summary>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (['front' => 'ID front', 'back' => 'ID back', 'selfie' => 'Selfie'] as $kind => $label)
                            @if ($submission->{$kind.'_path'})
                                <a href="{{ route('identity.documents', [$submission, $kind]) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg text-sm font-semibold text-blue-700">
                                    <img src="{{ route('identity.documents', [$submission, $kind]) }}" alt="Submitted {{ $label }}" loading="lazy" class="mb-2 h-40 w-full rounded-lg bg-slate-100 object-contain">
                                    Open {{ $label }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </details>
                <a href="{{ route('listings.index') }}" wire:navigate class="mt-6 inline-flex min-h-11 items-center rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">Browse items</a>
            </section>
        @else
            <dialog id="identity-consent-dialog" x-ref="consentDialog" wire:ignore.self x-init="$nextTick(() => $el.showModal())"
                @cancel="if (!$wire.consent) $event.preventDefault()" @close="$refs.consentTrigger.focus({ preventScroll: true })"
                aria-labelledby="identity-consent-title"
                class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto overscroll-contain rounded-2xl bg-white p-5 shadow-xl backdrop:bg-slate-900/35 sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-icon name="lock" aria-hidden="true" /></span>
                    <h2 id="identity-consent-title" class="flex-1 text-lg font-bold text-slate-900">Privacy and consent</h2>
                    <button type="button" :disabled="!$wire.consent" @click="$refs.consentDialog.close()" aria-label="Close privacy and consent"
                        class="ui-button ui-button--icon text-slate-600 disabled:opacity-30"><x-icon name="x-mark" aria-hidden="true" /></button>
                </div>
                <p id="identity-consent-help" class="mt-4 text-sm leading-6 text-slate-600">Lendly stores the photos privately, tries to read the name from the ID, and compares the portrait with the selfie on its own server. An administrator checks the ID through the official National ID checker or confirms it with its issuer.</p>
                <p class="mt-2 text-sm leading-6 text-slate-600">Review photos are deleted after a decision or cancellation. Pending review photos expire after 30 days. The review record and decision are retained.</p>
                <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-700">
                    <input id="identity-consent" type="checkbox" wire:model.live="consent" @change="if ($event.target.checked) $refs.consentDialog.close()"
                        class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 text-emerald-700" aria-describedby="identity-consent-help" />
                    <span>I consent to private storage, name extraction, face comparison, and administrator review of my photo ID and selfie, including a check with the ID issuer.</span>
                </label>
                <x-input-error :messages="$errors->get('consent')" class="mt-2" />
                <a href="{{ route('listings.index') }}" wire:navigate x-show="!$wire.consent" class="mt-3 inline-flex min-h-10 items-center text-sm font-semibold text-slate-600 underline">Browse without verifying</a>
            </dialog>

            <dialog id="identity-next-dialog" x-ref="nextDialog" wire:ignore.self aria-labelledby="identity-next-title"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-sm overflow-y-auto rounded-2xl bg-white p-6 shadow-xl backdrop:bg-slate-900/35">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="identity-next-title" class="text-lg font-bold text-slate-900">What happens next</h2>
                    <button type="button" @click="$refs.nextDialog.close()" aria-label="Close next steps" class="ui-button ui-button--icon text-slate-600"><x-icon name="x-mark" aria-hidden="true" /></button>
                </div>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-6 text-slate-700 marker:font-semibold">
                    <li>Upload readable ID photos and a clear selfie.</li>
                    <li>An administrator checks the QR code, account details and face comparison.</li>
                    <li>Approval unlocks renting and listing across both interfaces.</li>
                </ol>
                <p class="mt-4 border-t border-slate-100 pt-3 text-sm leading-6 text-slate-600">You can browse while waiting. Face scores can be wrong. An administrator reviews the photos and never relies on the score alone.</p>
            </dialog>

            <div class="mb-6 max-w-3xl">
                <p class="text-base font-medium leading-7 text-slate-900 sm:text-lg">Use your own school, work, government, or other ID that shows your name and photo. Choose an ID the issuer can confirm. For a Philippine National ID, include the side with its QR code.</p>
                <p class="mt-2 text-sm leading-6 text-slate-600">Account name: <strong>{{ $member->name }}</strong>. <a href="{{ route('profile') }}" wire:navigate class="font-semibold text-blue-700 underline">Correct your name</a> to match your ID, including your middle name and suffix, before submitting.</p>
            </div>

            <form wire:submit="submit" class="space-y-4" aria-label="Submit ID for administrator review">
                @if ($submission?->status === 'rejected')
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm leading-6 text-rose-800" role="status">
                        <p class="font-bold">Your previous submission was not approved.</p>
                        <p class="mt-1 whitespace-pre-line">{{ $submission->review_notes }}</p>
                        <p class="mt-2">Address the reason above, then submit new photos for review.</p>
                    </div>
                @elseif ($submission && ($submission->status === 'cancelled' || ($submission->status === 'pending' && $submission->created_at->lte(now()->subDays(30)))))
                    <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-800" role="status">Your previous submission is no longer active. Check your account details and submit new photos.</p>
                @endif

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <p class="font-semibold">Your submission needs attention.</p>
                        <ul class="mt-2 list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                    <fieldset :disabled="!$wire.consent || uploading" wire:loading.attr="disabled" wire:target="submit" class="min-w-0 disabled:opacity-60">
                        <legend class="sr-only">ID photos and selfie</legend>
                        <div class="sm:max-w-sm">
                            <x-input-label required for="identity-document-type" value="Photo ID type" />
                            <select id="identity-document-type" wire:model="documentType" required class="mt-2 block w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Choose your ID type</option>
                                @foreach ($documentTypes as $type => $label)
                                    <option value="{{ $type }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('document_type')" class="mt-2" />
                        </div>
                        <p id="identity-file-help" class="mb-3 mt-5 text-xs leading-5 text-slate-600">JPG, PNG or WebP, up to 8 MB each and 200–6,000 pixels per side. Keep ID text and QR codes readable.</p>

                        <div class="divide-y divide-slate-200 rounded-xl border border-slate-200">
                            @foreach (['front' => 'Photo ID front', 'back' => 'Photo ID back (optional)', 'selfie' => 'Clear selfie'] as $field => $label)
                                <div wire:key="identity-upload-{{ $field }}" class="grid items-center gap-3 p-4 sm:grid-cols-2">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-700">
                                            <x-icon :name="$field === 'selfie' ? 'user-circle' : 'id-card'" aria-hidden="true" />
                                        </span>
                                        <div>
                                            <x-input-label :required="$field !== 'back'" for="identity-{{ $field }}" :value="$label" />
                                            @if ($field === 'selfie')
                                                <p class="mt-1 text-xs leading-5 text-slate-600">Face the camera in good light.</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <input id="identity-{{ $field }}" type="file" wire:model="{{ $field }}" accept="image/jpeg,image/png,image/webp"
                                            @required($field === 'front') aria-describedby="identity-file-help"
                                            class="block w-full cursor-pointer truncate rounded-lg border border-dashed border-slate-300 bg-slate-50 p-1 text-xs text-slate-600 hover:border-blue-400 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-blue-700 file:shadow-sm" />
                                        @if ($field === 'selfie')
                                            <div class="mt-1 flex flex-wrap items-center gap-x-3">
                                                <button type="button" @click="startCamera()" :disabled="cameraOpen || uploading" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-blue-700 hover:underline disabled:opacity-50"><x-icon name="camera" class="h-4 w-4" aria-hidden="true" /> Open selfie camera</button>
                                                @if ($selfie)<span class="text-xs font-semibold text-emerald-700" role="status">Selfie ready</span>@endif
                                            </div>
                                        @endif
                                        <x-input-error :messages="$errors->get($field)" class="mt-2" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <div x-cloak x-show="cameraOpen" wire:ignore class="overflow-hidden rounded-xl border border-slate-200 bg-slate-900">
                        <video x-ref="selfieVideo" autoplay muted playsinline class="max-h-80 w-full object-contain" aria-label="Selfie camera preview"></video>
                        <div class="flex flex-wrap gap-3 p-3">
                            <button type="button" @click="captureSelfie()" :disabled="uploading" class="min-h-11 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-900 focus:outline-none focus:ring-4 focus:ring-blue-300">Take selfie</button>
                            <button type="button" @click="stopCamera()" class="min-h-11 rounded-lg border border-white/50 px-4 py-2 text-sm font-semibold text-white focus:outline-none focus:ring-4 focus:ring-blue-300">Close camera</button>
                        </div>
                    </div>
                    <p x-cloak x-show="cameraError" x-text="cameraError" class="text-sm text-red-700" role="alert"></p>
                    <p x-cloak x-show="cameraNotice" x-text="cameraNotice" class="text-sm text-emerald-700" role="status"></p>
                    <p x-cloak x-show="uploading" class="text-sm text-blue-700" role="status">Uploading captured selfie…</p>
                    <p wire:loading wire:target="front,back,selfie" class="text-sm text-blue-700" role="status">Uploading photo…</p>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <x-primary-button :disabled="!$consent" x-bind:disabled="!$wire.consent || uploading" wire:loading.attr="disabled" wire:target="submit,front,back,selfie"><span wire:loading.remove wire:target="submit">Submit for review</span><span wire:loading wire:target="submit">Submitting…</span></x-primary-button>
                    <a href="{{ route('listings.index') }}" wire:navigate class="ui-button ui-button--secondary">Browse for now</a>
                </div>
            </form>
        @endif
    </div>
</div>
