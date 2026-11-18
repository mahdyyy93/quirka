@php
    $themes = [
        ['slug' => 'current', 'name' => 'Current — Warm Cream', 'base' => '#ebe2d4', 'text' => '#2b2a27', 'muted' => '#6f6a60', 'accent' => '#1f6b5c', 'card' => '#ffffff', 'flower' => 'sepia(.5) saturate(.8)', 'flowerOpacity' => .22, 'speck' => '115,92,70', 'speckOpacity' => .4, 'btnText' => '#ffffff'],
        ['slug' => 'charcoal', 'name' => '1 — Warm Charcoal (recommended)', 'base' => '#1e1b18', 'text' => '#ede6da', 'muted' => '#a79f92', 'accent' => '#5fa08c', 'card' => '#2a2622', 'flower' => 'invert(1) sepia(.4)', 'flowerOpacity' => .10, 'speck' => '237,230,218', 'speckOpacity' => .35, 'btnText' => '#10201b'],
        ['slug' => 'forest', 'name' => '2 — Midnight Forest', 'base' => '#10211e', 'text' => '#e6eee9', 'muted' => '#93a8a0', 'accent' => '#c9a66b', 'card' => '#17302b', 'flower' => 'invert(1) hue-rotate(120deg) saturate(.6)', 'flowerOpacity' => .10, 'speck' => '201,166,107', 'speckOpacity' => .35, 'btnText' => '#1b1608'],
        ['slug' => 'espresso', 'name' => '3 — Espresso Gallery', 'base' => '#2a211b', 'text' => '#f1e7d8', 'muted' => '#b3a48f', 'accent' => '#c9785a', 'card' => '#372c24', 'flower' => 'invert(1) sepia(.8)', 'flowerOpacity' => .11, 'speck' => '241,231,216', 'speckOpacity' => .3, 'btnText' => '#fff7ee'],
        ['slug' => 'ink', 'name' => '4 — Ink Black', 'base' => '#0e0e0e', 'text' => '#f2f2ee', 'muted' => '#9a9a94', 'accent' => '#2f8f78', 'card' => '#1a1a1a', 'flower' => 'invert(1) grayscale(1)', 'flowerOpacity' => .06, 'speck' => '242,242,238', 'speckOpacity' => .15, 'btnText' => '#ffffff'],
    ];
    $speckUri = fn ($rgb) => "data:image/svg+xml;utf8," . rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' width='400' height='400'><filter id='n' x='0' y='0' width='100%' height='100%'><feTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='2' seed='7'/><feColorMatrix values='0 0 0 0 " . implode(' ', array_map(fn ($c) => round($c / 255, 2), explode(',', $rgb)) ? [round(explode(',', $rgb)[0] / 255, 2) . '  0 0 0 0 ' . round(explode(',', $rgb)[1] / 255, 2) . '  0 0 0 0 ' . round(explode(',', $rgb)[2] / 255, 2)] : []) . "  0 0 0 10 -7.1'/></filter><rect width='100%' height='100%' filter='url(#n)'/></svg>");
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Themes Preview — Quirka</title>
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|playfair-display:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; }
        html { scroll-behavior: smooth; }
        body { font-family: 'Figtree', system-ui, sans-serif; background: #000; }
        .switcher { position: fixed; z-index: 50; top: 12px; left: 50%; transform: translateX(-50%); display: flex; gap: 6px; flex-wrap: wrap; justify-content: center; padding: 6px; border-radius: 999px; background: rgba(0,0,0,.75); backdrop-filter: blur(8px); max-width: 96vw; }
        .switcher a { color: #fff; text-decoration: none; font-size: 12px; padding: 6px 12px; border-radius: 999px; background: rgba(255,255,255,.12); white-space: nowrap; }
        .switcher a:hover { background: rgba(255,255,255,.28); }
        .theme { position: relative; min-height: 100vh; overflow: hidden; display: flex; align-items: center; padding: 96px 6vw 64px; background: var(--base); color: var(--text); }
        .bg, .bg::after { position: absolute; inset: 0; pointer-events: none; }
        .bg { background: url('{{ asset('images/pressed-flowers-bg.svg') }}') top center / cover no-repeat; opacity: var(--flower-op); filter: var(--flower);
              -webkit-mask-image: linear-gradient(to bottom, #000 0%, #000 35%, transparent 95%); mask-image: linear-gradient(to bottom, #000 0%, #000 35%, transparent 95%); }
        .speck { position: absolute; inset: 0; pointer-events: none; background-size: 400px 400px; opacity: var(--speck-op);
              -webkit-mask-image: linear-gradient(to bottom, #000 0%, #000 45%, transparent 100%); mask-image: linear-gradient(to bottom, #000 0%, #000 45%, transparent 100%); }
        .content { position: relative; z-index: 2; width: 100%; max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1.1fr .9fr; gap: 48px; align-items: center; }
        .label { font-size: 12px; letter-spacing: .12em; text-transform: uppercase; color: var(--muted); margin-bottom: 14px; }
        h1 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(36px, 5vw, 64px); line-height: 1.05; }
        p.lead { margin: 20px 0 28px; max-width: 480px; line-height: 1.7; color: var(--muted); font-size: 17px; }
        .btn { display: inline-block; padding: 14px 26px; background: var(--accent); color: var(--btn-text); font-size: 12px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; border-radius: 3px; }
        .meta { display: inline-block; margin-left: 16px; font-size: 12px; color: var(--muted); }
        .card { background: var(--card); border-radius: 14px; padding: 28px; box-shadow: 0 20px 50px rgba(0,0,0,.25); }
        .frame { aspect-ratio: 4/5; border: 10px solid #d9b999; background: #fbf6ea; position: relative; overflow: hidden; }
        .frame i { position: absolute; border-radius: 50%; }
        .row { display: flex; justify-content: space-between; align-items: end; margin-top: 18px; font-size: 14px; }
        .row small { color: var(--muted); display: block; }
        .tag { position: absolute; left: 6vw; bottom: 20px; z-index: 3; font-size: 12px; color: var(--muted); }
        @media (max-width: 800px) { .content { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <nav class="switcher">
        @foreach ($themes as $t)
            <a href="#{{ $t['slug'] }}">{{ $t['name'] }}</a>
        @endforeach
    </nav>

    @foreach ($themes as $t)
        <section id="{{ $t['slug'] }}" class="theme"
                 style="--base: {{ $t['base'] }}; --text: {{ $t['text'] }}; --muted: {{ $t['muted'] }}; --accent: {{ $t['accent'] }}; --card: {{ $t['card'] }}; --btn-text: {{ $t['btnText'] }}; --flower: {{ $t['flower'] }}; --flower-op: {{ $t['flowerOpacity'] }}; --speck-op: {{ $t['speckOpacity'] }};">
            <div class="bg"></div>
            <div class="speck" style="background-image: url('{{ $speckUri($t['speck']) }}')"></div>
            <div class="content">
                <div>
                    <div class="label">Contemporary Fine Art &amp; Editions</div>
                    <h1>Curated art editions for contemporary living.</h1>
                    <p class="lead">Discover original works by independent artists, thoughtfully produced as museum-grade archival prints. Handcrafted wooden framing on demand.</p>
                    <span class="btn">Explore the collection</span><span class="meta">Archival Standards · Solid Wood Framing · Cairo, Egypt</span>
                </div>
                <div class="card">
                    <div class="frame">
                        <i style="width:38%;aspect-ratio:1;left:12%;top:10%;background:#e5535c"></i>
                        <i style="width:30%;aspect-ratio:1;left:55%;top:8%;background:#f49bb5"></i>
                        <i style="width:34%;aspect-ratio:1;left:40%;top:38%;background:#ff7a1a"></i>
                        <i style="width:26%;aspect-ratio:1;left:10%;top:48%;background:#f6c343"></i>
                        <i style="width:28%;aspect-ratio:1;left:62%;top:62%;background:#b36fd0"></i>
                        <i style="width:24%;aspect-ratio:1;left:20%;top:72%;background:#9bcf9b"></i>
                    </div>
                    <div class="row"><div><small>Exhibition highlight</small>Sample Artwork</div><div>EGP 470.00</div></div>
                </div>
            </div>
            <div class="tag">{{ $t['name'] }}</div>
        </section>
    @endforeach
</body>
</html>
