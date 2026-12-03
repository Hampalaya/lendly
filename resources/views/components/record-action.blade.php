@props(['icon', 'label', 'href' => null])

@php
    $actionAttributes = $attributes->class([
        'record-action inline-flex min-h-10 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold transition-colors disabled:cursor-wait disabled:opacity-60',
    ])->merge(['aria-label' => $label, 'title' => $label]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $actionAttributes }}>
        <x-icon :name="$icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
        {{ $label }}
    </a>
@else
    <button type="button" {{ $actionAttributes }}>
        <x-icon :name="$icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
        {{ $label }}
    </button>
@endif
