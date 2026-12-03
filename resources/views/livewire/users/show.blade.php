<div class="public-profile-page min-h-screen bg-slate-50">
    <x-page-header eyebrow="Community" title="Public profile" subtitle="Rental listings and reviews from completed rentals." />

    <div class="public-profile-content w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('listings.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                <x-icon name="chevron-down" class="h-4 w-4 rotate-90" aria-hidden="true" /> Back to browse
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700"><x-icon name="user-circle" class="h-4 w-4" aria-hidden="true" /> Lendly community</span>
        </div>

        <div class="public-profile-grid">
            <aside class="min-w-0 space-y-5" aria-label="Member profile and reviews">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="member-name">
                    <div class="profile-cover profile-cover--member px-5 pb-4 pt-8">
                        <div class="flex flex-wrap items-end justify-between gap-2">
                            @if ($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}’s profile photo" class="h-16 w-16 rounded-2xl border-4 border-white object-cover shadow-sm" />
                            @else
                                <span class="grid h-16 w-16 place-items-center rounded-2xl border-4 border-white bg-blue-100 text-2xl font-bold text-blue-700 shadow-sm" aria-hidden="true">{{ Str::of($user->name)->substr(0, 1)->upper() }}</span>
                            @endif
                            @if ($user->hasVerifiedIdentity())
                                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">{{ $user->identity_verification_environment === 'manual' ? 'ID reviewed' : 'Identity verified' }}</span>
                            @endif
                        </div>
                        <h2 id="member-name" class="mt-2 break-words text-2xl font-extrabold tracking-tight text-slate-900">{{ $user->name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">Member since {{ $user->created_at->copy()->setTimezone('Asia/Manila')->format('M Y') }}</p>
                    </div>
                    <div class="border-t border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-900">Rental reputation</h3>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            @foreach (['As an owner' => $ownerSummary, 'As a renter' => $renterSummary] as $label => $summary)
                                <div>
                                    <h4 class="text-xs font-semibold text-slate-600">{{ $label }}</h4>
                                    @if ($summary)
                                        <p class="mt-1 text-xs text-slate-600"><x-icon name="star" class="inline-block h-3.5 w-3.5 fill-amber-400 text-amber-400" aria-hidden="true" /> {{ number_format($summary->average, 1) }} out of 5 · {{ $summary->total }} {{ Str::plural('review', $summary->total) }}</p>
                                    @else
                                        <p class="mt-1 text-xs text-slate-500">No ratings yet</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="received-reviews">
                    <h2 id="received-reviews" class="border-b border-slate-100 px-5 py-4 text-lg font-bold tracking-tight text-slate-900">Received reviews ({{ $reviews->total() }})</h2>
                    <div class="divide-y divide-slate-100 px-5">
                        @forelse ($reviews as $review)
                            @php
                                $asOwner = $review->type === \App\Enums\ReviewType::RenterToOwner;
                                $reviewer = $asOwner ? $review->rental->renter : $review->rental->owner;
                                $visibleReviewer = $reviewer && ! $reviewer->trashed() && ! $reviewer->isAdmin() && ! $reviewer->isSuspended() && $reviewer->hasVerifiedEmail();
                                $reviewerName = $visibleReviewer ? $reviewer->name : ($reviewer?->trashed() ? 'Deleted account' : 'Unavailable user');
                            @endphp
                            <article class="py-4" wire:key="received-review-{{ $review->id }}">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-blue-100 to-indigo-100 text-sm font-semibold text-blue-700" aria-hidden="true">{{ Str::of($reviewerName)->substr(0, 1)->upper() }}</span>
                                        <div class="min-w-0">
                                            @if ($visibleReviewer)
                                                <a href="{{ route('users.show', $reviewer) }}" wire:navigate class="break-words rounded text-sm font-semibold text-slate-900 transition hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">{{ $reviewer->name }}</a>
                                            @else
                                                <p class="break-words text-sm font-semibold text-slate-800">{{ $reviewerName }}</p>
                                            @endif
                                            <p class="mt-1 text-xs text-slate-500">{{ $review->created_at->copy()->setTimezone('Asia/Manila')->format('M d, Y') }}</p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end gap-2">
                                        <span class="flex items-center gap-1" role="img" aria-label="{{ $review->rating }} out of 5 stars">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <x-icon name="star" class="h-4 w-4 {{ $i <= $review->rating ? 'fill-amber-400 text-amber-400' : 'text-slate-200' }}" aria-hidden="true" />
                                            @endfor
                                        </span>
                                        <span class="text-xs text-slate-500">{{ $review->rating }} / 5</span>
                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-medium text-blue-700">{{ $asOwner ? 'As an owner' : 'As a renter' }}</span>
                                    </div>
                                </div>
                                @if ($review->comment !== null && trim($review->comment) !== '')
                                    <p class="mt-4 whitespace-pre-line break-words text-sm leading-7 text-slate-600">{{ $review->comment }}</p>
                                @else
                                    <p class="mt-4 text-sm text-slate-400">Rating only</p>
                                @endif
                            </article>
                        @empty
                            <div class="flex flex-col items-center justify-center px-4 py-7 text-center">
                                <span class="grid h-12 w-12 place-items-center rounded-3xl bg-gradient-to-br from-blue-50 to-indigo-50 text-blue-400"><x-icon name="chat" class="h-6 w-6" aria-hidden="true" /></span>
                                <h3 class="mt-5 text-lg font-bold text-slate-800">No reviews yet</h3>
                                <p class="mt-2 max-w-sm text-sm leading-6 text-slate-500">Reviews received after completed rentals will appear here.</p>
                            </div>
                        @endforelse
                    </div>
                    @if ($reviews->hasPages())
                        <div class="border-t border-slate-100 p-4">{{ $reviews->links(data: ['scrollTo' => '#received-reviews']) }}</div>
                    @endif
                </section>
            </aside>

            <section class="min-w-0" aria-labelledby="member-listings">
                <div class="mb-4 flex items-baseline gap-2">
                    <h2 id="member-listings" class="text-xl font-bold tracking-tight text-slate-900">Listings</h2>
                    <span class="text-sm text-slate-500">{{ $listings->total() }} {{ Str::plural('item', $listings->total()) }}</span>
                </div>
                @if ($listings->isEmpty())
                    <x-empty-state title="No listings to browse" :message="$user->name.' has no items listed for rent right now.'">
                        <span class="empty-state__icon"><x-icon name="tag" class="h-6 w-6" aria-hidden="true" /></span>
                    </x-empty-state>
                @else
                    <div class="listing-grid">
                        @foreach ($listings as $listing)
                            <x-listing-tile :listing="$listing" :rental-unit="$listing->allows_daily_rentals ? 'day' : 'hour'" />
                        @endforeach
                    </div>
                    @if ($listings->hasPages())
                        <div class="mt-6">{{ $listings->links(data: ['scrollTo' => '#member-listings']) }}</div>
                    @endif
                @endif
            </section>
        </div>
    </div>
</div>
