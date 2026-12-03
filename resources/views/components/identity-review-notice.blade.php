@props(['owner' => null, 'ownerMessage' => 'The owner must complete their ID review before this item can receive new rental requests.'])
@php
    $viewerNeedsReview = auth()->check() && ! auth()->user()->isAdmin() && ! auth()->user()->fresh()?->hasVerifiedIdentity();
    $ownerNeedsReview = $owner && ! $owner->hasVerifiedIdentity();
@endphp
@if ($viewerNeedsReview || $ownerNeedsReview)
    <div {{ $attributes->class('mx-4 my-4 rounded-xl border border-l-4 border-amber-200 border-l-amber-600 bg-amber-50 p-4 text-sm leading-6 text-amber-950 sm:mx-6') }} role="status">
        <p class="flex items-center gap-2 font-semibold">
            <x-icon name="id-card" class="h-4 w-4 shrink-0 text-amber-700" aria-hidden="true" />
            {{ $viewerNeedsReview ? 'Identity verification' : 'Owner identity verification' }}
        </p>
        @if ($viewerNeedsReview)
            <p>You can browse and save rental drafts. Approval is required to rent or list items.
                <a href="{{ route('identity.verify') }}" wire:navigate class="rounded-sm font-semibold text-blue-800 underline underline-offset-2 hover:text-blue-950">Verify your identity</a>
            </p>
        @endif
        @if ($ownerNeedsReview)
            <p>{{ $ownerMessage }}</p>
        @endif
    </div>
@endif
