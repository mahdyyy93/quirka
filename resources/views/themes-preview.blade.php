@php
    $themes = [
        ['slug' => 'mono', 'name' => '1 · Editorial Mono'],
        ['slug' => 'aurora', 'name' => '2 · Aurora Glass'],
        ['slug' => 'bento', 'name' => '3 · Soft Bento'],
        ['slug' => 'pop', 'name' => '4 · Neo Pop'],
        ['slug' => 'noir', 'name' => '5 · Gallery Noir'],
    ];

    // Placeholder artworks (pure CSS) so each direction is judged on layout/type, not on photos.
    $art = [
        ['bg' => 'radial-gradient(circle at 32% 36%, #ff6b4a 0 21%, transparent 22%), radial-gradient(circle at 70% 66%, #ffd166 0 17%, transparent 18%), #1d3557', 'title' => 'Sunset Study No. 4', 'artist' => 'Nour El-Sayed', 'price' => '470'],
        ['bg' => 'conic-gradient(from 200deg at 50% 62%, #f4a261, #e76f51, #2a9d8f, #264653, #f4a261)', 'title' => 'Delta Light', 'artist' => 'Omar Fathy', 'price' => '620'],
        ['bg' => 'radial-gradient(circle at 50% 45%, #fff 0 14%, transparent 15%), linear-gradient(160deg, #cdb4db, #ffc8dd 48%, #bde0fe)', 'title' => 'Soft Eclipse', 'artist' => 'Mariam Adel', 'price' => '390'],
        ['bg' => 'repeating-linear-gradient(90deg, #264653 0 14%, #2a9d8f 14% 28%, #e9c46a 28% 42%, #f4a261 42% 56%, #e76f51 56% 70%, #f1faee 70% 84%, #1d3557 84% 100%)', 'title' => 'Seven Bands', 'artist' => 'Karim Wahba', 'price' => '540'],
        ['bg' => 'radial-gradient(ellipse at 50% 115%, #ff9a8b 0 35%, transparent 62%), linear-gradient(#0b132b, #3a506b)', 'title' => 'Night Harbour', 'artist' => 'Salma Youssef', 'price' => '510'],
    ];

    $nav = ['Shop', 'Artists', 'Frames', 'Sell with us'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Themes Preview — Quirka</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|inter-tight:400,500,600,700|sora:300,400,600,700|dm-sans:400,500,700|space-grotesk:400,500,700|instrument-serif:400,400i&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        a { color: inherit; text-decoration: none; }
        ul { list-style: none; }
        body { background: #000; }

        /* ---------- preview switcher ---------- */
        .switcher { position: fixed; z-index: 100; bottom: 18px; left: 50%; transform: translateX(-50%); display: flex; gap: 4px; padding: 5px; border-radius: 999px; background: rgba(15,15,15,.82); backdrop-filter: blur(12px); box-shadow: 0 10px 40px rgba(0,0,0,.4); max-width: 96vw; overflow-x: auto; font: 500 12px 'Inter', sans-serif; }
        .switcher a { color: #fff; padding: 8px 14px; border-radius: 999px; white-space: nowrap; opacity: .7; transition: .2s; }
        .switcher a:hover { opacity: 1; background: rgba(255,255,255,.14); }

        /* ---------- shared mock structure ---------- */
        .theme { position: relative; min-height: 100vh; overflow: hidden; }
        .wrap { max-width: 1240px; margin: 0 auto; padding: 0 clamp(20px, 4vw, 48px); }
        .nav { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 22px 0; position: relative; z-index: 3; }
        .nav ul { display: flex; gap: 28px; font-size: 14px; }
        .logo { font-weight: 700; font-size: 20px; }
        .art { position: relative; overflow: hidden; }
        .grid4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
        .card .art { aspect-ratio: 4/5; }
        .card h3 { font-size: 15px; font-weight: 600; }
        .card small { display: block; font-size: 13px; opacity: .6; margin-top: 2px; }
        .card .price { font-size: 14px; font-weight: 600; }
        .meta { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; margin-top: 12px; }
        .tag { position: absolute; right: 24px; bottom: 16px; font: 500 11px 'Inter', sans-serif; opacity: .45; z-index: 3; }
        @media (max-width: 900px) { .grid4 { grid-template-columns: repeat(2, 1fr); } .nav ul { display: none; } }

        /* =========== 1 · EDITORIAL MONO =========== */
        .t-mono { background: #f4f3ef; color: #0c0c0c; font-family: 'Inter Tight', sans-serif; }
        .t-mono .nav { border-bottom: 1px solid #0c0c0c; }
        .t-mono .logo { letter-spacing: -.03em; font-size: 22px; }
        .t-mono .nav ul { text-transform: uppercase; font-size: 12px; letter-spacing: .06em; font-weight: 500; }
        .t-mono .hero { padding: 56px 0 40px; }
        .t-mono h1 { font-weight: 600; font-size: clamp(56px, 12.5vw, 188px); line-height: .84; letter-spacing: -.055em; }
        .t-mono h1 span { color: #ff4d1c; }
        .t-mono .hero-foot { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: end; margin-top: 36px; padding-top: 18px; border-top: 1px solid #0c0c0c; }
        .t-mono .hero-foot p { max-width: 380px; font-size: 17px; line-height: 1.4; }
        .t-mono .cta { justify-self: end; display: inline-flex; align-items: center; gap: 14px; background: #0c0c0c; color: #f4f3ef; padding: 16px 22px; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: .06em; transition: .2s; }
        .t-mono .cta:hover { background: #ff4d1c; }
        .t-mono .shelf { padding: 24px 0 72px; }
        .t-mono .shelf-head { display: flex; justify-content: space-between; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; padding-bottom: 14px; }
        .t-mono .grid4 { gap: 0; border-top: 1px solid #0c0c0c; border-left: 1px solid #0c0c0c; }
        .t-mono .card { padding: 14px; border-right: 1px solid #0c0c0c; border-bottom: 1px solid #0c0c0c; transition: background .2s; }
        .t-mono .card:hover { background: #fff; }
        .t-mono .card .art { aspect-ratio: 3/4; }
        .t-mono .card h3 { font-weight: 500; letter-spacing: -.01em; }
        .t-mono .tag { color: #0c0c0c; }

        /* =========== 2 · AURORA GLASS =========== */
        .t-aurora { background: #07070d; color: #f1f0fa; font-family: 'Sora', sans-serif; }
        .t-aurora::before, .t-aurora::after { content: ""; position: absolute; border-radius: 50%; filter: blur(90px); pointer-events: none; }
        .t-aurora::before { width: 620px; height: 620px; top: -160px; left: -120px; background: #6d4aff; opacity: .55; }
        .t-aurora::after { width: 560px; height: 560px; top: 120px; right: -140px; background: #ff4fa3; opacity: .35; }
        .t-aurora .nav { margin-top: 18px; padding: 12px 14px 12px 24px; border-radius: 999px; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.12); backdrop-filter: blur(18px); }
        .t-aurora .nav ul { color: rgba(241,240,250,.72); font-size: 13px; }
        .t-aurora .logo { font-weight: 600; letter-spacing: -.02em; }
        .t-aurora .pill { background: #f1f0fa; color: #07070d; padding: 10px 18px; border-radius: 999px; font-size: 13px; font-weight: 600; }
        .t-aurora .hero { position: relative; z-index: 2; text-align: center; padding: 96px 0 56px; }
        .t-aurora .chip { display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 999px; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.14); font-size: 12px; color: rgba(241,240,250,.8); }
        .t-aurora .chip i { width: 6px; height: 6px; border-radius: 50%; background: #7dffb3; box-shadow: 0 0 10px #7dffb3; }
        .t-aurora h1 { margin: 26px auto 0; max-width: 880px; font-weight: 600; font-size: clamp(40px, 6.4vw, 84px); line-height: 1.02; letter-spacing: -.04em; background: linear-gradient(180deg, #fff 30%, #a79bff 120%); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .t-aurora .hero p { margin: 22px auto 0; max-width: 520px; color: rgba(241,240,250,.62); font-weight: 300; font-size: 17px; line-height: 1.65; }
        .t-aurora .actions { display: flex; gap: 12px; justify-content: center; margin-top: 34px; }
        .t-aurora .btn { padding: 14px 26px; border-radius: 999px; font-size: 14px; font-weight: 600; }
        .t-aurora .btn.primary { background: linear-gradient(135deg, #8b6bff, #ff5fa8); box-shadow: 0 10px 40px rgba(139,107,255,.45); }
        .t-aurora .btn.ghost { border: 1px solid rgba(255,255,255,.2); background: rgba(255,255,255,.05); }
        .t-aurora .shelf { position: relative; z-index: 2; padding: 24px 0 96px; }
        .t-aurora .card { padding: 10px 10px 16px; border-radius: 26px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.1); backdrop-filter: blur(14px); transition: transform .25s, background .25s; }
        .t-aurora .card:hover { transform: translateY(-6px); background: rgba(255,255,255,.1); }
        .t-aurora .card .art { border-radius: 18px; }
        .t-aurora .meta { padding: 0 8px; }

        /* =========== 3 · SOFT BENTO =========== */
        .t-bento { background: #eceae4; color: #16171a; font-family: 'DM Sans', sans-serif; }
        .t-bento .nav { padding-top: 24px; }
        .t-bento .logo { display: flex; align-items: center; gap: 10px; }
        .t-bento .logo i { width: 30px; height: 30px; border-radius: 10px; background: #16171a; display: grid; place-items: center; color: #fff; font-style: normal; font-size: 15px; }
        .t-bento .nav ul { background: #fff; padding: 6px; border-radius: 999px; gap: 2px; }
        .t-bento .nav li { padding: 8px 16px; border-radius: 999px; font-weight: 500; }
        .t-bento .nav li:first-child { background: #16171a; color: #fff; }
        .t-bento .bento { display: grid; grid-template-columns: repeat(12, 1fr); grid-auto-rows: 120px; gap: 14px; padding: 18px 0 72px; }
        .t-bento .tile { border-radius: 30px; padding: 28px; position: relative; overflow: hidden; background: #fff; }
        .t-bento .tile.hero { grid-column: span 7; grid-row: span 4; display: flex; flex-direction: column; justify-content: space-between; background: #d9f27a; }
        .t-bento .tile.hero h1 { font-weight: 700; font-size: clamp(36px, 4.8vw, 64px); line-height: 1; letter-spacing: -.04em; max-width: 520px; }
        .t-bento .tile.hero p { max-width: 380px; font-size: 16px; line-height: 1.5; opacity: .75; margin-top: 16px; }
        .t-bento .btn { align-self: flex-start; display: inline-flex; gap: 10px; align-items: center; background: #16171a; color: #fff; padding: 14px 8px 14px 22px; border-radius: 999px; font-weight: 500; font-size: 14px; }
        .t-bento .btn b { width: 32px; height: 32px; border-radius: 50%; background: #d9f27a; color: #16171a; display: grid; place-items: center; }
        .t-bento .tile.art-a { grid-column: span 5; grid-row: span 2; padding: 0; }
        .t-bento .tile.art-b { grid-column: span 3; grid-row: span 2; padding: 0; }
        .t-bento .tile.stat { grid-column: span 2; grid-row: span 2; background: #ffb4a2; display: flex; flex-direction: column; justify-content: space-between; }
        .t-bento .tile.stat strong { font-size: 44px; letter-spacing: -.04em; line-height: 1; }
        .t-bento .tile.stat span { font-size: 13px; line-height: 1.35; }
        .t-bento .tile.wide { grid-column: span 6; grid-row: span 2; display: flex; align-items: center; gap: 18px; background: #16171a; color: #fff; }
        .t-bento .tile.wide .art { width: 130px; flex-shrink: 0; aspect-ratio: 4/5; border-radius: 18px; }
        .t-bento .tile.wide h3 { font-size: 22px; letter-spacing: -.02em; }
        .t-bento .tile.wide small { opacity: .6; display: block; margin: 4px 0 14px; }
        .t-bento .tile.wide .price { background: #fff; color: #16171a; padding: 8px 14px; border-radius: 999px; font-weight: 700; font-size: 13px; display: inline-block; }
        .t-bento .tile.perks { grid-column: span 6; grid-row: span 2; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: transparent; padding: 0; }
        .t-bento .perks div { background: #fff; border-radius: 24px; padding: 20px; font-weight: 500; font-size: 15px; display: flex; flex-direction: column; justify-content: space-between; }
        .t-bento .perks div:nth-child(2) { background: #cbd5ff; }
        .t-bento .perks em { font-style: normal; font-size: 24px; }
        @media (max-width: 900px) { .t-bento .tile { grid-column: span 12 !important; } .t-bento .bento { grid-auto-rows: auto; } .t-bento .art-a, .t-bento .art-b { min-height: 260px; } }

        /* =========== 4 · NEO POP =========== */
        .t-pop { background: #fff4d6; color: #111; font-family: 'Space Grotesk', sans-serif; --b: 2.5px solid #111; --s: 5px 5px 0 #111; }
        .t-pop .nav { border-bottom: var(--b); background: #fff; padding: 16px clamp(20px, 4vw, 48px); }
        .t-pop .logo { background: #ff6fb5; border: var(--b); padding: 4px 12px; box-shadow: 3px 3px 0 #111; transform: rotate(-2deg); font-size: 22px; }
        .t-pop .nav ul { font-weight: 500; }
        .t-pop .nav li:hover { text-decoration: underline wavy; text-underline-offset: 6px; }
        .t-pop .btn { display: inline-block; border: var(--b); padding: 13px 22px; font-weight: 700; font-size: 15px; box-shadow: var(--s); transition: transform .12s, box-shadow .12s; background: #fff; }
        .t-pop .btn:hover { transform: translate(3px, 3px); box-shadow: 2px 2px 0 #111; }
        .t-pop .btn.y { background: #ffd23f; }
        .t-pop .hero { display: grid; grid-template-columns: 1.15fr .85fr; gap: 40px; align-items: center; padding: 56px 0 40px; }
        .t-pop h1 { font-weight: 700; font-size: clamp(42px, 6.6vw, 92px); line-height: .95; letter-spacing: -.04em; }
        .t-pop h1 mark { background: #8ee3a1; padding: 0 .15em; border: var(--b); display: inline-block; transform: rotate(-1.5deg); }
        .t-pop .hero p { max-width: 460px; font-size: 18px; line-height: 1.5; margin: 22px 0 30px; }
        .t-pop .hero .actions { display: flex; gap: 14px; flex-wrap: wrap; }
        .t-pop .poster { border: var(--b); box-shadow: 10px 10px 0 #111; background: #fff; padding: 12px; transform: rotate(2deg); }
        .t-pop .poster .art { aspect-ratio: 4/5; border: var(--b); }
        .t-pop .poster .sticker { position: absolute; top: -22px; right: -18px; background: #ff6fb5; border: var(--b); border-radius: 50%; width: 92px; height: 92px; display: grid; place-items: center; text-align: center; font-weight: 700; font-size: 14px; line-height: 1.05; transform: rotate(14deg); z-index: 2; }
        .t-pop .poster-wrap { position: relative; }
        .t-pop .ticker { border-block: var(--b); background: #111; color: #ffd23f; overflow: hidden; white-space: nowrap; font-weight: 700; font-size: 18px; padding: 12px 0; }
        .t-pop .ticker span { display: inline-block; animation: ticker 24s linear infinite; }
        @keyframes ticker { to { transform: translateX(-50%); } }
        .t-pop .shelf { padding: 56px 0 80px; }
        .t-pop .shelf h2 { font-size: 34px; letter-spacing: -.03em; margin-bottom: 24px; }
        .t-pop .card { background: #fff; border: var(--b); box-shadow: var(--s); padding: 10px 10px 14px; transition: transform .15s, box-shadow .15s; }
        .t-pop .card:nth-child(odd) { transform: rotate(-.8deg); }
        .t-pop .card:nth-child(even) { transform: rotate(.8deg); }
        .t-pop .card:hover { transform: translate(-2px, -3px) rotate(0); box-shadow: 8px 8px 0 #111; }
        .t-pop .card .art { border: var(--b); }
        .t-pop .price { background: #ffd23f; border: 2px solid #111; padding: 2px 8px; }
        .t-pop .tag { color: #111; }
        @media (max-width: 900px) { .t-pop .hero { grid-template-columns: 1fr; } }

        /* =========== 5 · GALLERY NOIR =========== */
        .t-noir { background: #0a0a0a; color: #ecebe6; font-family: 'Inter', sans-serif; }
        .t-noir .nav { position: absolute; inset: 0 0 auto 0; padding: 28px clamp(20px, 4vw, 56px); }
        .t-noir .logo { font-family: 'Instrument Serif', serif; font-weight: 400; font-size: 30px; letter-spacing: -.01em; }
        .t-noir .nav ul { font-size: 13px; color: rgba(236,235,230,.7); }
        .t-noir .nav li:hover { color: #fff; }
        .t-noir .hero { position: relative; min-height: 100vh; display: flex; align-items: flex-end; padding: 0 clamp(20px, 4vw, 56px) 64px; }
        .t-noir .hero .art { position: absolute; inset: 0; z-index: 0; }
        .t-noir .hero::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, #0a0a0a 4%, rgba(10,10,10,.1) 60%); z-index: 1; }
        .t-noir .hero-inner { position: relative; z-index: 2; width: 100%; display: flex; justify-content: space-between; align-items: flex-end; gap: 32px; flex-wrap: wrap; }
        .t-noir h1 { font-family: 'Instrument Serif', serif; font-weight: 400; font-size: clamp(54px, 9vw, 140px); line-height: .92; letter-spacing: -.03em; max-width: 900px; }
        .t-noir h1 em { font-style: italic; color: #e8c9a0; }
        .t-noir .side { max-width: 280px; font-size: 14px; line-height: 1.6; color: rgba(236,235,230,.7); }
        .t-noir .link { display: inline-flex; align-items: center; gap: 10px; margin-top: 18px; color: #fff; font-weight: 500; padding-bottom: 4px; border-bottom: 1px solid rgba(255,255,255,.5); }
        .t-noir .shelf { padding: 56px clamp(20px, 4vw, 56px) 96px; }
        .t-noir .shelf-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 28px; }
        .t-noir .shelf-head h2 { font-family: 'Instrument Serif', serif; font-weight: 400; font-size: 40px; }
        .t-noir .shelf-head span { font-size: 13px; color: rgba(236,235,230,.55); }
        .t-noir .grid4 { gap: 28px; }
        .t-noir .card .art { aspect-ratio: 3/4; filter: saturate(.9); transition: filter .3s, transform .5s; }
        .t-noir .card:hover .art { filter: saturate(1.2); transform: scale(1.02); }
        .t-noir .card h3 { font-family: 'Instrument Serif', serif; font-weight: 400; font-size: 22px; }
        .t-noir .card .price { font-weight: 400; color: #e8c9a0; }
        .t-noir .tag { color: #fff; }
    </style>
</head>
<body>
    <nav class="switcher">
        @foreach ($themes as $t)
            <a href="#{{ $t['slug'] }}">{{ $t['name'] }}</a>
        @endforeach
    </nav>

    {{-- 1 · EDITORIAL MONO --}}
    <section id="mono" class="theme t-mono">
        <div class="wrap">
            <nav class="nav">
                <a class="logo" href="#mono">quirka®</a>
                <ul>@foreach ($nav as $n)<li>{{ $n }}</li>@endforeach</ul>
                <span>Cart (0)</span>
            </nav>
            <div class="hero">
                <h1>Art, printed<br>&amp; framed <span>to order.</span></h1>
                <div class="hero-foot">
                    <p>Original work from independent Egyptian artists, made in Cairo on archival paper and solid wood.</p>
                    <a class="cta" href="#mono">Shop the gallery <span>→</span></a>
                </div>
            </div>
            <div class="shelf">
                <div class="shelf-head"><span>New arrivals</span><span>(05) Editions</span></div>
                <div class="grid4">
                    @foreach (array_slice($art, 0, 4) as $a)
                        <div class="card">
                            <div class="art" style="background: {{ $a['bg'] }}"></div>
                            <div class="meta"><div><h3>{{ $a['title'] }}</h3><small>{{ $a['artist'] }}</small></div><span class="price">EGP {{ $a['price'] }}</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="tag">1 · Editorial Mono — Swiss grid, oversized grotesk, one signal colour</div>
    </section>

    {{-- 2 · AURORA GLASS --}}
    <section id="aurora" class="theme t-aurora">
        <div class="wrap">
            <nav class="nav">
                <a class="logo" href="#aurora">Quirka</a>
                <ul>@foreach ($nav as $n)<li>{{ $n }}</li>@endforeach</ul>
                <a class="pill" href="#aurora">Cart · 0</a>
            </nav>
            <div class="hero">
                <span class="chip"><i></i> New drop — 12 artists this week</span>
                <h1>Original art, made to hang in your space.</h1>
                <p>Pick a design, choose a print or frame, and we make it for you in Cairo. Every sale pays the artist.</p>
                <div class="actions"><a class="btn primary" href="#aurora">Explore the gallery</a><a class="btn ghost" href="#aurora">Sell your designs</a></div>
            </div>
            <div class="shelf">
                <div class="grid4">
                    @foreach (array_slice($art, 1, 4) as $a)
                        <div class="card">
                            <div class="art" style="aspect-ratio:4/5; background: {{ $a['bg'] }}"></div>
                            <div class="meta"><div><h3>{{ $a['title'] }}</h3><small>{{ $a['artist'] }}</small></div><span class="price">EGP {{ $a['price'] }}</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="tag">2 · Aurora Glass — dark, gradient light, frosted surfaces, pill shapes</div>
    </section>

    {{-- 3 · SOFT BENTO --}}
    <section id="bento" class="theme t-bento">
        <div class="wrap">
            <nav class="nav">
                <a class="logo" href="#bento"><i>q</i> Quirka</a>
                <ul>@foreach ($nav as $n)<li>{{ $n }}</li>@endforeach</ul>
                <span style="font-weight:500">Cart (0)</span>
            </nav>
            <div class="bento">
                <div class="tile hero">
                    <div>
                        <h1>Art you’ll actually want on your wall.</h1>
                        <p>Independent artists, archival prints, solid-wood frames — all made to order in Cairo.</p>
                    </div>
                    <a class="btn" href="#bento">Shop the gallery <b>↗</b></a>
                </div>
                <div class="tile art-a" style="background: {{ $art[0]['bg'] }}"></div>
                <div class="tile art-b" style="background: {{ $art[2]['bg'] }}"></div>
                <div class="tile stat"><strong>240+</strong><span>original designs from independent artists</span></div>
                <div class="tile wide">
                    <div class="art" style="background: {{ $art[3]['bg'] }}"></div>
                    <div><h3>{{ $art[3]['title'] }}</h3><small>{{ $art[3]['artist'] }}</small><span class="price">EGP {{ $art[3]['price'] }}</span></div>
                </div>
                <div class="tile perks">
                    <div><em>◐</em>Museum-grade archival prints</div>
                    <div><em>▢</em>Solid wood framing on demand</div>
                </div>
            </div>
        </div>
        <div class="tag">3 · Soft Bento — modular rounded tiles, friendly sans, pastel blocks</div>
    </section>

    {{-- 4 · NEO POP --}}
    <section id="pop" class="theme t-pop">
        <nav class="nav">
            <a class="logo" href="#pop">Quirka!</a>
            <ul>@foreach ($nav as $n)<li>{{ $n }}</li>@endforeach</ul>
            <a class="btn y" style="padding:8px 16px;box-shadow:3px 3px 0 #111" href="#pop">Cart (0)</a>
        </nav>
        <div class="wrap">
            <div class="hero">
                <div>
                    <h1>Wall art with <mark>personality.</mark></h1>
                    <p>Fresh designs from independent artists, printed and framed to order. No mass-produced beige — promise.</p>
                    <div class="actions"><a class="btn y" href="#pop">Shop the gallery →</a><a class="btn" href="#pop">Sell your designs</a></div>
                </div>
                <div class="poster-wrap">
                    <div class="sticker">New<br>drop!</div>
                    <div class="poster"><div class="art" style="background: {{ $art[0]['bg'] }}"></div></div>
                </div>
            </div>
        </div>
        <div class="ticker"><span>@for ($i = 0; $i < 12; $i++)MADE IN CAIRO ✺ ARTISTS GET PAID ✺ FRAMED TO ORDER ✺ @endfor</span></div>
        <div class="wrap">
            <div class="shelf">
                <h2>Fresh off the press</h2>
                <div class="grid4">
                    @foreach (array_slice($art, 1, 4) as $a)
                        <div class="card">
                            <div class="art" style="aspect-ratio:1; background: {{ $a['bg'] }}"></div>
                            <div class="meta"><div><h3>{{ $a['title'] }}</h3><small>{{ $a['artist'] }}</small></div><span class="price">{{ $a['price'] }} EGP</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="tag">4 · Neo Pop — thick outlines, hard shadows, loud colour, playful tilt</div>
    </section>

    {{-- 5 · GALLERY NOIR --}}
    <section id="noir" class="theme t-noir">
        <nav class="nav">
            <a class="logo" href="#noir">Quirka</a>
            <ul>@foreach ($nav as $n)<li>{{ $n }}</li>@endforeach</ul>
            <span style="font-size:13px">Cart (0)</span>
        </nav>
        <div class="hero">
            <div class="art" style="background: {{ $art[4]['bg'] }}"></div>
            <div class="hero-inner">
                <h1>Let the work <em>speak.</em></h1>
                <div class="side">
                    Limited editions and originals by independent artists. Archival prints, framed by hand in Cairo.
                    <br><a class="link" href="#noir">Enter the gallery →</a>
                </div>
            </div>
        </div>
        <div class="shelf">
            <div class="shelf-head"><h2>Now showing</h2><span>View all works →</span></div>
            <div class="grid4">
                @foreach (array_slice($art, 0, 4) as $a)
                    <div class="card">
                        <div class="art" style="background: {{ $a['bg'] }}"></div>
                        <div class="meta"><div><h3>{{ $a['title'] }}</h3><small>{{ $a['artist'] }}</small></div><span class="price">EGP {{ $a['price'] }}</span></div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="tag">5 · Gallery Noir — full-bleed art, editorial serif italics, near-black</div>
    </section>
</body>
</html>
