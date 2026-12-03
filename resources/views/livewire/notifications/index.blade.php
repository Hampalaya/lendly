<div wire:poll.5s.visible>
    <x-page-header title="Notifications" subtitle="Recent activity and updates for your account.">
        <x-slot:actions>
            <button type="button" wire:click="markAllAsRead" wire:loading.attr="disabled" wire:target="markAllAsRead" class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-semibold transition-colors disabled:opacity-60">
                <x-icon name="envelope-open" class="h-4 w-4" aria-hidden="true" />
                Mark all read
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-3 px-4 pb-6 pt-3 sm:px-6 lg:px-8">
        <x-record-toolbar :sort="$recordSort" placeholder="Search notifications..." search-label="Search notifications" label="Notification controls">
            <x-slot:additionalFilters>
                <label class="min-w-0">
                    <span class="sr-only">Notification category</span>
                    <select wire:model.live="typeFilter" class="block h-11 w-44 max-w-full rounded-lg border-slate-300 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach (['all' => 'All Categories', 'verification' => 'Verification', 'listings' => 'Listings', 'requests' => 'Requests and approvals', 'payments' => 'Payments and deposits', 'messages' => 'Messages', 'rentals' => 'Rentals and disputes'] as $value => $category)
                            <option value="{{ $value }}" @selected($typeFilter === $value)>{{ $category }}</option>
                        @endforeach
                    </select>
                </label>
            </x-slot:additionalFilters>
        </x-record-toolbar>

        @if ($notifications->isEmpty())
            @if (trim($recordSearch) !== '' || $typeFilter !== 'all')
                <x-empty-state title="No matching notifications" message="Try a different search or filter." />
            @else
                <x-empty-state title="You're all caught up" message="New account activity will appear here." />
            @endif
        @else
            <ul aria-label="Notifications" class="divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                @foreach ($notifications as $notification)
                    <li wire:key="notification-{{ $notification->id }}">
                        <a
                            href="{{ $notification->data['url'] ?? '#' }}"
                            wire:navigate
                            wire:click="markAsRead('{{ $notification->id }}')"
                            class="grid grid-cols-[0.5rem_minmax(0,1fr)] items-baseline gap-x-3 gap-y-1 px-4 py-4 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600 sm:grid-cols-[0.5rem_minmax(0,1fr)_auto] sm:px-5"
                        >
                            @if (! $notification->read_at)
                                <span class="h-2 w-2 rounded-full bg-blue-600"><span class="sr-only">Unread</span></span>
                            @endif
                            <span class="col-start-2 row-start-1 break-words text-sm leading-5 {{ $notification->read_at ? 'font-medium text-slate-700' : 'font-semibold text-slate-900' }}">
                                {{ $notification->data['title'] }}
                            </span>
                            <span class="col-start-2 row-start-2 break-words text-sm leading-6 text-slate-600">{{ $notification->data['message'] }}</span>
                            <time datetime="{{ $notification->created_at->toAtomString() }}" class="col-start-2 text-xs text-slate-500 sm:col-start-3 sm:row-start-1">{{ $notification->created_at->diffForHumans() }}</time>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($notifications->hasPages())
                {{ $notifications->links() }}
            @endif
        @endif
    </div>
</div>
