@php
    $extraFilters = collect([$condition, $brand, $minPrice, $maxPrice])->filter(fn ($value) => $value !== '' && $value !== null)->count();
    $hasFilters = $extraFilters || $category !== '' || $keyword !== '' || $location !== '' || $sort !== 'recent' || $rentalUnit !== 'day';
@endphp

<div x-data="{ filtersOpen: false }">
    <x-page-header :panel="true" class="page-header--rental-items" eyebrow="Marketplace" title="Find what you need to rent" subtitle="Explore items by category, location and rental period." />

    <div class="browse-content mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 lg:px-8">
        <div role="search" aria-label="Search rental listings" class="browse-search">
            <div class="browse-search__fields">
                <label class="browse-field">
                    <span>Search items</span>
                    <span class="relative block">
                        <x-icon name="search" class="browse-field__icon" aria-hidden="true" />
                        <input type="search" wire:model.live.debounce.400ms="keyword" placeholder="Tools, cameras, tents…" class="pl-10" />
                    </span>
                </label>
                <label class="browse-field">
                    <span>Location</span>
                    <span class="relative block">
                        <x-icon name="map-pin" class="browse-field__icon" aria-hidden="true" />
                        <input type="search" wire:model.live.debounce.400ms="location" aria-label="Filter by city or area" placeholder="City or area" class="pl-10" />
                    </span>
                </label>
                <label class="browse-field">
                    <span>Rental period</span>
                    <select wire:model.live="rentalUnit" aria-label="Rental pricing unit">
                        <option value="day">Rent by day</option>
                        <option value="hour">Rent by hour</option>
                    </select>
                </label>
                <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen" aria-controls="listing-filters"
                        class="ui-button ui-button--secondary browse-filter-toggle">
                    <x-icon name="filter" class="h-4 w-4" /> Filters
                    @if ($extraFilters)<span class="rounded-full bg-blue-100 px-2 text-xs text-blue-800">{{ $extraFilters }}</span>@endif
                </button>
            </div>
            <div id="listing-filters" x-show="filtersOpen" x-cloak x-transition.opacity class="browse-filters">
                <label class="browse-field"><span>Condition</span>
                    <select wire:model.live="condition">
                        <option value="">Any condition</option>
                        @foreach ($conditions as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach
                    </select>
                </label>
                <label class="browse-field"><span>Brand</span>
                    <select wire:model.live="brand">
                        <option value="">Any brand</option>
                        @foreach ($brands as $brandOption)<option value="{{ $brandOption }}">{{ $brandOption }}</option>@endforeach
                    </select>
                </label>
                @foreach (['minPrice' => 'Minimum', 'maxPrice' => 'Maximum'] as $model => $label)
                    <label class="browse-field"><span>{{ $label }} price (₱/{{ $rentalUnit === 'hour' ? 'hour' : 'day' }})</span>
                        <input type="number" min="0" step="any" wire:model.live.debounce.400ms="{{ $model }}" placeholder="Any" />
                    </label>
                @endforeach
            </div>
        </div>

        <div class="browse-layout">
            <label class="browse-field browse-category-select">
                <span>Categories</span>
                <select wire:model.live="category">
                    <option value="">All items</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </label>
            <nav class="browse-categories" aria-label="Listing categories">
                <h2 class="mb-2 px-2 text-base font-bold text-slate-900">Categories</h2>
                <button type="button" wire:click="$set('category', '')" aria-pressed="{{ $category === '' ? 'true' : 'false' }}" class="category-choice">
                    <span class="category-choice__icon"><x-icon name="list" class="h-4 w-4" /></span> All items
                </button>
                @foreach ($categories as $cat)
                    <button type="button" wire:key="category-{{ $cat->id }}" wire:click="$set('category', '{{ $cat->id }}')"
                            aria-pressed="{{ (string) $category === (string) $cat->id ? 'true' : 'false' }}" class="category-choice">
                        <span class="category-choice__icon"><x-icon :name="$cat->style()['icon']" class="h-4 w-4" /></span> {{ $cat->name }}
                    </button>
                @endforeach
            </nav>

            <div class="min-w-0">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900" aria-live="polite">{{ $listings->total() }} {{ Str::plural('item', $listings->total()) }} found</h2>
                        @if ($hasFilters)
                            <button type="button" wire:click="resetFilters" class="home-text-link">Clear filters</button>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <select wire:model.live="sort" aria-label="Sort listings" class="rounded-lg border-slate-300 text-sm">
                            <option value="recent">Recently added</option><option value="cheapest">Cheapest</option><option value="popular">Most popular</option>
                        </select>
                        <a href="{{ route('map') }}" wire:navigate class="home-text-link"><x-icon name="map-pin" class="h-4 w-4" /> View on Map</a>
                    </div>
                </div>

                @if ($listings->isEmpty())
                    <x-empty-state title="No listings match your filters" message="Try another location, category or search term.">
                        <span class="empty-state__icon"><x-icon name="search" class="h-6 w-6" /></span>
                    </x-empty-state>
                @else
                    <div class="listing-grid">
                        @foreach ($listings as $listing)
                            <x-listing-tile :listing="$listing" :rental-unit="$rentalUnit" />
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $listings->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
