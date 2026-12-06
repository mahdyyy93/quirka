<div class="py-10 sm:py-14">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        @php
            $latest = $eligibility['latest_application'];
            $active = $eligibility['active_application'];
            $canApply = $eligibility['can_apply'];
            $isArtist = auth()->user()->isArtist();
        @endphp

        {{-- 1. Editorial Page Introduction --}}
        <header class="border-b border-gallery-border pb-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs uppercase tracking-widest text-gallery-accent font-semibold">
                    Quirka Curated Artist Community
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white border border-gallery-border text-xs text-gallery-muted">
                    Egypt-First Print-on-Demand
                </span>
            </div>

            <h1 class="font-serif text-4xl sm:text-5xl font-normal text-gallery-charcoal tracking-tight leading-tight">
                Become a Quirka Artist
            </h1>

            <p class="text-base text-gallery-muted leading-relaxed max-w-2xl">
                Share your original visual work with art collectors across Egypt. Tell us about your practice, link your existing portfolio, and review our artist agreement so our curatorial team can get to know your work.
            </p>

            {{-- 2. Application & Approval Process Overview --}}
            <div class="pt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white/90 rounded-lg border border-gallery-border p-4 space-y-1">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-gallery-accent">01 &middot; Apply</span>
                    <p class="text-sm font-semibold text-gallery-charcoal">Share Your Portfolio</p>
                    <p class="text-xs text-gallery-muted leading-relaxed">Tell us your artist identity, creative styles, and where we can view your existing artwork online.</p>
                </div>
                <div class="bg-white/90 rounded-lg border border-gallery-border p-4 space-y-1">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-gallery-accent">02 &middot; Review</span>
                    <p class="text-sm font-semibold text-gallery-charcoal">Curatorial Evaluation</p>
                    <p class="text-xs text-gallery-muted leading-relaxed">Our operations team reviews every application manually to ensure quality and marketplace fit.</p>
                </div>
                <div class="bg-white/90 rounded-lg border border-gallery-border p-4 space-y-1">
                    <span class="text-[11px] uppercase tracking-wider font-semibold text-gallery-accent">03 &middot; Join</span>
                    <p class="text-sm font-semibold text-gallery-charcoal">Artist Access Unlocked</p>
                    <p class="text-xs text-gallery-muted leading-relaxed">Approved artists gain access to artist tools while Quirka handles printing, framing, and delivery.</p>
                </div>
            </div>
        </header>

        {{-- Feedback Banners --}}
        @if($submissionSuccess)
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900 space-y-1">
                <p class="font-semibold">Application Submitted</p>
                <p>{{ $submissionSuccess }}</p>
            </div>
        @endif

        @if($submissionError)
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-900 space-y-1">
                <p class="font-semibold">Unable to Submit Application</p>
                <p>{{ $submissionError }}</p>
            </div>
        @endif

        {{-- Approved Artist State --}}
        @if($isArtist || ($latest && $latest->status === \App\Enums\ArtistApplicationStatus::APPROVED))
            <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-8 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200">
                        Approved Quirka Artist
                    </span>
                    @if($latest?->reviewed_at)
                        <span class="text-xs text-gallery-muted">Approved on {{ $latest->reviewed_at->format('M j, Y') }}</span>
                    @endif
                </div>

                <div class="space-y-2">
                    <h2 class="font-serif text-2xl text-gallery-charcoal">Welcome to the Quirka Artist Roster</h2>
                    <p class="text-sm text-gallery-muted leading-relaxed">
                        Your account already has approved artist access{{ $latest?->artist_display_name ? ' as ' . $latest->artist_display_name : '' }}. No further application is needed.
                    </p>
                </div>

                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="{{ route('products.index') }}" class="inline-flex items-center px-5 py-2.5 rounded-md bg-gallery-accent hover:bg-gallery-accent-hover text-white text-xs uppercase tracking-wider font-semibold transition-colors">
                        Go to Artist Studio
                    </a>
                    <a href="{{ route('shop.index') }}" class="inline-flex items-center px-5 py-2.5 rounded-md border border-gallery-border bg-white hover:bg-gallery-cream text-gallery-charcoal text-xs uppercase tracking-wider font-semibold transition-colors">
                        Browse Gallery
                    </a>
                </div>
            </section>

        {{-- Active Application Status (Pending / Under Review) --}}
        @elseif($active)
            <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gallery-border pb-5">
                    <div>
                        <span class="text-xs uppercase tracking-wider text-gallery-muted font-semibold block">Application Status</span>
                        <h2 class="font-serif text-2xl text-gallery-charcoal mt-1">{{ $active->artist_display_name }}</h2>
                    </div>
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $active->status->badgeClasses() }}">
                        {{ $active->status->label() }}
                    </span>
                </div>

                <p class="text-sm text-gallery-muted leading-relaxed">
                    @if($active->status === \App\Enums\ArtistApplicationStatus::PENDING)
                        Thank you for applying to Quirka. Your application is queued for review by our curatorial operations team. You cannot submit a duplicate application while this request is active.
                    @else
                        Our curatorial operations team is currently reviewing your portfolio and profile details. We will update your status once our review is complete.
                    @endif
                </p>

                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 text-xs">
                    <div class="p-3.5 rounded-lg bg-gallery-cream/60 border border-gallery-border">
                        <dt class="text-gallery-muted uppercase tracking-wider font-semibold">Submitted On</dt>
                        <dd class="text-gallery-charcoal font-medium mt-1">{{ $active->submitted_at->format('M j, Y · g:i A') }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gallery-cream/60 border border-gallery-border">
                        <dt class="text-gallery-muted uppercase tracking-wider font-semibold">Policy Accepted</dt>
                        <dd class="text-gallery-charcoal font-medium mt-1 font-mono">{{ $active->policy_version }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gallery-cream/60 border border-gallery-border">
                        <dt class="text-gallery-muted uppercase tracking-wider font-semibold">Artistic Styles</dt>
                        <dd class="text-gallery-charcoal font-medium mt-1">{{ implode(', ', $active->artistic_styles ?? []) }}</dd>
                    </div>
                </dl>
            </section>

        {{-- Non-Customer Non-Artist Account Guard --}}
        @elseif(! $canApply && ! $latest)
            <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-8 space-y-3">
                <h2 class="font-serif text-2xl text-gallery-charcoal">Customer Account Required</h2>
                <p class="text-sm text-gallery-muted">{{ $eligibility['reason'] }}</p>
            </section>

        {{-- Rejected Latest Application Banner --}}
        @elseif($latest && $latest->status === \App\Enums\ArtistApplicationStatus::REJECTED)
            <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-8 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gallery-border pb-4">
                    <div>
                        <span class="text-xs uppercase tracking-wider text-gallery-muted font-semibold block">Previous Application Decision</span>
                        <h2 class="font-serif text-2xl text-gallery-charcoal mt-1">{{ $latest->artist_display_name }}</h2>
                    </div>
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $latest->status->badgeClasses() }}">
                        {{ $latest->status->label() }}
                    </span>
                </div>

                @if($latest->rejection_reason)
                    <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 text-sm text-rose-950 space-y-1">
                        <span class="text-xs uppercase tracking-wider font-semibold text-rose-800 block">Curatorial Feedback</span>
                        <p>{{ $latest->rejection_reason }}</p>
                    </div>
                @endif

                <p class="text-sm text-gallery-muted leading-relaxed">
                    Your regular Quirka collector account remains fully active for browsing and ordering art prints.
                    @if($canApply)
                        You are eligible to submit a new artist application whenever you are ready.
                    @else
                        {{ $eligibility['reason'] }}
                    @endif
                </p>

                @if($canApply && ! $showReapplyForm)
                    <div>
                        <button
                            type="button"
                            wire:click="startReapplication"
                            class="inline-flex items-center px-6 py-3 rounded-md bg-gallery-accent hover:bg-gallery-accent-hover text-white text-xs uppercase tracking-wider font-semibold transition-colors shadow-sm"
                        >
                            Submit a New Application
                        </button>
                    </div>
                @endif
            </section>
        @endif

        {{-- Application Form --}}
        @if($canApply && ($showReapplyForm || $latest === null))
            <form wire:submit="submit" class="space-y-8" novalidate>

                {{-- 3. Artist Information --}}
                <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-6 sm:p-8 space-y-6">
                    <div class="border-b border-gallery-border pb-4">
                        <span class="text-xs uppercase tracking-wider text-gallery-accent font-semibold">Section 01</span>
                        <h2 class="font-serif text-2xl text-gallery-charcoal mt-1">Artist Information</h2>
                        <p class="text-xs text-gallery-muted mt-1">Tell collectors who you are and what inspires your work.</p>
                    </div>

                    <div class="space-y-2">
                        <label for="artist_display_name" class="block text-sm font-semibold text-gallery-charcoal">
                            Artist Display Name <span class="text-gallery-accent">*</span>
                        </label>
                        <p class="text-xs text-gallery-muted">
                            This is the public-facing name displayed alongside your artworks if your application is approved.
                        </p>
                        <input
                            id="artist_display_name"
                            type="text"
                            wire:model.live.debounce.250ms="artist_display_name"
                            maxlength="120"
                            placeholder="e.g., Layla Mansour Studio"
                            class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                            required
                        >
                        @error('artist_display_name')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-baseline justify-between gap-2">
                            <label for="short_bio" class="block text-sm font-semibold text-gallery-charcoal">
                                Short Artist Biography <span class="text-gallery-accent">*</span>
                            </label>
                            <span class="text-xs {{ mb_strlen(trim($short_bio)) > $bioMax ? 'text-rose-700 font-semibold' : 'text-gallery-muted' }}">
                                {{ mb_strlen(trim($short_bio)) }} / {{ $bioMax }} characters (min {{ $bioMin }})
                            </span>
                        </div>
                        <p class="text-xs text-gallery-muted">
                            Share a brief introduction about your creative background, artistic identity, and inspirations.
                        </p>
                        <textarea
                            id="short_bio"
                            rows="4"
                            wire:model.live.debounce.250ms="short_bio"
                            maxlength="{{ $bioMax }}"
                            placeholder="Describe your creative practice, mediums, and what drives your visual storytelling..."
                            class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                            required
                        ></textarea>
                        @error('short_bio')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- 4. Artistic Style --}}
                <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-6 sm:p-8 space-y-6">
                    <div class="border-b border-gallery-border pb-4">
                        <span class="text-xs uppercase tracking-wider text-gallery-accent font-semibold">Section 02</span>
                        <h2 class="font-serif text-2xl text-gallery-charcoal mt-1">Artistic Style</h2>
                        <p class="text-xs text-gallery-muted mt-1">Select all styles that reflect your work, or add your own custom tags.</p>
                    </div>

                    <div class="flex flex-wrap gap-2.5" role="group" aria-label="Suggested artistic styles">
                        @foreach($suggestedStyles as $style)
                            @php
                                $isSelected = collect($selected_styles)->contains(fn ($s) => mb_strtolower($s) === mb_strtolower($style));
                            @endphp
                            <button
                                type="button"
                                wire:key="suggested-style-{{ $loop->index }}"
                                wire:click="toggleStyle(@js($style))"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                class="px-3.5 py-2 rounded-full text-xs font-medium border transition-all {{ $isSelected ? 'bg-gallery-accent text-white border-gallery-accent shadow-xs' : 'bg-gallery-cream/60 text-gallery-charcoal border-gallery-border hover:border-gallery-charcoal' }}"
                            >
                                {{ $style }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Custom Style Adder --}}
                    <div class="space-y-2">
                        <label for="custom_style_input" class="block text-xs uppercase tracking-wider font-semibold text-gallery-charcoal">
                            Add Custom Style Tag
                        </label>
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <input
                                id="custom_style_input"
                                type="text"
                                wire:model="custom_style_input"
                                wire:keydown.enter.prevent="addCustomStyle"
                                maxlength="60"
                                placeholder="e.g., Neo-Calligraphy, Botanical Ink, Collage"
                                class="flex-1 rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                            >
                            <button
                                type="button"
                                wire:click="addCustomStyle"
                                class="px-4 py-2.5 rounded-lg border border-gallery-charcoal bg-white hover:bg-gallery-cream text-gallery-charcoal text-xs uppercase tracking-wider font-semibold transition-colors"
                            >
                                + Add Style
                            </button>
                        </div>
                        @error('custom_style_input')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Selected Styles Summary --}}
                    @if(count($selected_styles) > 0)
                        <div class="p-4 rounded-xl bg-gallery-cream/50 border border-gallery-border space-y-2">
                            <span class="text-xs font-semibold text-gallery-charcoal block">Selected Styles ({{ count($selected_styles) }})</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach($selected_styles as $index => $selectedStyle)
                                    <span wire:key="selected-style-{{ $index }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-gallery-border text-xs font-medium text-gallery-charcoal">
                                        <span>{{ $selectedStyle }}</span>
                                        <button
                                            type="button"
                                            wire:click="removeStyle({{ $index }})"
                                            aria-label="Remove {{ $selectedStyle }}"
                                            class="text-gallery-muted hover:text-rose-700 font-bold leading-none"
                                        >
                                            &times;
                                        </button>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @error('artistic_styles')
                        <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                    @enderror
                </section>

                {{-- 5. External Social Media & Portfolio Profiles --}}
                <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-6 sm:p-8 space-y-6">
                    <div class="border-b border-gallery-border pb-4 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                        <div>
                            <span class="text-xs uppercase tracking-wider text-gallery-accent font-semibold">Section 03</span>
                            <h2 class="font-serif text-2xl text-gallery-charcoal mt-1">Social Media &amp; Portfolio Profiles</h2>
                            <p class="text-xs text-gallery-muted mt-1">
                                Share at least one external profile or portfolio link so our curatorial team can review your existing artwork.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="addPortfolioLink"
                            class="self-start sm:self-auto px-3.5 py-2 rounded-lg border border-gallery-border bg-gallery-cream/60 hover:bg-gallery-cream text-xs font-semibold text-gallery-charcoal transition-colors"
                        >
                            + Add Another Link
                        </button>
                    </div>

                    <div class="space-y-4">
                        @foreach($portfolio_links as $index => $row)
                            <div wire:key="portfolio-link-{{ $index }}" class="p-4 rounded-xl border border-gallery-border bg-gallery-cream/30 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-gallery-muted">Profile #{{ $index + 1 }}</span>
                                    @if(count($portfolio_links) > 1)
                                        <button
                                            type="button"
                                            wire:click="removePortfolioLink({{ $index }})"
                                            class="text-xs font-medium text-rose-700 hover:underline"
                                        >
                                            Remove
                                        </button>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-4 space-y-1">
                                        <label for="platform_{{ $index }}" class="block text-xs font-semibold text-gallery-charcoal">
                                            Platform <span class="text-gallery-accent">*</span>
                                        </label>
                                        <select
                                            id="platform_{{ $index }}"
                                            wire:model.live="portfolio_links.{{ $index }}.platform"
                                            class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                                        >
                                            @foreach($suggestedPlatforms as $platformOption)
                                                <option value="{{ $platformOption }}">{{ $platformOption }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @if(($row['platform'] ?? '') === 'Other')
                                        <div class="sm:col-span-4 space-y-1">
                                            <label for="custom_platform_{{ $index }}" class="block text-xs font-semibold text-gallery-charcoal">
                                                Platform Name <span class="text-gallery-accent">*</span>
                                            </label>
                                            <input
                                                id="custom_platform_{{ $index }}"
                                                type="text"
                                                wire:model.live.debounce.250ms="portfolio_links.{{ $index }}.custom_platform"
                                                maxlength="60"
                                                placeholder="e.g., TikTok, Etsy, DeviantArt"
                                                class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                                            >
                                        </div>
                                    @endif

                                    <div class="{{ ($row['platform'] ?? '') === 'Other' ? 'sm:col-span-4' : 'sm:col-span-8' }} space-y-1">
                                        <label for="url_{{ $index }}" class="block text-xs font-semibold text-gallery-charcoal">
                                            Profile or Portfolio URL <span class="text-gallery-accent">*</span>
                                        </label>
                                        <input
                                            id="url_{{ $index }}"
                                            type="text"
                                            inputmode="url"
                                            wire:model.live.debounce.250ms="portfolio_links.{{ $index }}.url"
                                            placeholder="https://instagram.com/yourhandle"
                                            class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                                            required
                                        >
                                    </div>
                                </div>

                                @error("portfolio_links.{$index}.platform")
                                    <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                                @enderror
                                @error("portfolio_links.{$index}.url")
                                    <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    @error('portfolio_links')
                        <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                    @enderror
                </section>

                {{-- 6. Marketplace Expectations --}}
                <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-6 sm:p-8 space-y-6">
                    <div class="border-b border-gallery-border pb-4">
                        <span class="text-xs uppercase tracking-wider text-gallery-accent font-semibold">Section 04</span>
                        <h2 class="font-serif text-2xl text-gallery-charcoal mt-1">Marketplace Expectations</h2>
                        <p class="text-xs text-gallery-muted mt-1">Help us understand your goals and experience as a creator.</p>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-baseline justify-between gap-2">
                            <label for="why_join_quirka" class="block text-sm font-semibold text-gallery-charcoal">
                                1. Why do you want to join Quirka? <span class="text-gallery-accent">*</span>
                            </label>
                            <span class="text-xs text-gallery-muted">
                                {{ mb_strlen(trim($why_join_quirka)) }} chars (min 10)
                            </span>
                        </div>
                        <textarea
                            id="why_join_quirka"
                            rows="3"
                            wire:model.live.debounce.250ms="why_join_quirka"
                            maxlength="2000"
                            placeholder="Share what drew you to Quirka and what you hope to achieve by offering prints here..."
                            class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                            required
                        ></textarea>
                        @error('why_join_quirka')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2.5">
                        <span class="block text-sm font-semibold text-gallery-charcoal">
                            2. Have you sold your artwork online before? <span class="text-gallery-accent">*</span>
                        </span>
                        <div class="grid grid-cols-2 gap-3 max-w-sm">
                            <label class="flex items-center gap-2.5 p-3 rounded-lg border cursor-pointer transition-colors {{ $sold_online_before === '1' ? 'border-gallery-accent bg-gallery-cream/70' : 'border-gallery-border bg-white hover:border-gallery-muted' }}">
                                <input type="radio" wire:model.live="sold_online_before" value="1" class="text-gallery-accent focus:ring-gallery-accent border-gallery-border">
                                <span class="text-sm font-medium text-gallery-charcoal">Yes</span>
                            </label>
                            <label class="flex items-center gap-2.5 p-3 rounded-lg border cursor-pointer transition-colors {{ $sold_online_before === '0' ? 'border-gallery-accent bg-gallery-cream/70' : 'border-gallery-border bg-white hover:border-gallery-muted' }}">
                                <input type="radio" wire:model.live="sold_online_before" value="0" class="text-gallery-accent focus:ring-gallery-accent border-gallery-border">
                                <span class="text-sm font-medium text-gallery-charcoal">No</span>
                            </label>
                        </div>
                        @error('sold_online_before')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    @if($sold_online_before === '1')
                        <div class="space-y-2">
                            <label for="previous_sales_channels" class="block text-sm font-semibold text-gallery-charcoal">
                                3. If yes, where have you previously sold your artwork? <span class="text-xs font-normal text-gallery-muted">(Optional)</span>
                            </label>
                            <input
                                id="previous_sales_channels"
                                type="text"
                                wire:model.live.debounce.250ms="previous_sales_channels"
                                maxlength="500"
                                placeholder="e.g., Instagram, Etsy, personal storefront, local art pop-ups"
                                class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                            >
                            @error('previous_sales_channels')
                                <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="space-y-2">
                        <div class="flex items-baseline justify-between gap-2">
                            <label for="marketplace_expectations" class="block text-sm font-semibold text-gallery-charcoal">
                                {{ $sold_online_before === '1' ? '4.' : '3.' }} What do you expect from Quirka as a marketplace? <span class="text-gallery-accent">*</span>
                            </label>
                            <span class="text-xs text-gallery-muted">
                                {{ mb_strlen(trim($marketplace_expectations)) }} chars (min 10)
                            </span>
                        </div>
                        <textarea
                            id="marketplace_expectations"
                            rows="3"
                            wire:model.live.debounce.250ms="marketplace_expectations"
                            maxlength="2000"
                            placeholder="Tell us what support, audience reach, or curatorial standards matter most to you..."
                            class="w-full rounded-lg border-gallery-border bg-white text-sm text-gallery-charcoal focus:border-gallery-accent focus:ring-gallery-accent"
                            required
                        ></textarea>
                        @error('marketplace_expectations')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- 7. Artist Policy & Agreement --}}
                <section class="space-y-4">
                    <x-artist-policy :version="$policyVersion" />
                </section>

                {{-- 8 & 9. Consent Checkboxes & Submit --}}
                <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-6 sm:p-8 space-y-5">
                    <div class="space-y-3">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                wire:model.live="accept_policy"
                                class="mt-1 rounded border-gallery-border text-gallery-accent focus:ring-gallery-accent"
                            >
                            <span class="text-sm text-gallery-charcoal leading-relaxed">
                                I have read and agree to Quirka's Artist Policy <span class="font-mono text-xs text-gallery-muted">({{ $policyVersion }})</span>.
                            </span>
                        </label>
                        @error('accept_policy')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror

                        <label class="flex items-start gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                wire:model.live="confirm_accuracy"
                                class="mt-1 rounded border-gallery-border text-gallery-accent focus:ring-gallery-accent"
                            >
                            <span class="text-sm text-gallery-charcoal leading-relaxed">
                                I confirm that the information and external portfolio links provided in this application are accurate, and that I have the necessary rights to the artwork I intend to offer through Quirka.
                            </span>
                        </label>
                        @error('confirm_accuracy')
                            <p class="text-xs text-rose-700 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-4 border-t border-gallery-border flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div class="text-xs text-gallery-muted space-y-1.5">
                            @if(! $this->isSubmittable)
                                <p class="font-semibold text-gallery-charcoal">To enable submission, please complete:</p>
                                <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                                    @foreach($this->missingRequirements as $item)
                                        <li wire:key="missing-req-{{ $loop->index }}">{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-emerald-700 font-medium">All requirements completed. Ready to submit under Policy {{ $policyVersion }}.</p>
                            @endif
                        </div>

                        <button
                            type="submit"
                            @disabled(! $this->isSubmittable)
                            wire:loading.attr="disabled"
                            class="shrink-0 inline-flex items-center justify-center px-7 py-3.5 rounded-md text-xs uppercase tracking-wider font-semibold transition-all shadow-sm bg-gallery-accent text-white hover:bg-gallery-accent-hover disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            <span wire:loading.remove wire:target="submit">Submit Artist Application</span>
                            <span wire:loading wire:target="submit">Submitting Application...</span>
                        </button>
                    </div>
                </section>

            </form>
        @endif

        {{-- Past Application History (when user has multiple/previous submissions) --}}
        @if($history->count() > 0)
            <section class="bg-white rounded-2xl border border-gallery-border shadow-sm p-6 sm:p-8 space-y-4">
                <h3 class="font-serif text-xl text-gallery-charcoal">Your Application History</h3>
                <div class="divide-y divide-gallery-border text-xs">
                    @foreach($history as $item)
                        <div wire:key="app-history-{{ $item->id }}" class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="font-semibold text-sm text-gallery-charcoal">{{ $item->artist_display_name }}</div>
                                <div class="text-gallery-muted">
                                    Submitted {{ $item->submitted_at->format('M j, Y') }} &middot; Policy {{ $item->policy_version }}
                                </div>
                            </div>
                            <span class="self-start sm:self-center inline-flex items-center px-3 py-1 rounded-full font-semibold border {{ $item->status->badgeClasses() }}">
                                {{ $item->status->label() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
