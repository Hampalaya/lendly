@props([
    'filters' => [],
    'filter' => 'all',
    'sort' => 'default',
    'placeholder' => 'Search records...',
    'searchLabel' => 'Search records',
    'label' => 'Record controls',
    'searchModel' => 'recordSearch',
    'filterModel' => 'filter',
])

<div {{ $attributes->class(['record-toolbar grid grid-cols-[minmax(0,1fr)_auto] items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 md:grid-cols-[minmax(10rem,20rem)_minmax(0,1fr)_auto]']) }} role="search" aria-label="{{ $label }}">
    <label class="relative col-span-2 min-w-0 md:col-span-1">
        <span class="sr-only">{{ $searchLabel }}</span>
        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
        <input type="search" wire:model.live.debounce.350ms="{{ $searchModel }}" maxlength="120" placeholder="{{ $placeholder }}" class="block h-11 w-full rounded-lg border-slate-300 pl-9 pr-3 text-sm focus:border-blue-500 focus:ring-blue-500" />
    </label>

    <div class="flex min-w-0 flex-wrap items-center justify-end gap-2" role="group" aria-label="Filter records">
        @if ($filters !== [])
            <label class="min-w-0">
                <span class="sr-only">Filter records</span>
                <select wire:model.live="{{ $filterModel }}" class="block h-11 w-44 max-w-full rounded-lg border-slate-300 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($filters as $value => $statusLabel)
                        <option value="{{ $value }}" @selected($filter === $value)>{{ $statusLabel }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        {{ $additionalFilters ?? '' }}
    </div>

    <button type="button" wire:click="toggleRecordSort" wire:loading.attr="disabled" wire:target="toggleRecordSort" aria-label="Sort records, {{ $sort === 'oldest' ? 'oldest first' : 'newest first' }}" title="{{ $sort === 'oldest' ? 'Show newest records first' : 'Show oldest records first' }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold transition-colors disabled:cursor-wait disabled:opacity-60">
        <x-icon :name="$sort === 'oldest' ? 'sort-ascending' : 'sort-descending'" class="h-4 w-4" aria-hidden="true" />
        {{ $sort === 'oldest' ? 'Oldest first' : 'Newest first' }}
    </button>
</div>
