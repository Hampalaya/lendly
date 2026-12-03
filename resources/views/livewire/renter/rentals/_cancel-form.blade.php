@php($preview = $this->cancellationPreview())
<div role="group" aria-label="Cancel this booking" class="mt-3 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
    @if ($preview)
        <div class="space-y-1">
            <p class="text-sm text-slate-700">
                @if ($preview['fee'] > 0)
                    A cancellation fee of <strong>₱{{ number_format($preview['fee'], 2) }}</strong> will apply.
                @else
                    No cancellation fee will apply.
                @endif
            </p>
            <p class="text-xs text-slate-600">{{ $preview['reason'] }}</p>
            @if ($preview['requires_review'])
                <p class="text-sm text-slate-700">This needs owner or administrator approval. Your dates remain reserved until the request is approved.</p>
            @endif
        </div>
    @endif

    <div>
        <x-input-label :required="$preview['requires_review'] ?? false" for="cancellation_reason" value="{{ ($preview['requires_review'] ?? false) ? 'Reason for cancellation (required)' : 'Reason for cancellation (optional)' }}" />
        <textarea wire:model="cancellation_reason" id="cancellation_reason" rows="3" maxlength="500" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
        <x-input-error :messages="$errors->get('cancellation_reason')" class="mt-2" />
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <x-danger-button type="button" wire:click="cancelRental" wire:loading.attr="disabled" wire:target="cancelRental" wire:confirm="Are you sure you want to cancel this booking?">
            {{ ($preview['requires_review'] ?? false) ? 'Request cancellation' : 'Confirm cancellation' }}
        </x-danger-button>
        <button type="button" wire:click="$set('showCancelForm', false)" class="text-sm font-medium text-slate-500 hover:text-slate-700">Keep booking</button>
    </div>
</div>
