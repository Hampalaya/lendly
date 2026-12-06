@props(['listing', 'rentalUnit'])

@php($availability = $listing->availabilityStatus())
<a href="{{ route('listings.show', $listing) }}" wire:navigate wire:key="listing-{{ $listing->id }}" class="listing-tile group">
    @php($photo = $listing->images->first())
    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100" x-data="{ photoFailed: @js(! $photo) }">
        @if ($photo)
            <img src="{{ $photo->url() }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                 x-show="!photoFailed" x-on:error="photoFailed = true" x-init="if ($el.complete && !$el.naturalWidth) photoFailed = true">
        @endif
        <span class="grid h-full place-items-center text-slate-400" x-show="photoFailed" @if ($photo) x-cloak @endif>
            <x-icon :name="$listing->category->style()['icon']" class="h-12 w-12" />
        </span>
        <x-category-badge :category="$listing->category" class="absolute left-3 top-3 shadow-sm" />
    </div>
    <div class="p-4">
        <h3 class="break-words text-lg font-bold tracking-tight text-slate-900">{{ $listing->name }}</h3>
        <p class="mt-1 flex items-center gap-1 text-sm text-slate-600">
            <x-icon name="map-pin" class="h-4 w-4 shrink-0" /> {{ $listing->location }}
        </p>
        <div class="mt-3 flex flex-wrap items-center gap-2"><x-badge :color="$availability->badgeColor()">{{ $availability->label() }}</x-badge><span class="text-xs text-slate-600">{{ $listing->condition->label() }}</span></div>
        <p class="mt-4 border-t border-slate-100 pt-3 text-lg font-bold text-slate-900">
            ₱{{ number_format($rentalUnit === 'hour' ? $listing->price_per_hour : $listing->price_per_day, 0) }}<span class="text-sm font-normal text-slate-600"> / {{ $rentalUnit === 'hour' ? 'hour' : 'day' }}</span>
        </p>
    </div>
</a>
