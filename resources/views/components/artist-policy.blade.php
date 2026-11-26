@props([
    'version' => config('artist_application.policy_version', '2026-11-v1'),
    'effectiveDate' => config('artist_application.policy_effective_date', 'November 26, 2026'),
])

<div class="rounded-xl border border-gallery-border bg-gallery-cream/40 overflow-hidden">
    <div class="px-6 py-4 bg-white border-b border-gallery-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <span class="text-[11px] uppercase tracking-wider font-semibold text-gallery-accent block">Official Marketplace Agreement</span>
            <h3 class="font-serif text-xl text-gallery-charcoal">Quirka Artist Policy &amp; Agreement</h3>
        </div>
        <div class="flex items-center gap-2 text-xs text-gallery-muted">
            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-gallery-cream border border-gallery-border font-mono text-[11px] text-gallery-charcoal">
                Version {{ $version }}
            </span>
            <span>Effective {{ $effectiveDate }}</span>
        </div>
    </div>

    <div class="p-6 sm:p-8 space-y-7 text-sm text-gallery-charcoal leading-relaxed bg-white/80 max-h-[34rem] overflow-y-auto">
        {{-- A. About Quirka --}}
        <section class="space-y-2.5">
            <h4 class="font-serif text-lg text-gallery-charcoal flex items-baseline gap-2">
                <span class="text-xs font-sans uppercase tracking-wider font-semibold text-gallery-accent">A.</span>
                <span>About Quirka</span>
            </h4>
            <p class="text-gallery-muted">
                Quirka is an Egypt-first curated print-on-demand marketplace connecting independent artists with collectors and customers looking for museum-grade art prints and posters.
            </p>
            <p class="text-gallery-muted">
                As an artist on Quirka, you provide original artwork and creative content. Quirka handles the marketplace infrastructure, customer purchasing experience, printing coordination, order fulfillment, and delivery through our printing and delivery partners. Our goal is to help you share and monetize your creative work without having to manage printing, inventory, packaging, or shipping yourself.
            </p>
        </section>

        <hr class="border-gallery-border/70">

        {{-- B. How Quirka Uses Artist Artwork --}}
        <section class="space-y-2.5">
            <h4 class="font-serif text-lg text-gallery-charcoal flex items-baseline gap-2">
                <span class="text-xs font-sans uppercase tracking-wider font-semibold text-gallery-accent">B.</span>
                <span>How Quirka Uses Artist Artwork</span>
            </h4>
            <p class="text-gallery-muted">
                <strong class="text-gallery-charcoal font-semibold">You retain full ownership and copyright</strong> of your original artwork at all times. Quirka does not claim ownership of your creations or require any transfer of copyright.
            </p>
            <p class="text-gallery-muted">
                By offering artwork through Quirka, you grant Quirka a limited, non-exclusive permission solely to reproduce your approved artwork as physical prints and posters, display and market those products on Quirka's website, promotional materials, and marketing channels, and fulfill customer orders. This permission is strictly limited to operating and promoting your products on Quirka.
            </p>
            <p class="text-gallery-muted">
                You must hold all necessary ownership or licensing rights for every work you submit, and you are responsible for respecting third-party intellectual property rights.
            </p>
        </section>

        <hr class="border-gallery-border/70">

        {{-- C. Product Pricing & Artist Earnings --}}
        <section class="space-y-2.5">
            <h4 class="font-serif text-lg text-gallery-charcoal flex items-baseline gap-2">
                <span class="text-xs font-sans uppercase tracking-wider font-semibold text-gallery-accent">C.</span>
                <span>Product Pricing &amp; Artist Earnings</span>
            </h4>
            <p class="text-gallery-muted">
                Quirka retains full control over determining the retail selling prices of products across the marketplace. Product prices are standardized according to product size and format to ensure consistent, transparent pricing for customers.
            </p>
            <p class="text-gallery-muted">
                Quirka establishes a minimum and maximum earning amount that artists can choose from for each artwork. When sharing an artwork with Quirka, you select the specific monetary amount you wish to earn for each sale of that artwork within the minimum and maximum limits established by Quirka. Your selected earning amount is used to calculate your earnings for each successful sale of that artwork. Quirka retains the right to determine and adjust retail selling prices independently of your selected earning amount.
            </p>
            <p class="text-gallery-muted">
                Artist earnings become eligible for settlement <strong class="text-gallery-charcoal font-semibold">14 days after successful order delivery</strong>, and are reflected in your artist wallet with clear visibility into pending earnings, available balances, and completed payments.
            </p>
        </section>

        <hr class="border-gallery-border/70">

        {{-- D. Artist Wallet & Financial Transfers --}}
        <section class="space-y-2.5">
            <h4 class="font-serif text-lg text-gallery-charcoal flex items-baseline gap-2">
                <span class="text-xs font-sans uppercase tracking-wider font-semibold text-gallery-accent">D.</span>
                <span>Artist Wallet &amp; Financial Transfers</span>
            </h4>
            <p class="text-gallery-muted">
                Each approved artist receives an internal wallet on Quirka. When an eligible order is completed, your applicable earnings are credited to your wallet in accordance with Quirka's settlement rules.
            </p>
            <p class="text-gallery-muted">
                Your wallet provides clear visibility into your transaction history, clearly distinguishing <strong class="text-gallery-charcoal font-semibold">pending earnings</strong> (orders still within the settlement window) from <strong class="text-gallery-charcoal font-semibold">available balances</strong>.
            </p>
            <p class="text-gallery-muted">
                You may request withdrawals of eligible available balances. All withdrawals are subject to account verification, applicable minimum withdrawal limits, payment processing requirements, and Quirka's withdrawal policies. Please note that payment processing and settlement may require time, and specific payout rules are communicated within your artist workspace as finalized.
            </p>
        </section>

        <hr class="border-gallery-border/70">

        {{-- E. Artist Responsibilities --}}
        <section class="space-y-2.5">
            <h4 class="font-serif text-lg text-gallery-charcoal flex items-baseline gap-2">
                <span class="text-xs font-sans uppercase tracking-wider font-semibold text-gallery-accent">E.</span>
                <span>Artist Responsibilities</span>
            </h4>
            <ul class="list-disc list-inside space-y-1.5 text-gallery-muted">
                <li>Submit only original artwork or artwork for which you hold the legal right to license and print.</li>
                <li>Respect copyright, trademarks, and third-party intellectual property at all times.</li>
                <li>Provide accurate profile information and authentic external portfolio links.</li>
                <li>Avoid offensive, illegal, misleading, or infringing content.</li>
                <li>Maintain the quality and artistic integrity of your work.</li>
                <li>Cooperate with Quirka's content review and moderation process.</li>
            </ul>
        </section>

        <hr class="border-gallery-border/70">

        {{-- F. Application Review & Artist Status --}}
        <section class="space-y-2.5">
            <h4 class="font-serif text-lg text-gallery-charcoal flex items-baseline gap-2">
                <span class="text-xs font-sans uppercase tracking-wider font-semibold text-gallery-accent">F.</span>
                <span>Application Review &amp; Artist Status</span>
            </h4>
            <p class="text-gallery-muted">
                Submitting an application does not guarantee acceptance into the Quirka artist community. All applications are manually reviewed by Quirka's operations team, and Quirka reserves the right to approve or reject applications based on marketplace suitability and curatorial quality standards.
            </p>
            <p class="text-gallery-muted">
                Approved applicants receive access to artist-specific features on Quirka. Applicants whose applications are not approved retain full access to their regular Quirka customer account.
            </p>
        </section>
    </div>
</div>
