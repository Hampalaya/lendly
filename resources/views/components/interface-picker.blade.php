@props(['show' => false])

@if ($show)
    <dialog
        x-data
        x-init="$el.showModal()"
        @cancel.prevent="$wire.cancelInterfaceSelection()"
        aria-labelledby="interface-picker-title"
        aria-describedby="interface-picker-description"
        class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-3xl border-0 bg-white p-4 text-slate-900 shadow-2xl backdrop:bg-slate-950/50 backdrop:backdrop-blur-sm sm:p-8"
    >
        <div class="flex items-start justify-between gap-3">
            <h2 id="interface-picker-title" class="text-2xl font-bold leading-tight tracking-tight text-[#071a3d] sm:max-w-sm sm:text-3xl">How would you like to use Lendly?</h2>
            <button type="button" wire:click="cancelInterfaceSelection" wire:loading.attr="disabled" aria-label="Close interface picker" class="rounded-full p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <x-icon name="x-mark" class="h-4 w-4" />
            </button>
        </div>

        <p id="interface-picker-description" class="mt-2 text-base leading-6 text-slate-600">Choose a role for this sign-in.</p>
        <x-input-error :messages="$errors->get('interface')" class="mt-2" />

        <div class="mt-6 grid grid-cols-2 gap-2 sm:gap-4">
            <button type="button" wire:click="chooseInterface('renter')" wire:loading.attr="disabled" class="flex min-w-0 flex-col items-start rounded-2xl border border-blue-200 bg-blue-50/60 p-3 text-left transition-colors hover:border-blue-400 hover:bg-blue-100/70 focus-visible:outline-blue-600 disabled:cursor-wait disabled:opacity-60 sm:p-6">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-blue-100 text-blue-700 sm:h-14 sm:w-14">
                    <x-icon name="rental-bag" class="!h-7 !w-7" aria-hidden="true" />
                </span>
                <span class="mt-4 text-xl font-bold sm:text-2xl">Renter</span>
                <span class="mt-1.5 text-base leading-6 text-slate-700">Find items nearby and request the dates you need.</span>
            </button>

            <button type="button" wire:click="chooseInterface('owner')" wire:loading.attr="disabled" class="flex min-w-0 flex-col items-start rounded-2xl border border-emerald-200 bg-emerald-50/60 p-3 text-left transition-colors hover:border-emerald-400 hover:bg-emerald-100/70 focus-visible:outline-emerald-700 disabled:cursor-wait disabled:opacity-60 sm:p-6">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-100 text-emerald-800 sm:h-14 sm:w-14">
                    <x-icon name="storefront" class="!h-7 !w-7" aria-hidden="true" />
                </span>
                <span class="mt-4 text-xl font-bold sm:text-2xl">Owner</span>
                <span class="mt-1.5 text-base leading-6 text-slate-700">List your items, set rental rates, and manage requests.</span>
            </button>
        </div>

        <p class="mt-6 border-t border-slate-200 pt-4 text-sm leading-6 text-slate-600 sm:text-base">You can switch roles later using the same account.</p>
    </dialog>
@endif
