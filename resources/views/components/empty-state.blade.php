@props(['title', 'message' => null])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-9 text-center']) }}>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <span class="empty-state__icon">
            <x-icon name="inbox" class="h-6 w-6" />
        </span>
    @endif
    <p class="text-base font-semibold text-slate-800">{{ $title }}</p>
    @if ($message)
        <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-600">{{ $message }}</p>
    @endif
</div>
