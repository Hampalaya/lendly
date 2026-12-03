@use('Illuminate\Support\Str')

<div class="lg:flex lg:h-dvh lg:flex-col">
    <x-page-header eyebrow="Administration" title="ID reviews" subtitle="Review photo IDs and selfies before enabling renting and listing." />
    <div class="px-4 pt-3 sm:px-6 lg:px-8">
        <x-record-toolbar :filter="$filter" :sort="$sort" :filters="['all' => 'All Statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled']" placeholder="Search ID reviews..." search-label="Search ID reviews" label="ID review controls" />
    </div>

    <div class="flex min-h-0 w-full flex-1 flex-col gap-3 px-4 pb-6 pt-3 sm:px-6 lg:px-8">
        @if (session('status'))
            <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif

        <div class="grid min-h-0 flex-1 gap-4 lg:grid-cols-[minmax(14rem,0.85fr)_minmax(0,2fr)]">
            <section aria-label="ID review queue" class="{{ $selected ? 'hidden lg:flex' : 'flex' }} max-h-[65dvh] min-h-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:max-h-none">
                <header class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                    <h2 class="font-bold text-slate-900">Submissions</h2>
                    <span class="text-sm text-slate-500">{{ $submissions->total() }}</span>
                </header>
                <div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-3" tabindex="0" aria-label="Submission list">
                    @forelse ($submissions as $item)
                        <button type="button" wire:click="selectSubmission({{ $item->id }})" wire:key="submission-{{ $item->id }}" aria-pressed="{{ $selectedId === $item->id ? 'true' : 'false' }}" class="block w-full rounded-xl border bg-white p-4 text-left shadow-sm focus:outline-none focus:ring-4 focus:ring-blue-100 {{ $selectedId === $item->id ? 'border-blue-500 ring-1 ring-blue-500' : 'border-slate-200 hover:border-blue-300' }}">
                            <span class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $item->user?->name ?? 'Unavailable account' }}</span>
                                <x-badge :color="['pending' => 'blue', 'approved' => 'green', 'rejected' => 'red', 'cancelled' => 'gray'][$item->status] ?? 'gray'">{{ ucfirst($item->status) }}</x-badge>
                            </span>
                            <span class="mt-2 block text-xs text-slate-500">#{{ $item->id }} · {{ $item->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</span>
                        </button>
                    @empty
                        <x-empty-state title="No ID reviews" message="No submissions match this filter." />
                    @endforelse
                </div>
                @if ($submissions->hasPages())
                    <div class="border-t border-slate-200 p-3">{{ $submissions->links('livewire::simple-tailwind', ['scrollTo' => false]) }}</div>
                @endif
            </section>

            @if ($selected)
                <section wire:key="selected-submission-{{ $selected->id }}" x-data="{ step: 1, go(value) { this.step = value; this.$nextTick(() => { this.$refs.body.scrollTop = 0; this.$refs.body.focus({ preventScroll: true }) }) } }" class="flex min-h-0 min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="selected-review-title">
                    <div class="shrink-0 border-b border-slate-100 px-5 py-3">
                        <button type="button" wire:click="closeSubmission" class="mb-2 text-sm font-semibold text-blue-700 lg:hidden">Back to submissions</button>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 id="selected-review-title" class="text-xl font-bold text-slate-900">{{ $selected->user?->name ?? 'Unavailable account' }}</h2>
                                <p class="mt-1 break-all text-sm text-slate-500">{{ $selected->user?->email }}</p>
                                <p class="mt-2 text-xs text-slate-500">Submission #{{ $selected->id }} · {{ $selected->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }} (Philippine time)</p>
                            </div>
                            <x-badge :color="['pending' => 'blue', 'approved' => 'green', 'rejected' => 'red', 'cancelled' => 'gray'][$selected->status] ?? 'gray'">{{ ucfirst($selected->status) }}</x-badge>
                        </div>
                    </div>

                    @php
                        $canReview = $selected->status === 'pending' && $selected->created_at->gt(now()->subDays(30));
                    @endphp
                    @if ($canReview)
                        <nav aria-label="Review steps" class="grid shrink-0 grid-cols-4 border-b border-slate-200">
                            @foreach (['Document', 'Issuer', 'Face match', 'Decision'] as $label)
                                <button type="button" @click="go({{ $loop->iteration }})" :aria-current="step === {{ $loop->iteration }} ? 'step' : null" :class="step === {{ $loop->iteration }} ? 'border-blue-600 bg-blue-50 text-blue-800' : 'border-transparent text-slate-600'" class="min-h-11 border-b-2 px-1 py-2 text-xs font-semibold sm:text-sm">{{ $loop->iteration }}. {{ $label }}</button>
                            @endforeach
                        </nav>
                    @endif
                    <div x-ref="body" tabindex="-1" class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-5">
                        @if ($errors->any())
                            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                <p class="font-semibold">The review could not be saved.</p>
                                <ul class="mt-2 list-inside list-disc space-y-1">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                            </div>
                        @endif

                        @if ($canReview)
                            @php
                                $nationalId = $selected->document_type === \App\Models\IdentitySubmission::NATIONAL_ID;
                                $extractedName = $selected->extracted_name;
                                $accountName = $selected->user?->name;
                                $nameComparison = match (true) {
                                    blank($extractedName) => ['Name unreadable', 'slate'],
                                    blank($accountName) => null,
                                    Str::squish(Str::lower($extractedName)) === Str::squish(Str::lower($accountName)) => ['Names match', 'green'],
                                    default => ['Names differ', 'amber'],
                                };
                            @endphp
                            <div x-show="step === 1" class="space-y-4">
                                <dl class="grid gap-3 rounded-xl border border-slate-200 p-4 text-sm sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <dt class="font-semibold text-slate-900">ID type selected by member</dt>
                                        <dd class="mt-1 text-slate-700">{{ $documentTypes[$selected->document_type] ?? 'Unknown ID type' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-slate-900">Account name</dt>
                                        <dd class="mt-1 break-words text-slate-700">{{ $accountName ?? 'Unavailable account' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-slate-900">Name read from ID</dt>
                                        <dd class="mt-1 break-words text-slate-700">{{ $extractedName ?? 'Could not read a name automatically' }}</dd>
                                    </div>
                                    @if ($nameComparison)
                                        <div class="sm:col-span-2">
                                            <dt class="font-semibold text-slate-900">Automatic name comparison</dt>
                                            <dd class="mt-1"><x-badge :color="$nameComparison[1]">{{ $nameComparison[0] }}</x-badge></dd>
                                        </div>
                                    @endif
                                </dl>
                                @include('livewire.admin.identity-submissions.review-photos', ['photos' => ['front' => 'Photo ID front', 'back' => 'Photo ID back']])
                                <label class="flex items-start gap-3 text-sm leading-6 text-slate-700"><input type="checkbox" wire:model="detailsMatch" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500" /><span>The name printed on the ID matches the current Lendly account name.</span><x-required-mark /></label>
                            </div>
                            <div x-cloak x-show="step === 2" class="space-y-4">
                                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-blue-900">
                                    @if ($nationalId)
                                        <p>Scan the ID’s QR code with the <a href="https://everify.gov.ph/check" target="_blank" rel="noopener noreferrer" class="font-semibold underline">official National ID checker</a> and compare its result with the submitted card.</p>
                                    @else
                                        <p>Use the issuer’s official lookup or contact the issuer through its published contact details. If you cannot confirm the ID, ask the member to submit a different one.</p>
                                    @endif
                                    <p class="mt-2">Confirm that the uploaded ID matches the type selected by the member. If the type is wrong, ask the member to resubmit. Confirm the printed name yourself before approving.</p>
                                </div>

                                @unless ($nationalId)
                                    <div>
                                        <x-input-label required for="identity-issuer-check" value="How did you confirm this ID?" />
                                        <select id="identity-issuer-check" wire:model="issuerCheck" class="mt-2 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                            <option value="">Choose a completed issuer check</option>
                                            @foreach ($issuerChecks as $method => $label)
                                                <option value="{{ $method }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endunless

                                <label class="flex items-start gap-3 text-sm leading-6 text-slate-700"><input type="checkbox" wire:model="documentChecked" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500" /><span>{{ $nationalId ? 'I confirmed this is a Philippine National ID and that the official QR result matches the ID.' : 'I confirmed the ID type and that the issuer’s result matches the ID.' }}</span><x-required-mark /></label>
                            </div>
                            <div x-cloak x-show="step === 3" class="space-y-4">
                                @include('livewire.admin.identity-submissions.review-photos', ['photos' => ['front' => 'Photo ID front', 'selfie' => 'Selfie']])
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                                    <p class="font-semibold">Local face comparison: {{ $selected->face_similarity !== null ? number_format($selected->face_similarity, 4) : 'unavailable' }}</p>
                                    <p class="mt-1">This is a raw cosine similarity score, not a confidence percentage or proof of identity. It can be wrong. Compare the photos yourself. A selfie photo does not prove liveness, and a score never approves an account automatically.</p>
                                </div>
                                <label class="flex items-start gap-3 text-sm leading-6 text-slate-700"><input type="checkbox" wire:model="faceReviewed" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500" /><span>I visually compared the ID portrait and selfie and reviewed the face similarity result.</span><x-required-mark /></label>
                            </div>
                            <div x-cloak x-show="step === 4" class="space-y-4">
                                <h3 class="font-semibold text-slate-900">Required checks for approval</h3>
                                <ul class="space-y-2 text-sm text-slate-700">
                                    @foreach (['Account name' => '$wire.detailsMatch', 'Issuer verification' => $nationalId ? '$wire.documentChecked' : '($wire.documentChecked && $wire.issuerCheck)', 'Face comparison' => '$wire.faceReviewed'] as $label => $complete)
                                        <li class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2"><span>{{ $label }}</span><span x-text="{{ $complete }} ? 'Confirmed' : 'Incomplete'"></span></li>
                                    @endforeach
                                </ul>
                                <div>
                                    <x-input-label for="identity-review-notes" value="Review notes (required when rejecting)" />
                                    <textarea id="identity-review-notes" wire:model="notes" maxlength="1000" rows="3" class="mt-2 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" aria-describedby="identity-review-notes-help"></textarea>
                                    <p id="identity-review-notes-help" class="mt-2 text-xs leading-5 text-slate-500">Give a clear reason the member can address. Rejection notes are shown to them. Up to 1,000 characters.</p>
                                </div>
                                <p class="text-xs leading-5 text-slate-500">Saving a decision removes the photos and the name read from the ID. The review record keeps the decision, verification method, reviewer, notes and similarity score.</p>
                            </div>
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                                <p class="font-semibold">Local face comparison: {{ $selected->face_similarity !== null ? number_format($selected->face_similarity, 4) : 'unavailable' }}</p>
                                <p class="mt-1">This is a raw cosine similarity score, not a confidence percentage or proof of identity. It can be wrong. Compare the photos yourself. A selfie photo does not prove liveness, and a score never approves an account automatically.</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-600">
                                <p>Review photos are no longer available after a decision, cancellation, or expiration.</p>
                                @if ($selected->reviewed_at)<p class="mt-2">Reviewed {{ $selected->reviewed_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }} (Philippine time) by {{ $selected->reviewer?->name ?? 'Unavailable administrator' }}.</p>@endif
                                @if ($selected->verification_method)
                                    <p class="mt-2">Document check: {{ $issuerChecks[$selected->verification_method] ?? 'Official National ID QR check' }}</p>
                                @endif
                                @if ($selected->review_notes)<p class="mt-2 whitespace-pre-line">{{ $selected->review_notes }}</p>@endif
                            </div>
                        @endif
                    </div>
                    @if ($canReview)
                        <footer class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3">
                            <button type="button" @click="go(step - 1)" :disabled="step === 1" class="min-h-11 rounded-lg px-3 text-sm font-semibold text-slate-700 disabled:opacity-40">Back</button>
                            <x-primary-button type="button" x-show="step < 4" x-on:click="go(step + 1)">Next</x-primary-button>
                            <div x-cloak x-show="step === 4" class="flex flex-wrap gap-2">
                                <x-primary-button type="button" wire:click="review('approved')" wire:loading.attr="disabled" wire:target="review" class="min-h-11">Approve ID review</x-primary-button>
                                <x-danger-button type="button" wire:click="review('rejected')" wire:loading.attr="disabled" wire:target="review">Reject with reason</x-danger-button>
                            </div>
                            <p wire:loading wire:target="review" class="text-sm text-blue-700" role="status">Saving review…</p>
                        </footer>
                    @endif
                </section>
            @else
                <div class="hidden place-items-center rounded-2xl lg:grid border border-dashed border-slate-300 bg-white p-8 text-center text-sm leading-6 text-slate-500">Select a submission to inspect its documents and record a review.</div>
            @endif
        </div>
    </div>
</div>
