@props(['rental', 'owner' => false])

<div class="rental-summary">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700">
            <x-icon name="calendar" class="h-6 w-6" aria-hidden="true" />
        </span>
        <div>
            <h2 class="text-xs font-semibold text-slate-500">Rental dates</h2>
            <p class="mt-1 text-base font-bold text-slate-900">{{ $rental->periodLabel() }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ $rental->rental_unit === 'hour' ? $rental->rental_hours.' hours' : $rental->rental_days.' days' }} · Preparation: {{ ucfirst(str_replace('_', ' ', $rental->fulfillment_stage ?? 'reserved')) }}</p>
        </div>
    </div>
    <div class="rental-summary__deposit">
        <h3 class="text-xs font-semibold text-slate-500">Security deposit</h3>
        <div class="mt-1 flex flex-wrap items-center gap-2">
            <span class="font-bold tabular-nums text-slate-900">₱{{ number_format($rental->securityDeposit?->amount ?? $rental->security_deposit, 2) }}</span>
            @if ($rental->securityDeposit)
                <x-badge :color="$rental->securityDeposit->status->badgeColor()">{{ $rental->securityDeposit->status->label() }}</x-badge>
            @endif
        </div>
    </div>
    @if ($rental->awaitingPickupConfirmation())
        <div class="rental-summary__handover">
            @can('confirmPickup', $rental)
                <x-primary-button type="button" wire:click="confirmPickup" wire:loading.attr="disabled" wire:target="confirmPickup">
                    {{ $owner ? 'Handed over item' : ($rental->fulfillment_method->value === 'delivery' ? 'Received delivery' : 'Picked up item') }}
                </x-primary-button>
            @else
                <p class="text-sm font-semibold text-blue-700">You confirmed handover</p>
            @endcan
            @if ($owner)
                <p class="mt-1.5 text-xs text-slate-600">{{ $rental->pickup_confirmed_by_renter_at ? 'Renter confirmed handover' : 'Waiting on renter confirmation' }}</p>
            @else
                <p class="mt-1.5 text-xs text-slate-600">{{ $rental->pickup_confirmed_by_owner_at ? 'Owner confirmed handover' : 'Waiting on owner confirmation' }}</p>
            @endif
        </div>
    @endif
</div>
