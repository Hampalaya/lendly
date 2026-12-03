@props(['label', 'value', 'hint' => null, 'icon' => null, 'accent' => 'blue', 'href' => null, 'artwork' => null])

@php
    $tones = [
        'blue' => 'bg-blue-100 text-blue-700',
        'indigo' => 'bg-indigo-100 text-indigo-700',
        'emerald' => 'bg-emerald-100 text-emerald-800',
        'amber' => 'bg-amber-100 text-amber-800',
        'rose' => 'bg-rose-100 text-rose-700',
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['metric-card metric-card--linked']) }}>
@else
    <div {{ $attributes->class(['metric-card']) }}>
@endif
    @if ($artwork)
        <x-metric-artwork :name="$artwork" />
    @endif
    <div class="flex items-start justify-between gap-2">
        <p class="text-sm font-semibold leading-5 {{ $href ? 'text-blue-800' : 'text-slate-600' }}">{{ $label }}</p>
        @if ($icon)
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $tones[$accent] ?? $tones['blue'] }}">
                <x-icon :name="$icon" class="h-4 w-4" aria-hidden="true" />
            </span>
        @endif
    </div>
    <p class="metric-card__value"><span>{{ $value }}</span></p>
    @if ($hint)
        <p class="mt-1 text-xs leading-5 text-slate-600"><span>{{ $hint }}</span></p>
    @endif
@if ($href)
    </a>
@else
    </div>
@endif
