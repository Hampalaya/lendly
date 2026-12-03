<div @if ($modal) x-data="{ section: 'payment' }" @endif>
    @unless ($modal)
        <x-page-header eyebrow="Administration" title="Offline payment settings" subtitle="Publish the payment method and recipient or collection instructions renters should use." />
    @endunless

    <div class="mx-auto px-3 py-3 sm:px-6 sm:py-4 {{ $modal ? 'space-y-2 sm:space-y-4' : 'max-w-3xl space-y-4 lg:py-8' }}">
        @if ($modal)
            <div class="flex items-center justify-between gap-4">
                <h2 id="offline-payment-title" class="text-xl font-semibold text-slate-900">Offline payment settings</h2>
                <button type="button" x-on:click="$dispatch('close-offline-payment')" aria-label="Close payment settings" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    <x-icon name="x-mark" class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>
            <div role="group" aria-label="Settings section" class="flex gap-1 rounded-xl bg-slate-200 p-1 md:hidden">
                @foreach (['payment' => 'Payment instructions', 'fees' => 'Fee rules'] as $key => $label)
                    <button type="button" aria-controls="offline-{{ $key }}" x-on:click="section = '{{ $key }}'" x-bind:aria-pressed="section === '{{ $key }}'" class="min-h-10 flex-1 rounded-lg px-2 text-sm font-semibold text-slate-600 aria-pressed:bg-white aria-pressed:text-blue-700 aria-pressed:shadow-sm">{{ $label }}</button>
                @endforeach
            </div>
        @else
            <a href="{{ route('admin.rentals.index') }}" wire:navigate class="text-sm font-semibold text-blue-700">← Back to transactions</a>
        @endif

        @if (session('status'))
            <p role="status" class="rounded-xl bg-green-50 px-4 py-2 text-sm text-green-800">{{ session('status') }}</p>
        @endif

        <div class="grid items-start gap-4 {{ $modal ? 'md:grid-cols-2' : '' }}">
            <section id="offline-payment" @if ($modal) x-bind:class="{ 'hidden md:block': section !== 'payment' }" @endif class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <h3 class="text-base font-bold text-slate-900 {{ $modal ? 'sr-only md:not-sr-only' : '' }}">Payment instructions</h3>
                <form wire:submit="save" class="mt-3 space-y-3">
                    <div>
                        <x-input-label required for="payment-method" value="Payment method" />
                        <select id="payment-method" wire:model="method" class="mt-1 w-full rounded-lg border-slate-300">
                            <option value="bank_transfer">Bank transfer</option>
                            <option value="cash">Cash collection</option>
                        </select>
                        <x-input-error :messages="$errors->get('method')" />
                    </div>
                    <div>
                        <x-input-label required for="payment-instructions" value="Instructions for renters" />
                        <p id="payment-instructions-hint" class="mt-1 text-xs text-slate-500">Give bank details or a cash collection location, hours and receipt instructions.</p>
                        <textarea id="payment-instructions" wire:model="instructions" rows="3" maxlength="3000" aria-describedby="payment-instructions-hint" class="mt-1 block w-full rounded-lg border-slate-300"></textarea>
                        <x-input-error :messages="$errors->get('instructions')" />
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="enabled" class="rounded border-slate-300">Accept new payment proof submissions</label>
                    <x-primary-button wire:loading.attr="disabled" wire:target="save">Save payment instructions</x-primary-button>
                </form>
            </section>

            <section id="offline-fees" @if ($modal) x-bind:class="{ 'hidden md:block': section !== 'fees' }" @endif class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <h3 class="text-base font-bold text-slate-900 {{ $modal ? 'sr-only md:not-sr-only' : '' }}">Fees and reservation rules</h3>
                <p class="mt-1 text-xs text-slate-500">Changes apply to future agreements. Both fees use the rental charge only.</p>
                <form wire:submit="saveFees" class="mt-3 space-y-3">
                    <div class="grid grid-cols-2 items-end gap-3">
                        <div>
                            <x-input-label required for="processing-rate" value="Processing fee (%)" />
                            <x-text-input id="processing-rate" type="number" min="0" max="100" step="0.01" wire:model="commission_rate" class="mt-1 w-full" />
                            <x-input-error :messages="$errors->get('commission_rate')" />
                        </div>
                        <div>
                            <x-input-label required for="cancellation-rate" value="Cancellation fee (%)" />
                            <x-text-input id="cancellation-rate" type="number" min="0" max="100" step="0.01" wire:model="cancellation_fee_percentage" class="mt-1 w-full" />
                            <x-input-error :messages="$errors->get('cancellation_fee_percentage')" />
                        </div>
                        <div>
                            <x-input-label required for="cancellation-hours" value="Late cancellation window (hours)" />
                            <x-text-input id="cancellation-hours" type="number" min="1" max="168" wire:model="cancellation_window_hours" class="mt-1 w-full" />
                            <x-input-error :messages="$errors->get('cancellation_window_hours')" />
                        </div>
                        <div>
                            <x-input-label required for="payment-hours" value="Payment reservation limit (hours)" />
                            <x-text-input id="payment-hours" type="number" min="1" max="168" wire:model="payment_window_hours" class="mt-1 w-full" />
                            <x-input-error :messages="$errors->get('payment_window_hours')" />
                        </div>
                    </div>
                    <x-primary-button wire:loading.attr="disabled" wire:target="saveFees">Save fee rules</x-primary-button>
                </form>
            </section>
        </div>
    </div>
</div>
