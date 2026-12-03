<div>
    <x-page-header :panel="true" class="page-header--rental-items" eyebrow="Platform management" title="Admin dashboard"
                   subtitle="Review identity submissions and listings, track rentals, and resolve disputes." />

    <div class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <section aria-label="Platform overview" class="dashboard-metrics--admin grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total users" href="#user-directory" :value="$totalUsers" hint="{{ $suspendedUsers }} suspended" artwork="users" />
            <x-stat-card label="Active listings" :href="route('admin.listings.index')" :value="$activeListingsCount" artwork="listings" />
            <x-stat-card label="Active rentals" :href="route('admin.rentals.index', ['status' => 'active'])" :value="$activeRentalsCount" artwork="keys" />
            <x-stat-card label="Accrued processing fees" :value="'₱' . number_format($platformRevenue, 2)" hint="Owner remittances are tracked manually" artwork="fees" />
        </section>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Review queues</h2>
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ([
                        ['Identity submissions', $pendingIdentityCount, route('admin.identity-submissions.index')],
                        ['Listings awaiting approval', $pendingListingsCount, route('admin.listings.index', ['filter' => 'pending_approval'])],
                        ['Open disputes', $openDisputesCount, route('admin.disputes.index')],
                        ['Overdue rentals', $overdueRentalsCount, route('admin.rentals.index', ['status' => 'overdue'])],
                    ] as [$label, $count, $url])
                        <li>
                            <a href="{{ $url }}" wire:navigate class="flex items-center gap-3 rounded-md px-2 py-3 text-sm font-semibold text-blue-800 hover:bg-blue-50 focus-visible:bg-blue-50">
                                <span class="flex-1">{{ $label }}</span>
                                <span @class(['rounded-full px-2.5 py-0.5 tabular-nums', 'bg-amber-100 text-amber-900' => $count > 0, 'bg-slate-100 text-slate-600' => $count === 0])>{{ $count }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Rentals by status</h2>
                <div class="my-4">
                    @if ($rentalsByStatus->isEmpty())
                        <p class="text-sm text-slate-600">No rentals yet.</p>
                    @else
                        <x-pie-chart :data="$rentalsByStatus" />
                    @endif
                </div>
                <a href="{{ route('admin.rentals.index', ['status' => 'completed']) }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Completed rentals ({{ $completedRentalsCount }})</a>
            </section>
        </div>

        <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Processing fees over time</h2>
            <p class="mt-1 text-sm text-slate-600">Last 6 months, by payment month</p>
            <x-line-chart :data="$monthlyRevenue" color="#2563eb" class="mx-auto mt-4 max-w-3xl overflow-x-auto" />
        </section>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 id="user-directory" class="text-lg font-bold text-slate-900">User directory</h2>
            <x-record-toolbar class="mt-3" :filter="$userStatus" :sort="$recordSort" :filters="['all' => 'All Accounts', 'active' => 'Active', 'suspended' => 'Suspended']" search-model="search" filter-model="userStatus" placeholder="Search by name or email..." search-label="Search users" label="User directory controls" />
            <div class="mt-4 overflow-hidden overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="border-b-2 border-indigo-100 bg-indigo-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-700">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-700">Email</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-700">Role</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-700">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-700">Joined</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-indigo-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user->id }}" class="hover:bg-slate-50/75">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">
                                            {{ Str::of($user->name)->substr(0, 1)->upper() }}
                                        </span>
                                        <span class="font-medium text-slate-800">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-500">{{ $user->email }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $user->role->label() }}</td>
                                <td class="px-4 py-3">
                                    @if ($user->isSuspended())
                                        <x-badge color="red">Suspended</x-badge>
                                    @else
                                        <x-badge color="green">Active</x-badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-500">{{ $user->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if (! $user->isAdmin() && $user->id !== auth()->id())
                                        <button
                                            type="button"
                                            wire:click="toggleSuspension({{ $user->id }})"
                                            wire:confirm="Are you sure you want to {{ $user->isSuspended() ? 'reactivate' : 'suspend' }} {{ $user->name }}?"
                                            class="{{ $user->isSuspended() ? 'text-xs font-medium text-blue-600 hover:text-blue-800' : 'ui-button ui-button--danger' }}"
                                        >
                                            {{ $user->isSuspended() ? 'Reactivate' : 'Suspend' }}
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-400">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>
