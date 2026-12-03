@if ($rental->damageReport)
    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
        <p class="text-sm font-semibold text-amber-800">Damage claim: {{ $rental->damageReport->damage_type }}</p>
        <p class="mt-1 text-sm text-amber-700">{{ $rental->damageReport->description }}</p>
        <p class="mt-1 text-sm text-amber-700">
            Estimated repair: ₱{{ number_format($rental->damageReport->estimated_repair_cost, 2) }} &middot;
            Proposed deduction: ₱{{ number_format($rental->damageReport->proposed_deduction, 2) }}
        </p>

        @if ($rental->damageReport->photos->isNotEmpty())
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($rental->damageReport->photos as $photo)
                    <img src="{{ $photo->url() }}" alt="Rental evidence photo {{ $loop->iteration }}" loading="lazy" class="aspect-square w-full rounded-lg object-cover">
                @endforeach
            </div>
        @endif

        @if ($rental->damageReport->isPending() && $rental->isCompleted())
            <div class="mt-4 space-y-3">
                <button type="button" wire:click="acceptDamageClaim" wire:loading.attr="disabled" wire:target="acceptDamageClaim" wire:confirm="Accept this claim? ₱{{ number_format($rental->damageReport->proposed_deduction, 2) }} will be deducted from your deposit." class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-wait disabled:opacity-60">
                    Accept claim
                </button>

                <div>
                    <x-input-label required for="damage_response_notes" value="Or dispute it — explain why" />
                    <textarea wire:model="damage_response_notes" id="damage_response_notes" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-rose-500 focus:ring-rose-500"></textarea>
                    <x-input-error :messages="$errors->get('damage_response_notes')" class="mt-2" />
                    <x-danger-button type="button" wire:click="disputeDamageClaim" wire:loading.attr="disabled" wire:target="disputeDamageClaim" class="mt-3">
                        Dispute claim
                    </x-danger-button>
                </div>
            </div>
        @elseif ($rental->damageReport->status->value === 'disputed')
            <p class="mt-3 text-sm text-amber-700">You disputed this claim. An admin will review it.</p>
        @elseif ($rental->damageReport->status->value === 'accepted')
            <p class="mt-3 text-sm text-amber-700">
                You accepted this claim. Refund: ₱{{ number_format($rental->securityDeposit->amount - $rental->securityDeposit->deducted_amount, 2) }}
            </p>
        @endif
    </div>
@elseif ($rental->securityDeposit->status->value === 'released')
    <p class="mt-3 text-sm text-slate-600">The owner recorded release of your deposit. Confirm below only after the money reaches you.</p>
@elseif ($rental->securityDeposit->status->value === 'return_eligible')
    <p class="mt-3 text-sm text-slate-600">No damage reported. Waiting for the owner to release your deposit.</p>
@endif
@if ($rental->securityDeposit->received_at)
    <p role="status" class="mt-4 text-sm font-semibold text-emerald-700">Receipt confirmed {{ $rental->securityDeposit->received_at->setTimezone('Asia/Manila')->format('M d, Y g:i A') }} (Philippine time).</p>
@else
    @can('confirmDepositReceipt', $rental)
        <x-action-confirmation id="deposit-receipt" title="Confirm deposit received" message="Have you actually received the refundable deposit balance? This records receipt; it does not transfer money." action="confirmDepositReceipt" confirm-label="Confirm deposit received">
            <button type="button" x-on:click="$refs.confirmation.showModal()" wire:loading.attr="disabled" wire:target="confirmDepositReceipt" class="mt-4 min-h-11 rounded-xl bg-blue-600 px-4 text-sm font-semibold text-white">Confirm deposit received</button>
        </x-action-confirmation>
    @endcan
@endif
