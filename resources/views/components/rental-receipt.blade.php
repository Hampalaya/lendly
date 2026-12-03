@props(['rental', 'owner' => false])
@php
    $payment = $rental->payment;
    $paidAt = $payment->paid_at ?? $rental->paid_at;
@endphp

<div x-data wire:key="rental-receipt-{{ $rental->id }}">
    <button type="button" class="rental-receipt-trigger ui-button ui-button--primary" aria-haspopup="dialog" aria-controls="rental-receipt" @click="$refs.receipt.showModal()">
        <span aria-hidden="true"><x-icon name="receipt" /></span> Transaction receipt
    </button>
    <dialog id="rental-receipt" class="rental-receipt-sheet" x-ref="receipt" wire:ignore.self aria-labelledby="rental-receipt-title" @click.self="$refs.receipt.close()">
        <div class="rental-receipt-paper">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-2 text-lg font-extrabold tracking-tight text-slate-900">
                    <img src="{{ asset('images/lendly-icon.png') }}" alt="" width="26" height="26"> Lendly
                </span>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-lg" aria-label="Close receipt" @click="$refs.receipt.close()" autofocus><x-icon name="x-mark" aria-hidden="true" /></button>
            </div>
            <header class="my-5">
                <h2 id="rental-receipt-title" class="text-2xl font-bold tracking-tight text-slate-900">Transaction receipt</h2>
                <p class="mt-1 text-sm text-slate-600">Rental #{{ $rental->id }}</p>
            </header>
            <dl class="rental-receipt-lines">
                <div><dt>Transaction ID</dt><dd class="font-mono">{{ $payment->transaction_reference }}</dd></div>
                <div><dt>Paid on</dt><dd>{{ $paidAt->copy()->setTimezone('Asia/Manila')->format('M d, Y · g:i A') }} (Philippine time)</dd></div>
                @if ($payment->method)
                    <div><dt>Payment method</dt><dd>{{ \App\Models\OfflinePaymentSetting::methodLabel($payment->method) }}</dd></div>
                @endif
                @if ($payment->external_reference)
                    <div><dt>Transfer reference</dt><dd class="font-mono">{{ $payment->external_reference }}</dd></div>
                @endif
                <div><dt>Renter</dt><dd>{{ $rental->renter->name }}</dd></div>
                <div><dt>Owner</dt><dd>{{ $rental->owner->name }}</dd></div>
                <div><dt>Item</dt><dd>{{ $rental->listing->name }}</dd></div>
                <div><dt>Rental dates</dt><dd>{{ $rental->periodLabel() }}</dd></div>
            </dl>
            <dl class="rental-receipt-lines tabular-nums">
                <div><dt>Rental fee</dt><dd>₱{{ number_format($rental->rental_fee, 2) }}</dd></div>
                <div><dt>Processing fee</dt><dd>₱{{ number_format($rental->commission_amount, 2) }}</dd></div>
                <div><dt>Security deposit</dt><dd>₱{{ number_format($rental->security_deposit, 2) }}</dd></div>
                <div class="rental-receipt-total"><dt>Total paid</dt><dd>₱{{ number_format($payment->amount, 2) }}</dd></div>
            </dl>
            @if ($rental->currentLateFee() > 0)
                <p class="mt-3 text-sm text-rose-700">Current late fee: ₱{{ number_format($rental->currentLateFee(), 2) }}</p>
            @endif
            @if (($rental->payment_destination['source'] ?? null) === 'owner_wallet')
                <p class="mt-4 text-xs leading-5 text-slate-600">{{ $owner ? 'You received the full booking amount in your e-wallet. Arrange the deposit refund after inspection and remit the processing fee manually.' : 'The owner holds the security deposit and arranges any refund after return and inspection.' }}</p>
            @endif
        </div>
    </dialog>
</div>
