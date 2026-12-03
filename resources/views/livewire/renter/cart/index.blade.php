<div class="min-h-screen bg-slate-50" wire:poll.15s.visible>
    <x-page-header eyebrow="Renting" title="My rental cart" subtitle="Choose your items, rental dates and handover, then send requests to their owners." />
    <x-identity-review-notice />
    <x-input-error :messages="$errors->get('identity')" class="mx-4 mt-4" role="alert" />

    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        @if (session('status'))
            <p role="status" class="mb-5 rounded-xl bg-blue-50 p-4 text-sm text-blue-800">{{ session('status') }}</p>
        @endif
        <x-input-error :messages="$errors->get('cart')" class="mb-4" role="alert" />
        <x-input-error :messages="$errors->get('selected')" class="mb-4" role="alert" />
        <x-input-error :messages="$errors->get('listing')" class="mb-4" role="alert" />
        <x-input-error :messages="$errors->get('waitlist')" class="mb-4" role="alert" />

        @if ($waitlistEntries->isNotEmpty())
            <section class="mb-6 rounded-2xl border border-blue-100 bg-white p-5" aria-labelledby="waitlist-title">
                <h2 id="waitlist-title" class="text-lg font-semibold text-slate-900">My availability waitlist</h2>
                <p class="mt-2 text-sm text-slate-600">Alerts are sent in joining order when your exact dates are available. An alert does not reserve the item. Review the current price and send a request for owner approval.</p>
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($waitlistEntries as $entry)
                        <li wire:key="waitlist-{{ $entry->id }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                            <div><p class="font-semibold text-slate-800">{{ $entry->listing?->name ?? 'Removed item' }}</p><p class="mt-1 text-sm text-slate-500">{{ $entry->details['start_date'] }} {{ $entry->details['start_time'] ?? '' }} – {{ $entry->details['end_date'] }} {{ $entry->details['end_time'] ?? '' }} · {{ $entry->notified_at ? 'Availability alert sent — check dates again' : 'Waiting for these dates' }}</p></div>
                            <div class="flex items-center gap-4">
                                @if ($entry->listing && ! $entry->listing->trashed())<a href="{{ route('renter.rental-requests.create', ['listing' => $entry->listing_id, 'waitlist' => $entry->id]) }}" wire:navigate class="text-sm font-semibold text-blue-700">Review dates</a>@endif
                                <x-danger-button type="button" wire:click="leaveWaitlist({{ $entry->id }})" wire:loading.attr="disabled">Leave waitlist</x-danger-button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($items->isEmpty())
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-blue-50 text-blue-600"><x-icon name="inbox" class="h-7 w-7" aria-hidden="true" /></span>
                <h2 class="mt-5 text-lg font-semibold text-slate-900">Your rental cart is empty</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Find an item, choose your dates and add it here. You can review several rentals before sending any requests.</p>
                <a href="{{ route('listings.index') }}" wire:navigate class="mt-6 inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">Browse listings</a>
            </section>
        @else
            <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <label class="flex min-h-10 items-center gap-3 text-sm font-semibold text-slate-700">
                    <input type="checkbox" wire:click="selectAll" @checked(count($selected) === $items->count()) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                    Select all ({{ $items->count() }})
                </label>
                <div class="ml-auto flex items-center gap-3">
                    <button type="button" wire:click="removeSelected" :disabled="$wire.selected.length === 0" @disabled(! count($selected))
                            wire:confirm="Remove the selected items from your cart?"
                            aria-label="Remove selected items" title="Remove selected items" class="ui-button ui-button--danger ui-button--icon">
                        <x-icon name="trash" class="h-5 w-5" aria-hidden="true" />
                    </button>
                    <a href="{{ route('listings.index') }}" wire:navigate class="inline-flex min-h-10 items-center rounded-lg text-sm font-semibold text-blue-700 hover:underline focus:outline-none focus:ring-4 focus:ring-blue-100">Continue browsing</a>
                </div>
            </div>

            <div x-data="{ expanded: false }" wire:key="cart-review" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <button id="cart-review-toggle" type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()"
                        class="flex w-full items-center gap-3 px-4 py-4 text-left hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500 sm:gap-5 sm:px-6">
                    <span class="min-w-0 flex-1">
                        <span class="block text-base font-bold text-slate-900 sm:text-lg">Review your selection</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ count($selected) }} {{ Str::plural('item', count($selected)) }} selected</span>
                    </span>
                    <span class="text-right" aria-live="polite">
                        <span class="block text-xs text-slate-500">Selected estimate</span>
                        <span class="block font-bold tabular-nums text-slate-900 sm:text-xl">₱{{ number_format($selectedTotal, 2) }}</span>
                    </span>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-blue-50 text-blue-700">
                        <x-icon name="chevron-down" class="h-5 w-5 transition-transform" ::class="{ 'rotate-180': expanded }" aria-hidden="true" />
                    </span>
                </button>
                <div class="min-w-0">
                    @foreach ($groups as $ownerId => $ownerItems)
                        @php
                            $ownerName = $ownerItems->first()->listing?->owner?->name ?? 'Unavailable owner';
                            $ownerSelected = $ownerItems->every(fn ($entry) => in_array($entry->id, $selected));
                        @endphp
                        <section wire:key="cart-owner-{{ $ownerId }}" aria-labelledby="cart-owner-{{ $ownerId }}">
                            <header class="flex items-center gap-3 border-y border-slate-100 bg-slate-50 px-4 py-3 sm:px-6">
                                <input id="select-owner-{{ $ownerId }}" type="checkbox" wire:click="selectOwner({{ (int) $ownerId }})" @checked($ownerSelected) aria-label="Select all items from {{ $ownerName }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                                <x-icon name="user-circle" class="h-5 w-5 shrink-0 text-slate-400" aria-hidden="true" />
                                <h2 id="cart-owner-{{ $ownerId }}" class="min-w-0 break-words text-sm font-semibold text-slate-800">{{ $ownerName }}</h2>
                                <span class="ml-auto shrink-0 text-xs text-slate-500">{{ $ownerItems->count() }} item{{ $ownerItems->count() === 1 ? '' : 's' }}</span>
                            </header>

                            <div class="divide-y divide-slate-100">
                                @foreach ($ownerItems as $item)
                                    @php
                                        $listing = $item->listing;
                                        $unavailable = ! $listing || $listing->trashed() || ! $listing->isPublished() || ! $listing->is_available || $listing->reopen_required || $listing->hasPhysicalBlocker() || ! $listing->owner || $listing->owner->trashed() || $listing->owner->isSuspended();
                                        $photo = $listing?->images->first();
                                        $savedMethod = $edits[$item->id]['fulfillment_method'] ?? $item->fulfillment_method;
                                    @endphp
                                    <article class="px-4 py-4 sm:px-6" wire:key="cart-item-{{ $item->id }}" aria-labelledby="cart-item-title-{{ $item->id }}">
                                        <div class="flex items-center gap-2 sm:gap-4">
                                            <input id="select-item-{{ $item->id }}" type="checkbox" wire:model.live="selected" value="{{ $item->id }}" aria-label="Select {{ $listing?->name ?? 'unavailable item' }}" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                                            <div class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-100 bg-slate-50 p-1 sm:h-20 sm:w-20">
                                                @if ($photo)
                                                    <img src="{{ $photo->url() }}" alt="" class="h-full w-full object-contain" loading="lazy" x-on:error="$el.hidden = true; $el.nextElementSibling.hidden = false" />
                                                    <span hidden><x-icon name="archive" class="h-7 w-7 text-slate-300" aria-hidden="true" /></span>
                                                @else
                                                    <x-icon name="archive" class="h-7 w-7 text-slate-300" aria-hidden="true" />
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <h3 id="cart-item-title-{{ $item->id }}" class="break-words text-sm font-semibold text-slate-900">
                                                    @if ($listing && ! $listing->trashed() && $listing->isPublished())
                                                        <a href="{{ route('listings.show', $listing) }}" wire:navigate class="rounded hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">{{ $listing->name }}</a>
                                                    @else
                                                        {{ $listing?->name ?? 'Unavailable item' }}
                                                    @endif
                                                </h3>
                                                <p class="mt-1 text-xs text-slate-500">{{ $item->start_date->format('M j, Y') }} – {{ $item->end_date->format('M j, Y') }} · {{ ucfirst($item->fulfillment_method) }}</p>
                                                <p class="mt-2 text-base font-bold text-slate-900">₱{{ number_format($item->totalAmount(), 2) }} <span class="text-xs font-normal text-slate-500">estimated total</span></p>
                                            </div>
                                            <x-danger-button type="button" wire:click="remove({{ $item->id }})" wire:loading.attr="disabled"
                                                    aria-label="Remove {{ $listing?->name ?? 'unavailable item' }} from cart" title="Remove item" class="ui-button--icon">
                                                <x-icon name="trash" class="h-5 w-5" aria-hidden="true" />
                                            </x-danger-button>
                                        </div>

                                        @if ($unavailable)
                                            <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800" role="status">Currently unavailable. This listing or owner is no longer accepting requests. You can remove it from your cart.</p>
                                        @endif

                                        <form x-show="expanded" x-cloak wire:submit="updateItem({{ $item->id }})" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                                            <div class="grid gap-3 sm:grid-cols-3">
                                                <div>
                                                    <x-input-label required :for="'cart-start-'.$item->id" value="Start date" />
                                                    <x-text-input :id="'cart-start-'.$item->id" type="date" wire:model="edits.{{ $item->id }}.start_date" min="{{ max(now('Asia/Manila')->toDateString(), $listing?->available_from?->toDateString() ?? '') }}" max="{{ $listing?->available_until?->toDateString() }}" :disabled="$unavailable" class="mt-1 w-full text-sm" />
                                                    <x-input-error :messages="$errors->get('items.'.$item->id.'.start_date')" class="mt-1" />
                                                    <x-input-error :messages="$errors->get('edits.'.$item->id.'.start_date')" class="mt-1" />
                                                </div>
                                                <div>
                                                    <x-input-label required :for="'cart-end-'.$item->id" value="End date" />
                                                    <x-text-input :id="'cart-end-'.$item->id" type="date" wire:model="edits.{{ $item->id }}.end_date" min="{{ max($edits[$item->id]['start_date'] ?? '', now('Asia/Manila')->toDateString(), $listing?->available_from?->toDateString() ?? '') }}" max="{{ $listing?->available_until?->toDateString() }}" :disabled="$unavailable" class="mt-1 w-full text-sm" />
                                                    <x-input-error :messages="$errors->get('items.'.$item->id.'.end_date')" class="mt-1" />
                                                    <x-input-error :messages="$errors->get('edits.'.$item->id.'.end_date')" class="mt-1" />
                                                </div>
                                                <div>
                                                    <x-input-label required :for="'cart-handover-'.$item->id" value="Handover" />
                                                    <select id="cart-handover-{{ $item->id }}" wire:model="edits.{{ $item->id }}.fulfillment_method" @disabled($unavailable) class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-slate-50 disabled:text-slate-400">
                                                        <option value="">Choose handover</option>
                                                        @if ($listing?->pickup_available)<option value="pickup">Pickup</option>@elseif ($savedMethod === 'pickup')<option value="pickup" disabled>Pickup (unavailable)</option>@endif
                                                        @if ($listing?->delivery_available)<option value="delivery">Delivery</option>@elseif ($savedMethod === 'delivery')<option value="delivery" disabled>Delivery (unavailable)</option>@endif
                                                    </select>
                                                    <x-input-error :messages="$errors->get('items.'.$item->id.'.fulfillment_method')" class="mt-1" />
                                                    <x-input-error :messages="$errors->get('edits.'.$item->id.'.fulfillment_method')" class="mt-1" />
                                                </div>
                                            </div>
                                            @if ($item->starts_at || $item->rental_unit === 'hour')
                                                <div class="grid gap-3 sm:grid-cols-2">
                                                    <div><x-input-label required :for="'cart-start-time-'.$item->id" value="Start time (Philippine time)" /><x-text-input :id="'cart-start-time-'.$item->id" type="time" wire:model="edits.{{ $item->id }}.start_time" class="mt-1 w-full" /><x-input-error :messages="$errors->get('items.'.$item->id.'.start_time')" /></div>
                                                    <div><x-input-label required :for="'cart-end-time-'.$item->id" value="Return time (Philippine time)" /><x-text-input :id="'cart-end-time-'.$item->id" type="time" wire:model="edits.{{ $item->id }}.end_time" class="mt-1 w-full" /><x-input-error :messages="$errors->get('items.'.$item->id.'.end_time')" /></div>
                                                </div>
                                            @endif
                                            <p class="text-xs leading-5 text-slate-500"><x-rental-period :booking="$item" /></p>
                                            <div class="flex flex-wrap items-center justify-between gap-3">
                                                <x-secondary-button type="submit" wire:loading.attr="disabled" wire:target="updateItem({{ $item->id }})" :disabled="$unavailable" class="min-h-10 text-xs">Update dates &amp; handover</x-secondary-button>
                                                @if (! $unavailable && in_array($item->id, $waitlistableIds, true))<button type="button" wire:click="joinWaitlist({{ $item->id }})" wire:loading.attr="disabled" class="min-h-10 rounded px-2 text-xs font-semibold text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">Join waitlist for saved dates</button>@endif
                                            </div>
                                        </form>
                                        <x-input-error :messages="$errors->get('items.'.$item->id)" class="mt-3" role="alert" />
                                        <x-input-error :messages="$errors->get('items.'.$item->id.'.dates')" class="mt-3" role="alert" />
                                        <x-input-error :messages="$errors->get('items.'.$item->id.'.listing')" class="mt-3" role="alert" />
                                        <x-input-error :messages="$errors->get('items.'.$item->id.'.terms')" class="mt-3" role="alert" />

                                        <details x-show="expanded" x-cloak class="mt-4 rounded-xl border border-slate-100 bg-slate-50/60 px-4 py-3 text-sm">
                                            <summary class="cursor-pointer rounded font-medium text-slate-600 focus:outline-none focus:ring-4 focus:ring-blue-100">Charges and item rules</summary>
                                            <dl class="mt-3 space-y-2 text-xs">
                                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Rental rate</dt><dd class="font-medium text-slate-800">@if ($item->rental_unit === 'hour')₱{{ number_format($item->terms['price_per_hour'], 2) }}/hour @else ₱{{ number_format($item->terms['price_per_day'], 2) }}/day @endif</dd></div>
                                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Rental fee</dt><dd class="font-medium text-slate-800">₱{{ number_format($item->rentalFee(), 2) }}</dd></div>
                                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Processing fee ({{ rtrim(rtrim(number_format($item->terms['commission_rate'], 2), '0'), '.') }}%)</dt><dd class="font-medium text-slate-800">₱{{ number_format($item->commissionAmount(), 2) }}</dd></div>
                                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Refundable security deposit</dt><dd class="font-medium text-slate-800">₱{{ number_format($item->terms['security_deposit'], 2) }}</dd></div>
                                            </dl>
                                            <p class="mt-4 text-xs font-semibold text-slate-700">Item rules</p>
                                            <p class="mt-1 whitespace-pre-line break-words text-xs leading-5 text-slate-500">{{ $item->terms['rental_rules'] ?: 'No additional item-specific rules.' }}</p>
                                        </details>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                <section x-show="expanded" x-cloak aria-label="Selected rentals summary" class="grid gap-5 border-t border-slate-200 px-4 py-5 sm:px-6 lg:grid-cols-2 lg:gap-10">
                    <div>
                        <h2 class="font-semibold text-slate-900">Request summary</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Your estimate includes rental fees, processing fees and refundable deposits. Save any changes to dates and handover before sending.</p>
                        <p class="mt-2 text-xs leading-5 text-slate-500">Cart drafts do not reserve items. Each owner receives a separate request. After approval, both parties review the agreement and each booking is paid separately.</p>
                    </div>
                    <form wire:submit="checkout" class="space-y-4">
                        <label for="cart-accept-terms" class="flex items-start gap-3 text-sm leading-6 text-slate-700">
                            <input id="cart-accept-terms" type="checkbox" wire:model="accept_terms" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                            <span>I have reviewed the selected items, saved dates, handover, rates, fees, deposits and item rules. <x-required-mark /></span>
                        </label>
                        <x-input-error :messages="$errors->get('accept_terms')" role="alert" />
                        <x-primary-button wire:loading.attr="disabled" wire:target="checkout" :disabled="count($selected) === 0" class="min-h-11 w-full justify-center rounded-xl disabled:cursor-not-allowed disabled:opacity-50">Send rental requests</x-primary-button>
                        <p class="text-center text-xs font-medium text-slate-500">No payment is taken now.</p>
                    </form>
                </section>
            </div>
        @endif
    </div>
</div>
