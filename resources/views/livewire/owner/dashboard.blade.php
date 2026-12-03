<div>
    <x-page-header :panel="true" class="page-header--rental-items" eyebrow="Owning" title="Owner dashboard" subtitle="Manage your listings, review rental requests, and track your earnings.">
        <x-slot:shortcuts>
            <a href="{{ route('owner.listings.create') }}" wire:navigate class="ui-button ui-button--primary">
                <x-icon name="tag" class="h-4 w-4" aria-hidden="true" />
                <span>New listing</span>
            </a>
        </x-slot:shortcuts>
    </x-page-header>
    <div class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <section aria-label="Owner overview">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-stat-card label="Pending rental requests" :href="route('owner.rental-requests.index', ['filter' => 'requested'])" :value="$pendingRequestsCount" artwork="pending" class="metric-card--compact-art" />
                <x-stat-card label="Active rentals" :href="route('owner.rentals.index', ['filter' => 'active'])" :value="$activeRentalsCount" artwork="keys" class="metric-card--compact-art" />
                <x-stat-card label="Active listings" :href="route('owner.listings.index', ['filter' => 'published'])" :value="$activeListingsCount" artwork="listings" class="metric-card--compact-art" />
                <x-stat-card label="Total earnings" :value="'₱' . number_format($totalEarnings, 2)" hint="Net of refunds and adjustments" artwork="fees" class="metric-card--compact-art" />
            </div>
        </section>

        <div class="grid items-start gap-5 xl:grid-cols-2">
            <section class="min-w-0 space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Requests to review</h2>
                    <a href="{{ route('owner.rental-requests.index', ['filter' => 'requested']) }}" wire:navigate class="text-xs font-medium text-blue-600 hover:text-blue-800">Review requests</a>
                </div>
                <div>
                    @if ($pendingRequests->isEmpty())
                        <p class="rounded-lg bg-slate-50 px-4 py-5 text-sm text-slate-600">No rental requests are waiting for your review.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-left text-xs text-slate-600">
                                    <tr>
                                        <th scope="col" class="px-4 py-3">Listing</th>
                                        <th scope="col" class="px-4 py-3">Renter</th>
                                        <th scope="col" class="px-4 py-3">Rental period</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($pendingRequests as $request)
                                        <tr wire:key="pending-request-{{ $request->id }}">
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-3">
                                                    @if ($request->listing->images->first())
                                                        <img alt="" src="{{ $request->listing->images->first()->url() }}" class="h-10 w-10 rounded-lg object-cover">
                                                    @else
                                                        <div class="h-10 w-10 rounded-lg bg-slate-100"></div>
                                                    @endif
                                                    <span class="font-medium text-slate-800">{{ $request->listing->name }}</span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-slate-500">{{ $request->renter->name }}</td>
                                            <td class="px-4 py-3 text-slate-500"><x-rental-period :booking="$request" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <h2 class="text-lg font-bold text-slate-900">Net rental earnings</h2>
                <p class="mt-1 text-sm text-slate-600">Last 6 months, by payment month</p>
                <x-line-chart :data="$monthlyEarnings" color="#2563eb" class="mt-4 overflow-x-auto" />
            </section>
        </div>

        @if ($awaitingAgreementCount || $proofsUnderReviewCount)
            <section class="flex flex-wrap items-center gap-x-6 gap-y-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                <h2 class="text-sm font-semibold text-slate-900">Rental follow-ups</h2>
                @if ($awaitingAgreementCount)
                    <a href="{{ route('owner.rental-requests.index', ['filter' => 'awaiting_agreement']) }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">{{ $awaitingAgreementCount }} awaiting agreement</a>
                @endif
                @if ($proofsUnderReviewCount)
                    <a href="{{ route('owner.rentals.index') }}" wire:navigate class="text-sm font-medium text-blue-700 hover:underline">Payment proofs to review ({{ $proofsUnderReviewCount }})</a>
                @endif
            </section>
        @endif

        <section class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-slate-900">Recent completed transactions</h2>
                <a href="{{ route('owner.rentals.index', ['filter' => 'completed']) }}" wire:navigate class="text-xs font-medium text-blue-600 hover:text-blue-800">View all completed rentals</a>
            </div>
            <div class="mt-3">
                @if ($completedRentals->isEmpty())
                    <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No completed rentals yet.</p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption class="sr-only">Your five most recently completed rental transactions</caption>
                            <thead class="bg-slate-50 text-left text-xs text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Rental</th>
                                    <th scope="col" class="px-4 py-3">Renter</th>
                                    <th scope="col" class="px-4 py-3">Completed</th>
                                    <th scope="col" class="px-4 py-3 text-right">Net earnings</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($completedRentals as $rental)
                                    <tr wire:key="completed-rental-{{ $rental->id }}">
                                        <td class="px-4 py-3"><a href="{{ route('owner.rentals.show', $rental) }}" wire:navigate class="font-medium text-blue-600 hover:text-blue-800">#{{ $rental->id }} · {{ $rental->listing->name }}</a></td>
                                        <td class="px-4 py-3 text-slate-600">{{ $rental->renter->name }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $rental->completed_at?->copy()->setTimezone('Asia/Manila')->format('M d, Y') ?? '—' }}</td>
                                        <td class="px-4 py-3 text-right font-medium text-slate-800">₱{{ number_format($rental->ownerEarnings(), 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
