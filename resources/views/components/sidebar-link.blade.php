@props(['active' => false, 'icon' => null])

@php($label = trim(strip_tags((string) $slot)))

<a {{ $attributes->class(['workspace-link', 'is-current' => $active]) }}
   aria-label="{{ $label }}"
   @if ($active) aria-current="page" @endif
   :class="collapsed && 'lg:justify-center lg:px-0'" :title="collapsed ? @js($label) : null">
    @if ($icon)
        <x-icon :name="$icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
    @endif
    <span class="min-w-0 flex-1 truncate" :class="collapsed && 'lg:hidden'">{{ $slot }}</span>
    @isset($badge)
        <span class="rounded-full bg-sky-200 px-2 text-xs font-bold text-slate-900" :class="collapsed && 'lg:hidden'">{{ $badge }}</span>
    @endisset
</a>
