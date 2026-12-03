<div class="grid gap-4 sm:grid-cols-2">
    @foreach ($photos as $kind => $label)
        @if ($selected->{$kind.'_path'})
            <figure class="min-w-0 overflow-hidden rounded-xl border border-slate-200">
                <a href="{{ route('identity.documents', ['submission' => $selected->id, 'kind' => $kind]) }}" target="_blank" rel="noopener noreferrer" class="block bg-slate-100 focus:outline-none focus:ring-4 focus:ring-blue-200">
                    <img src="{{ route('identity.documents', ['submission' => $selected->id, 'kind' => $kind]) }}" alt="{{ $label }} submitted for private administrator review" class="h-40 xl:h-48 w-full object-contain" />
                    <span class="sr-only">Open {{ strtolower($label) }} in a new tab</span>
                </a>
                <figcaption class="border-t border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700">{{ $label }} <span class="font-normal text-slate-500">· Open to inspect</span></figcaption>
            </figure>
        @endif
    @endforeach
</div>
