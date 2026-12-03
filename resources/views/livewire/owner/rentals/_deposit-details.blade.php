@if ($rental->securityDeposit->released_at)
    <p class="mt-3 text-sm text-slate-600">Release recorded {{ $rental->securityDeposit->released_at->setTimezone('Asia/Manila')->format('M d, Y g:i A') }} (Philippine time). {{ $rental->securityDeposit->received_at ? 'The renter confirmed receipt.' : ($rental->securityDeposit->amount > $rental->securityDeposit->deducted_amount ? 'Awaiting renter receipt confirmation.' : 'No refundable balance is due.') }}</p>
@endif
@can('releaseDeposit', $rental)
    <x-action-confirmation id="deposit-release" title="Confirm deposit release" message="Have you sent the full deposit back to the renter? This records release only; it does not transfer money. The renter will confirm receipt separately." action="releaseDeposit" confirm-label="Record deposit release">
    <button type="button" x-on:click="$refs.confirmation.showModal()" wire:loading.attr="disabled" wire:target="releaseDeposit" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-wait disabled:opacity-60">
        Release deposit
    </button>
    </x-action-confirmation>
@endcan
@if ($rental->securityDeposit->status->value === 'deducted')
    <p class="mt-2 text-sm text-slate-600">
        Deducted ₱{{ number_format($rental->securityDeposit->deducted_amount, 2) }} &middot;
        Refunded to renter: ₱{{ number_format($rental->securityDeposit->amount - $rental->securityDeposit->deducted_amount, 2) }}
    </p>
@elseif ($rental->securityDeposit->status->value === 'damage_claim')
    <p class="mt-2 text-sm text-slate-600">Waiting for the renter to accept or dispute the damage claim above.</p>
@endif
