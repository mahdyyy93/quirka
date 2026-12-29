<x-app-layout>
    @php
        $bio = $profile?->bio ?: $application?->short_bio;
        $artistSince = $application?->reviewed_at ?? $profile?->created_at;
        $shareUrl = $artist->publicProfileUrl();
        $links = $profile?->links() ?? [];
    @endphp
    @push('meta')
        <x-share-meta
            :title="$artist->name.' on '.config('app.name', 'Quirka')"
            :description="$bio ?: 'Original designs by '.$artist->name.', printed on demand and delivered across Egypt.'"
            :image="$artist->profilePhotoUrl()"
            :url="$shareUrl"
            type="profile" />
    @endpush
    <div class="py-8 lg:py-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($profile?->coverImageUrl())
                <div class="mb-6 overflow-hidden rounded-lg border border-gallery-border bg-gallery-cream" data-test="artist-cover">
                    <x-framed-image :src="$profile->coverImageUrl()" :framing="$profile->cover_framing" class="h-40 sm:h-56 lg:h-64 w-full" />
                </div>
            @endif

            <header class="flex flex-col sm:flex-row sm:items-start gap-5 border-b border-gallery-border pb-8">
                @if($artist->hasProfilePhoto())
                    <div x-data="{ open: false }" class="shrink-0" @keydown.escape.window="open = false">
                        <button type="button" @click="open = true; $nextTick(() => $refs.close.focus())" class="block rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-charcoal focus-visible:ring-offset-2" aria-label="View {{ $artist->name }}'s photo larger" data-test="artist-photo-zoom">
                            <x-framed-image :src="$artist->profilePhotoUrl()" :framing="$artist->profile_photo_framing" :alt="$artist->name" class="h-24 w-24 rounded-full border border-gallery-border cursor-zoom-in hover:opacity-90 transition" />
                        </button>
                        <template x-teleport="body">
                            <div x-show="open" x-transition.opacity x-cloak x-trap.noscroll="open" role="dialog" aria-modal="true" aria-label="{{ $artist->name }}'s photo"
                                 class="fixed inset-0 z-50 flex items-center justify-center bg-gallery-charcoal/40 backdrop-blur-md p-4" @click.self="open = false">
                                <img src="{{ $artist->profilePhotoUrl() }}" alt="{{ $artist->name }}" class="max-h-[85vh] max-w-[90vw] rounded-lg object-contain shadow-2xl bg-white">
                                <button type="button" x-ref="close" @click="open = false" class="absolute top-4 right-4 rounded-full bg-white/90 p-2 text-gallery-charcoal hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white" aria-label="Close">
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                @else
                    <span class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full bg-gallery-cream border border-gallery-border text-3xl font-semibold text-gallery-charcoal" aria-hidden="true">
                        {{ \Illuminate\Support\Str::of($artist->name)->substr(0, 1)->upper() }}
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <h1 class="font-display text-4xl text-gallery-charcoal leading-tight">{{ $artist->name }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-gallery-muted">
                        @if($artist->isFoundingArtist())
                            <x-founding-artist-badge />
                        @endif
                        @if($artistSince)
                            <span data-test="artist-since">Artist since {{ $artistSince->format('M Y') }}</span>
                        @endif
                        @if($profile?->location)
                            <span>&middot; {{ $profile->location }}</span>
                        @endif
                        <span>&middot; {{ $designs->total() }} {{ \Illuminate\Support\Str::plural('design', $designs->total()) }}</span>
                    </div>
                    @if($bio)
                        <p class="mt-3 max-w-2xl text-sm text-gallery-charcoal whitespace-pre-line">{{ $bio }}</p>
                    @endif

                    @if($links !== [])
                        <ul class="mt-4 flex flex-wrap gap-2" data-test="portfolio-links">
                            @foreach($links as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer nofollow ugc"
                                       class="inline-flex items-center gap-1.5 rounded-full border border-gallery-border px-3 py-1 text-xs font-medium text-gallery-charcoal hover:border-gallery-charcoal transition-colors">
                                        {{ $link['platform'] }}
                                        <svg class="h-3 w-3 text-gallery-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 0 0-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 0 0 .75-.75v-4a.75.75 0 0 1 1.5 0v4A2.25 2.25 0 0 1 12.75 17h-8.5A2.25 2.25 0 0 1 2 14.75v-8.5A2.25 2.25 0 0 1 4.25 4h5a.75.75 0 0 1 0 1.5h-5Zm7.25-.75a.75.75 0 0 1 .75-.75h3.5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0V6.56l-5.22 5.22a.75.75 0 1 1-1.06-1.06l5.22-5.22h-1.69a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="flex shrink-0 flex-wrap gap-2 sm:flex-col sm:items-stretch" data-test="share-profile"
                     x-data="{
                        copied: false,
                        instagramHint: false,
                        url: @js($shareUrl),
                        copy() { return navigator.clipboard.writeText(this.url).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000) }) },
                        async shareInstagram() {
                            {{-- Instagram has no web share link: phones open the share sheet (pick Instagram there); elsewhere copy the link and open Instagram. --}}
                            if (navigator.share && navigator.maxTouchPoints > 0) {
                                try { await navigator.share({ title: @js($artist->name.' on Quirka'), url: this.url }); return; } catch (error) { if (error.name === 'AbortError') return; }
                            }
                            await this.copy().catch(() => {});
                            this.instagramHint = true;
                            setTimeout(() => this.instagramHint = false, 6000);
                            window.open('https://www.instagram.com/', '_blank', 'noopener');
                        },
                     }">
                    <button type="button" class="inline-flex items-center justify-center gap-1.5 border border-gallery-charcoal px-3 py-2 text-xs font-medium uppercase tracking-wider text-gallery-charcoal hover:bg-gallery-charcoal hover:text-gallery-ivory transition-colors"
                            @click="copy()">
                        <span x-show="! copied">Copy link</span><span x-show="copied" x-cloak>Copied</span>
                    </button>
                    <button type="button" @click="shareInstagram()" data-test="share-instagram"
                            class="inline-flex items-center justify-center gap-1.5 bg-gradient-to-r from-[#f58529] via-[#dd2a7b] to-[#8134af] px-3 py-2 text-xs font-medium uppercase tracking-wider text-white hover:opacity-90 transition-opacity">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                        Share on Instagram
                    </button>
                    <p x-show="instagramHint" x-cloak x-transition.opacity role="status" class="max-w-[14rem] text-[11px] leading-snug text-gallery-muted">Link copied. Paste it in your Instagram story, bio or a message.</p>
                </div>
            </header>

            <h2 class="mt-10 mb-5 text-xs uppercase tracking-wider font-semibold text-gallery-muted">Gallery</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-7">
                @forelse($designs as $design)
                    <div class="group">
                        <a href="{{ route('shop.design', $design) }}" class="block relative aspect-[3/4] overflow-hidden bg-gallery-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-charcoal" aria-label="View {{ $design->title }}">
                            <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-500 ease-out">
                        </a>
                        <div class="mt-3 flex items-baseline justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-display text-[22px] leading-tight text-gallery-charcoal line-clamp-1">
                                    <a href="{{ route('shop.design', $design) }}">{{ $design->title }}</a>
                                </h3>
                                <p class="text-[13px] text-gallery-muted mt-0.5">{{ $design->listings->count() }} {{ \Illuminate\Support\Str::plural('product', $design->listings->count()) }}</p>
                            </div>
                            @if($design->startingPrice() !== null)
                                <div class="shrink-0 text-sm font-medium text-gallery-accent">from EGP {{ number_format($design->startingPrice(), 2) }}</div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="col-span-full text-sm text-gallery-muted">No artworks on sale yet.</p>
                @endforelse
            </div>

            <div class="mt-10">{{ $designs->links() }}</div>
        </div>
    </div>
</x-app-layout>
