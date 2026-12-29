<div class="py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-gallery-border pb-6">
            <div>
                <span class="text-xs uppercase tracking-wider text-gallery-accent font-semibold block mb-1">Curatorial Operations</span>
                <h1 class="font-serif text-3xl font-normal text-gallery-charcoal tracking-tight">Artist Applications</h1>
                <p class="text-sm text-gallery-muted mt-1">Review applicant portfolios, verify policy consent, and approve or decline artist access.</p>
            </div>
        </div>

        {{-- Flash Banner --}}
        @if($flashMessage)
            <div class="p-4 rounded-xl border text-xs flex items-center justify-between {{ $flashType === 'error' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900' }}">
                <span>{{ $flashMessage }}</span>
                <button type="button" wire:click="$set('flashMessage', '')" class="font-bold text-sm leading-none">&times;</button>
            </div>
        @endif

        {{-- Founding Artists --}}
        <div class="bg-white rounded-xl border border-gallery-border p-5 shadow-sm flex flex-col md:flex-row md:items-end justify-between gap-4" data-test="founding-artists">
            <div>
                <h2 class="font-medium text-gallery-charcoal">Founding artists</h2>
                <p class="text-xs text-gallery-muted mt-1">
                    The first artists you approve, up to this number, get a permanent Founding Artist badge.
                    {{ $foundingArtistCount }} so far. The number is never shown publicly; lowering it keeps existing badges.
                </p>
            </div>
            @if ($canManageFounding)
                <form wire:submit="saveFoundingArtistLimit" class="flex items-end gap-2">
                    <div>
                        <label for="founding-artist-limit" class="block text-xs font-medium text-gallery-muted mb-1">Founding spots</label>
                        <input id="founding-artist-limit" type="number" min="0" max="1000" wire:model="foundingArtistLimit"
                               class="w-28 rounded-md border border-gallery-border px-3 py-1.5 text-sm text-gallery-charcoal" />
                        @error('foundingArtistLimit') <span class="block text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="px-4 py-1.5 rounded-md bg-gallery-charcoal text-white text-sm font-medium">Save</button>
                </form>
            @endif
        </div>

        {{-- Status Tabs & Search --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap gap-2">
                @php
                    $tabs = [
                        'all' => 'All',
                        'pending' => 'Pending',
                        'under_review' => 'Under Review',
                        'approved' => 'Approved',
                        'rejected' => 'Not Approved',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <button
                        type="button"
                        wire:click="$set('statusFilter', '{{ $key }}')"
                        class="px-3.5 py-2 rounded-full text-xs font-medium border transition-colors {{ $statusFilter === $key ? 'bg-gallery-accent text-white border-gallery-accent' : 'bg-white text-gallery-charcoal border-gallery-border hover:bg-gallery-cream' }}"
                    >
                        {{ $label }} ({{ $counts[$key] ?? 0 }})
                    </button>
                @endforeach
            </div>

            <div class="w-full lg:w-72">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search artist name, user, email..."
                    class="w-full rounded-lg border-gallery-border bg-white text-xs text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                >
            </div>
        </div>

        {{-- Applications Table --}}
        <div class="bg-white rounded-xl border border-gallery-border overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gallery-cream text-gallery-charcoal uppercase tracking-wider font-semibold text-[11px] border-b border-gallery-border">
                        <tr>
                            <th class="px-6 py-3.5">Applicant</th>
                            <th class="px-6 py-3.5">Display Name &amp; Styles</th>
                            <th class="px-6 py-3.5">Portfolio Links</th>
                            <th class="px-6 py-3.5">Policy</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Submitted</th>
                            <th class="px-6 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gallery-border">
                        @forelse($applications as $application)
                            <tr wire:key="application-row-{{ $application->id }}" class="hover:bg-gallery-cream/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-sm text-gallery-charcoal">{{ $application->user?->name ?? 'User #'.$application->user_id }}</div>
                                    <div class="text-gallery-muted">{{ $application->user?->email }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gallery-charcoal">{{ $application->artist_display_name }}</div>
                                    <div class="text-gallery-muted mt-0.5">{{ implode(', ', array_slice($application->artistic_styles ?? [], 0, 3)) }}</div>
                                </td>
                                <td class="px-6 py-4 text-gallery-muted">
                                    {{ count($application->portfolio_links ?? []) }} link(s)
                                </td>
                                <td class="px-6 py-4 font-mono text-gallery-muted">
                                    {{ $application->policy_version }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $application->status->badgeClasses() }}">
                                        {{ $application->status->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-gallery-muted whitespace-nowrap">
                                    {{ $application->submitted_at->format('M j, Y') }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button
                                        type="button"
                                        wire:click="inspectApplication({{ $application->id }})"
                                        class="px-3.5 py-1.5 rounded-md border border-gallery-border bg-white hover:border-gallery-charcoal text-gallery-charcoal font-medium transition-colors"
                                    >
                                        Inspect
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-sm text-gallery-muted">
                                    No artist applications match the current filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($applications->hasPages())
                <div class="p-4 border-t border-gallery-border bg-white">
                    {{ $applications->links() }}
                </div>
            @endif
        </div>

        {{-- Inspection Modal --}}
        @if($selectedApplication)
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gallery-charcoal/50 backdrop-blur-xs overflow-y-auto">
                <div class="bg-white rounded-2xl border border-gallery-border shadow-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto p-6 sm:p-8 space-y-6">
                    <div class="flex items-start justify-between gap-4 border-b border-gallery-border pb-4">
                        <div>
                            <span class="text-xs uppercase tracking-wider text-gallery-accent font-semibold">Application #{{ $selectedApplication->id }}</span>
                            <h2 class="font-serif text-2xl text-gallery-charcoal mt-0.5">{{ $selectedApplication->artist_display_name }}</h2>
                            <p class="text-xs text-gallery-muted mt-1">
                                Applicant: {{ $selectedApplication->user?->name }} ({{ $selectedApplication->user?->email }})
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border {{ $selectedApplication->status->badgeClasses() }}">
                                {{ $selectedApplication->status->label() }}
                            </span>
                            <button type="button" wire:click="closeInspection" class="text-gallery-muted hover:text-gallery-charcoal text-xl leading-none">&times;</button>
                        </div>
                    </div>

                    {{-- Artist Bio & Styles --}}
                    <div class="space-y-3 text-sm">
                        <div>
                            <h3 class="text-xs uppercase tracking-wider font-semibold text-gallery-muted mb-1">Short Biography</h3>
                            <p class="text-gallery-charcoal leading-relaxed whitespace-pre-line">{{ $selectedApplication->short_bio }}</p>
                        </div>

                        <div>
                            <h3 class="text-xs uppercase tracking-wider font-semibold text-gallery-muted mb-1.5">Artistic Styles</h3>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($selectedApplication->artistic_styles ?? [] as $style)
                                    <span class="px-2.5 py-1 rounded-full bg-gallery-cream border border-gallery-border text-xs text-gallery-charcoal">
                                        {{ $style }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Portfolio Links --}}
                    <div class="space-y-2">
                        <h3 class="text-xs uppercase tracking-wider font-semibold text-gallery-muted">External Social Media &amp; Portfolio Links</h3>
                        <div class="space-y-2">
                            @foreach($selectedApplication->portfolio_links ?? [] as $link)
                                <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-lg bg-gallery-cream/40 border border-gallery-border text-xs">
                                    <span class="font-semibold text-gallery-charcoal">{{ $link['platform'] ?? 'Link' }}</span>
                                    <a
                                        href="{{ $link['url'] ?? '#' }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-gallery-accent hover:underline break-all"
                                    >
                                        {{ $link['url'] ?? '' }} &nearr;
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Marketplace Expectations --}}
                    <div class="space-y-3 text-xs bg-gallery-cream/30 p-4 rounded-xl border border-gallery-border">
                        <div>
                            <span class="uppercase tracking-wider font-semibold text-gallery-muted block mb-1">Why Join Quirka</span>
                            <p class="text-sm text-gallery-charcoal leading-relaxed">{{ $selectedApplication->why_join_quirka }}</p>
                        </div>
                        <div>
                            <span class="uppercase tracking-wider font-semibold text-gallery-muted block mb-1">Sold Artwork Online Before?</span>
                            <p class="text-sm text-gallery-charcoal">
                                {{ $selectedApplication->sold_online_before ? 'Yes' : 'No' }}
                                @if($selectedApplication->sold_online_before && $selectedApplication->previous_sales_channels)
                                    &mdash; {{ $selectedApplication->previous_sales_channels }}
                                @endif
                            </p>
                        </div>
                        <div>
                            <span class="uppercase tracking-wider font-semibold text-gallery-muted block mb-1">Expectations From Quirka</span>
                            <p class="text-sm text-gallery-charcoal leading-relaxed">{{ $selectedApplication->marketplace_expectations }}</p>
                        </div>
                    </div>

                    {{-- Policy Consent Record --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded-lg border border-gallery-border">
                            <span class="text-gallery-muted uppercase tracking-wider font-semibold block">Policy Version</span>
                            <span class="font-mono text-gallery-charcoal mt-1 block">{{ $selectedApplication->policy_version }}</span>
                        </div>
                        <div class="p-3 rounded-lg border border-gallery-border">
                            <span class="text-gallery-muted uppercase tracking-wider font-semibold block">Policy Accepted</span>
                            <span class="text-gallery-charcoal mt-1 block">{{ $selectedApplication->policy_accepted_at->format('M j, Y · g:i A') }}</span>
                        </div>
                        <div class="p-3 rounded-lg border border-gallery-border">
                            <span class="text-gallery-muted uppercase tracking-wider font-semibold block">Accuracy Confirmed</span>
                            <span class="text-gallery-charcoal mt-1 block">{{ $selectedApplication->accuracy_confirmed_at->format('M j, Y · g:i A') }}</span>
                        </div>
                    </div>

                    {{-- Review Actions --}}
                    @if($selectedApplication->isActive())
                        <div class="border-t border-gallery-border pt-5 space-y-4 text-xs">
                            <div>
                                <label class="block uppercase tracking-wider font-semibold text-gallery-charcoal mb-1">Internal Review Notes (Optional)</label>
                                <textarea
                                    wire:model="reviewNotes"
                                    rows="2"
                                    placeholder="Curatorial observations for the operations team..."
                                    class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                                ></textarea>
                                @error('reviewNotes') <p class="text-rose-700 mt-1">{{ $message }}</p> @enderror
                            </div>

                            @can('reject', $selectedApplication)
                                <div>
                                    <label class="block uppercase tracking-wider font-semibold text-gallery-charcoal mb-1">Rejection Reason (Required if rejecting)</label>
                                    <textarea
                                        wire:model="rejectionReason"
                                        rows="2"
                                        placeholder="Explain clearly why the application was not approved..."
                                        class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                                    ></textarea>
                                    @error('rejectionReason') <p class="text-rose-700 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endcan

                            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                                @if($selectedApplication->status === \App\Enums\ArtistApplicationStatus::PENDING)
                                    @can('markUnderReview', $selectedApplication)
                                        <button
                                            type="button"
                                            wire:click="markUnderReview({{ $selectedApplication->id }})"
                                            class="px-4 py-2 rounded-md border border-sky-300 bg-sky-50 hover:bg-sky-100 text-sky-900 font-semibold"
                                        >
                                            Mark Under Review
                                        </button>
                                    @endcan
                                @endif

                                @can('reject', $selectedApplication)
                                    <button
                                        type="button"
                                        wire:click="reject({{ $selectedApplication->id }})"
                                        class="px-4 py-2 rounded-md border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-900 font-semibold"
                                    >
                                        Reject Application
                                    </button>
                                @endcan

                                @can('approve', $selectedApplication)
                                    <button
                                        type="button"
                                        wire:click="approve({{ $selectedApplication->id }})"
                                        class="px-5 py-2 rounded-md bg-gallery-accent hover:bg-gallery-accent-hover text-white font-semibold shadow-sm"
                                    >
                                        Approve &amp; Grant Artist Access
                                    </button>
                                @endcan
                            </div>
                        </div>
                    @endif

                    {{-- Audit History --}}
                    @if($selectedApplication->histories->isNotEmpty())
                        <div class="border-t border-gallery-border pt-4 space-y-2 text-xs">
                            <h3 class="uppercase tracking-wider font-semibold text-gallery-muted">Review History</h3>
                            <div class="space-y-1.5">
                                @foreach($selectedApplication->histories as $entry)
                                    <div class="flex flex-wrap items-baseline justify-between gap-2 py-1.5 border-b border-gallery-border/50 last:border-0">
                                        <div>
                                            <span class="font-semibold text-gallery-charcoal">{{ $entry->to_status->label() }}</span>
                                            @if($entry->actor)
                                                <span class="text-gallery-muted">by {{ $entry->actor->name }}</span>
                                            @endif
                                            @if($entry->notes)
                                                <span class="text-gallery-muted">&mdash; {{ $entry->notes }}</span>
                                            @endif
                                        </div>
                                        <span class="text-gallery-muted">{{ $entry->created_at->format('M j, Y · g:i A') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
