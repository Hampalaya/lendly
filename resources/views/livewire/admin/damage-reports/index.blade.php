<div>
    <x-page-header eyebrow="Administration" title="Damage reports" subtitle="Review damage claims filed by owners. Disputed claims await resolution in a later phase." />
    <div class="px-4 pt-3 sm:px-6 lg:px-8">
        <x-record-toolbar :filter="$filter" :sort="$recordSort" :filters="['all' => 'All Statuses', 'disputed' => 'Disputed', 'pending' => 'Pending', 'accepted' => 'Accepted']" placeholder="Search damage reports..." search-label="Search damage reports" label="Damage report controls" />
    </div>

    <div class="w-full px-4 pb-6 pt-3 sm:px-6 lg:px-8">
        @if ($damageReports->isEmpty())
            <x-empty-state title="Nothing here" message="No damage reports match this filter right now." />
        @else
            <div class="record-list">
                @foreach ($damageReports as $report)
                    <article wire:key="report-{{ $report->id }}" aria-labelledby="report-title-{{ $report->id }}" class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm [overflow-wrap:anywhere]">
                        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-gradient-to-r from-blue-50 to-white px-4 py-3 sm:px-5">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <div x-data="{ failed: false }" aria-hidden="true" class="relative grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-blue-100 text-blue-700">
                                    <x-icon name="clipboard-list" class="h-6 w-6" />
                                    @if ($image = $report->rental->listing->images->first())
                                        <img src="{{ $image->url() }}" alt="" loading="lazy" x-show="!failed" x-on:error="failed = true" class="absolute inset-0 h-full w-full object-cover">
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h2 id="report-title-{{ $report->id }}" class="text-lg font-bold leading-tight tracking-tight text-slate-900">{{ $report->rental->listing->name }}</h2>
                                    <dl class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                                        <div><dt class="inline">Owner</dt> <dd class="inline font-semibold text-slate-800">{{ $report->rental->owner->name }}</dd></div>
                                        <div><dt class="inline">Renter</dt> <dd class="inline font-semibold text-slate-800">{{ $report->rental->renter->name }}</dd></div>
                                    </dl>
                                </div>
                            </div>
                            <x-badge :color="$report->status->badgeColor()">{{ $report->status->label() }}</x-badge>
                        </header>

                        <div class="space-y-4 p-4 sm:px-5">
                            <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(16rem,auto)]">
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900">{{ $report->damage_type }}</h3>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $report->description }}</p>
                                </div>
                                <dl class="grid grid-cols-2 divide-x divide-slate-200 rounded-xl border border-slate-200 bg-slate-50 py-3">
                                    <div class="px-3 sm:px-4">
                                        <dt class="text-xs font-medium text-slate-600">Estimated repair</dt>
                                        <dd class="mt-1 text-lg font-bold leading-tight tabular-nums text-slate-900">&#8369;{{ number_format($report->estimated_repair_cost, 2) }}</dd>
                                    </div>
                                    <div class="px-3 sm:px-4">
                                        <dt class="text-xs font-medium text-slate-600">Proposed deduction</dt>
                                        <dd class="mt-1 text-lg font-bold leading-tight tabular-nums text-blue-800">&#8369;{{ number_format($report->proposed_deduction, 2) }}</dd>
                                    </div>
                                </dl>
                            </div>

                            @if ($report->renter_response_notes)
                                <div class="flex gap-2.5 rounded-r-lg border-l-2 border-slate-300 bg-slate-50 px-3 py-2.5">
                                    <x-icon name="chat" aria-hidden="true" class="h-4 w-4 shrink-0 text-slate-500" />
                                    <div>
                                        <h3 class="text-xs font-semibold text-slate-700">Renter’s response</h3>
                                        <blockquote class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $report->renter_response_notes }}</blockquote>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if ($report->photos->isNotEmpty())
                            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                                <h3 class="text-xs font-semibold text-slate-700">Evidence photos ({{ $report->photos->count() }})</h3>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($report->photos as $photo)
                                        <a href="{{ $photo->url() }}" aria-label="View damage evidence photo {{ $loop->iteration }}" class="rounded-lg focus-visible:outline-blue-600">
                                            <img src="{{ $photo->url() }}" alt="Damage evidence photo {{ $loop->iteration }}" loading="lazy" class="h-20 w-20 rounded-lg border border-slate-200 object-cover">
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="mt-4">{{ $damageReports->links() }}</div>
        @endif
    </div>
</div>
