@props(['id', 'label', 'triggerLabel', 'icon', 'danger' => false, 'show' => false])

<div x-data {{ $attributes }}>
    <button type="button" x-on:click="$refs.dialog.showModal()" aria-haspopup="dialog" aria-controls="{{ $id }}" aria-label="{{ $label }}" title="{{ $label }}"
        @class(['inline-flex min-h-11 items-center gap-1.5 rounded-lg border-0 px-1 text-sm font-semibold underline-offset-4 transition-colors hover:underline', '[--action-icon-color:#be123c] [--action-icon-active-color:#9f1239]' => $danger])>
        <x-icon :name="$icon" class="h-5 w-5" aria-hidden="true" />
        {{ $triggerLabel }}
    </button>

    <dialog id="{{ $id }}" x-ref="dialog" wire:ignore.self aria-labelledby="{{ $id }}-title"
        @if ($show) x-init="$el.showModal()" @endif
        x-on:click.self="$refs.dialog.close()"
        x-on:close="$wire.clearForm()"
        class="profile-dialog fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto overscroll-contain rounded-3xl border border-slate-200 bg-white p-0 text-left text-slate-900 shadow-2xl backdrop:bg-slate-900/50">
        <div class="p-5 sm:p-7">
            <header class="mb-5 flex items-center gap-3">
                <span @class(['grid h-11 w-11 shrink-0 place-items-center rounded-2xl', 'bg-rose-50 text-rose-700' => $danger, 'bg-blue-50 text-blue-700' => ! $danger])>
                    <x-icon :name="$icon" aria-hidden="true" />
                </span>
                <h2 id="{{ $id }}-title" class="text-xl font-bold tracking-tight">{{ $label }}</h2>
            </header>
            {{ $slot }}
        </div>
    </dialog>
</div>
