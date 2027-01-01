@php
    $themes = [
        ['slug' => 'mono', 'name' => '1 · Editorial Mono'],
        ['slug' => 'aurora', 'name' => '2 · Aurora Glass'],
        ['slug' => 'bento', 'name' => '3 · Soft Bento'],
        ['slug' => 'pop', 'name' => '4 · Neo Pop'],
        ['slug' => 'noir', 'name' => '5 · Gallery Noir'],
        ['slug' => 'bubble', 'name' => 'A · Bubble'],
        ['slug' => 'sticker', 'name' => 'B · Sticker Studio'],
        ['slug' => 'stall', 'name' => 'C · Market Stall'],
        ['slug' => 'bands', 'name' => 'D · Colour Bands'],
        ['slug' => 'edbands', 'name' => 'E · Editorial Bands (1 + D)'],
    ];

    // Marketplace-style directions, each mocked as the "Sell your art" page. All figures are sample copy.
    $sellThemes = [
        ['slug' => 'bubble', 'headline' => 'Your art, on things people love.', 'sub' => 'Upload once. We print it on posters, apparel and mugs, ship it, and pay you for every sale.', 'note' => 'A · Bubble — white canvas, navy ink, pink-red pills, soft cards'],
        ['slug' => 'sticker', 'headline' => 'Stick your art on everything.', 'sub' => 'Your drawings on tees, mugs and posters. No stock, no shipping, no upfront cost.', 'note' => 'B · Sticker Studio — violet and lime, thick outlines, tilted stickers'],
        ['slug' => 'stall', 'headline' => 'Make your art. We\'ll mind the stall.', 'sub' => 'You create in your own corner of Egypt. We print each order and deliver it to the buyer.', 'note' => 'C · Market Stall — warm cream, teal and apricot, editorial serif'],
    ];
    $steps = [
        ['Upload your design', 'Add your artwork and give it a title.'],
        ['Choose products', 'Pick what it appears on and set your profit.'],
        ['Get paid', 'We print and ship. Your earnings reach your wallet.'],
    ];
    $products = [['poster', 'Poster', '320'], ['tee', 'T-shirt', '450'], ['mug', 'Mug', '220'], ['tote', 'Tote bag', '280']];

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
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|inter-tight:400,500,600,700|sora:300,400,600,700|dm-sans:400,500,700|space-grotesk:400,500,700|instrument-serif:400,400i|ubuntu:400,500,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        a { color: inherit; text-decoration: none; }
        ul { list-style: none; }
        body { background: #000; }

        /* ---------- preview switcher ---------- */
        .switcher { position: fixed; z-index: 100; bottom: 18px; left: 50%; transform: translateX(-50%); display: flex; gap: 4px; padding: 5px; border-radius: 999px; background: rgba(15,15,15,.82); backdrop-filter: blur(12px); box-shadow: 0 10px 40px rgba(0,0,0,.4); width: max-content; max-width: 96vw; flex-wrap: wrap; justify-content: center; font: 500 12px 'Inter', sans-serif; }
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

        /* =========== A / B / C · "SELL YOUR ART" DIRECTIONS =========== */
        .sell { background: var(--canvas); color: var(--ink); font-family: var(--body); padding-bottom: 96px; }
        .sell h1, .sell h2, .sell h3, .sell .logo { font-family: var(--head); }
        .sell .nav .sbtn { padding: 10px 18px; font-size: 13px; }
        .sell .sbtn { display: inline-block; background: var(--cta); color: #fff; font-weight: 700; font-size: 15px; padding: 15px 28px; border-radius: var(--btn-r); border: var(--line-btn); box-shadow: var(--shadow-btn); transition: transform .15s; }
        .sell .sbtn:hover { transform: translateY(-2px); }
        .sell .hero { display: grid; grid-template-columns: 1fr 1fr; gap: 48px; align-items: center; padding: 48px 0 72px; }
        .sell h1 { font-size: clamp(40px, 5.6vw, 76px); line-height: 1.02; letter-spacing: -.035em; }
        .sell .hero p { max-width: 440px; font-size: 18px; line-height: 1.55; margin: 20px 0 30px; opacity: .8; }
        .sell h2 { font-size: clamp(28px, 3.4vw, 40px); letter-spacing: -.02em; margin-bottom: 24px; }
        .sell .block { padding: 40px 0; }
        .sell .box { background: var(--surface); border: var(--line); border-radius: var(--r); box-shadow: var(--shadow); }
        .sell .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .sell .step { padding: 26px; }
        .sell .step b { display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; background: var(--panel); color: var(--ink); margin-bottom: 18px; font-size: 18px; }
        .sell .step h3 { font-size: 20px; margin-bottom: 6px; }
        .sell .step p { font-size: 15px; line-height: 1.5; opacity: .7; }
        .sell .pcard { padding: 12px; }
        .sell .stage { height: 230px; border-radius: calc(var(--r) * .7); background: color-mix(in srgb, var(--panel) 45%, var(--canvas)); display: grid; place-items: center; }
        .sell .meta { padding: 0 4px; }
        .sell .earn { background: var(--panel); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 24px; padding: 40px; }
        .sell .earn strong { font: 700 clamp(36px, 5vw, 60px)/1 var(--head); letter-spacing: -.03em; }
        .sell .faq details { padding: 18px 22px; margin-bottom: 12px; }
        .sell .faq summary { cursor: pointer; font-weight: 700; }
        .sell .faq details p { margin-top: 10px; opacity: .75; line-height: 1.55; }
        .sell .closing { text-align: center; padding: 72px 0 24px; }

        /* product silhouettes carrying the artwork */
        .p-poster { width: 130px; height: 176px; border: 7px solid #fff; box-shadow: 0 10px 24px rgba(0,0,0,.18); }
        .p-tee { width: 176px; height: 180px; background: #fff; clip-path: polygon(28% 0, 40% 7%, 60% 7%, 72% 0, 100% 17%, 89% 37%, 77% 31%, 77% 100%, 23% 100%, 23% 31%, 11% 37%, 0 17%); position: relative; filter: drop-shadow(0 8px 12px rgba(0,0,0,.15)); }
        .p-tee i { position: absolute; inset: 28% 34% 30%; }
        .p-mug { width: 112px; height: 124px; background: #fff; border-radius: 8px 8px 22px 22px; position: relative; box-shadow: 0 10px 24px rgba(0,0,0,.16); margin-right: 24px; }
        .p-mug::after { content: ""; position: absolute; right: -30px; top: 24px; width: 30px; height: 58px; border: 10px solid #fff; border-left: 0; border-radius: 0 30px 30px 0; }
        .p-mug i { position: absolute; inset: 22px 14px; }
        .p-tote { width: 142px; height: 156px; background: #eadfc8; position: relative; margin-top: 30px; box-shadow: 0 10px 24px rgba(0,0,0,.15); }
        .p-tote::before { content: ""; position: absolute; left: 32px; right: 32px; top: -40px; height: 40px; border: 8px solid #cdbf9f; border-bottom: 0; border-radius: 50px 50px 0 0; }
        .p-tote i { position: absolute; inset: 30px 26px; }

        .collage { position: relative; min-height: 420px; background: var(--panel); border-radius: calc(var(--r) * 1.5); border: var(--line); }
        .collage > div { position: absolute; }
        .collage .c1 { left: 12%; top: 11%; }
        .collage .c2 { right: 9%; top: 20%; }
        .collage .c3 { left: 36%; bottom: 8%; }

        .t-bubble { --canvas: #fff; --ink: #07002f; --cta: #d42a50; --panel: #ffe6ea; --surface: #fff; --head: 'DM Sans', sans-serif; --body: 'DM Sans', sans-serif; --r: 16px; --btn-r: 999px; --line: 1px solid #ecebf2; --line-btn: 0; --shadow: 0 8px 28px rgba(7,0,47,.08); --shadow-btn: 0 8px 20px rgba(212,42,80,.3); }

        .t-sticker { --canvas: #fff9ec; --ink: #1b1533; --cta: #5b3df5; --panel: #d9f27a; --surface: #fff; --head: 'Space Grotesk', sans-serif; --body: 'DM Sans', sans-serif; --r: 20px; --btn-r: 14px; --line: 2.5px solid #1b1533; --line-btn: 2.5px solid #1b1533; --shadow: 6px 6px 0 #1b1533; --shadow-btn: 4px 4px 0 #1b1533; }
        .t-sticker .collage > div { padding: 12px; background: #cfc4ff; border: var(--line); border-radius: 18px; box-shadow: var(--shadow); }
        .t-sticker .collage .c1 { transform: rotate(-6deg); }
        .t-sticker .collage .c2 { transform: rotate(7deg); }
        .t-sticker .collage .c3 { transform: rotate(-2deg); }
        .t-sticker .collage .c3 > .p-mug { margin-right: 36px; }
        .t-sticker .pcard:nth-child(odd) { transform: rotate(-1deg); }
        .t-sticker .pcard:nth-child(even) { transform: rotate(1deg); }

        .t-stall { --canvas: #fbf5ee; --ink: #2b201b; --cta: #0f766e; --panel: #ffb48a; --surface: #fffdfa; --head: 'Instrument Serif', serif; --body: 'Inter', sans-serif; --r: 12px; --btn-r: 12px; --line: 1px solid #e6d8c8; --line-btn: 0; --shadow: none; --shadow-btn: none; }
        .t-stall h1, .t-stall h2, .t-stall h3, .t-stall .earn strong { font-weight: 400; }
        .t-stall h1 { font-size: clamp(48px, 6.6vw, 96px); }
        .t-stall .step h3 { font-size: 27px; }
        .portrait { position: relative; min-height: 460px; border-radius: var(--r); overflow: hidden; background: linear-gradient(160deg, #ffb48a, #c9623f 55%, #5c3428); }
        .portrait::before { content: ""; position: absolute; width: 120px; height: 120px; border-radius: 50%; background: #3b241c; left: calc(38% - 60px); top: 22%; }
        .portrait::after { content: ""; position: absolute; width: 250px; height: 260px; border-radius: 125px 125px 0 0; background: #3b241c; left: calc(38% - 125px); bottom: 0; }
        .portrait .p-poster { position: absolute; right: 8%; top: 14%; z-index: 1; transform: rotate(3deg); }
        .portrait blockquote { position: absolute; z-index: 2; left: 20px; right: 20px; bottom: 20px; background: #fffdfa; border-radius: var(--r); padding: 18px 20px; font: italic 22px/1.3 'Instrument Serif', serif; }
        .portrait blockquote small { display: block; font: 500 12px 'Inter', sans-serif; margin-top: 8px; opacity: .6; }

        @media (max-width: 900px) { .sell .hero, .sell .steps { grid-template-columns: 1fr; } .sell .earn { padding: 28px; } }

        /* =========== D · COLOUR BANDS =========== */
        .t-bands { --ink: #1e1247; --hero: #4b2ee8; --cta: #d63a0a; --cream: #fbf1d8; --lilac: #eadcff; background: #fff; color: var(--ink); font-family: 'Ubuntu', sans-serif; }
        .t-bands .logo { font-size: 24px; letter-spacing: -.02em; }
        .t-bands .search { flex: 1; max-width: 560px; border: 2px solid var(--hero); background: #f3f2f8; border-radius: 999px; padding: 13px 22px; font-size: 14px; opacity: .75; }
        .t-bands .nav ul { font-weight: 700; }
        .t-bands .band { padding: 64px 0; }
        .t-bands .split { display: grid; grid-template-columns: 1fr 1fr; gap: 72px; align-items: center; }
        .t-bands h1 { font-size: clamp(34px, 4vw, 54px); line-height: 1.15; letter-spacing: -.02em; }
        .t-bands h2 { font-size: clamp(28px, 3vw, 40px); letter-spacing: -.015em; margin-bottom: 20px; }
        .t-bands p { font-size: 18px; line-height: 1.65; }
        .t-bands .go { display: inline-block; background: var(--cta); color: #fff; font-weight: 700; font-size: 17px; padding: 15px 28px; border-radius: 999px; margin-top: 30px; }
        .t-bands .go:hover { filter: brightness(1.1); }
        .t-bands .hero { background: var(--hero); color: #fff; }
        .t-bands .hero p { margin-top: 22px; }
        .photos { position: relative; height: 440px; }
        .photos .shot { position: absolute; border: 8px solid #fff; border-radius: 26px; overflow: hidden; display: flex; align-items: flex-end; padding: 14px; font-size: 13px; font-weight: 500; color: #fff; }
        .photos .s1 { left: 0; top: 12%; width: 50%; height: 76%; background: linear-gradient(160deg, #f4b393, #a9542f); }
        .photos .s2 { right: 0; top: 0; width: 46%; height: 64%; background: linear-gradient(160deg, #8fd3c8, #256d70); }
        .photos .s3 { left: 36%; bottom: 0; width: 48%; height: 52%; background: linear-gradient(160deg, #ffd166, #e76f51); }
        .photos .spark { position: absolute; font-size: 54px; line-height: 1; color: #fff; z-index: 2; }
        .photos .k1 { left: -26px; top: 2%; }
        .photos .k2 { right: 4%; bottom: 8%; }
        .t-bands .film { aspect-ratio: 16/9; border-radius: 6px; background: linear-gradient(150deg, #d9cbb4, #6f5a48); display: grid; place-items: center; color: #fff; }
        .t-bands .film b { display: grid; place-items: center; width: 74px; height: 74px; border-radius: 50%; background: rgba(0,0,0,.6); font-size: 24px; }
        .t-bands .how { background: var(--cream); text-align: center; }
        .t-bands .four { display: grid; grid-template-columns: repeat(4, 1fr); gap: 40px; text-align: left; margin-top: 44px; }
        .t-bands .four b { display: block; position: relative; width: max-content; font-size: 62px; line-height: 1; color: var(--hero); z-index: 1; margin-bottom: 14px; }
        .t-bands .four b::before { content: "✺"; position: absolute; left: -16px; bottom: -6px; font-size: 48px; color: #ffd166; z-index: -1; }
        .t-bands .four p { font-size: 16px; }
        .orbit { position: relative; height: 420px; max-width: 440px; width: 100%; margin: 0 auto; border-radius: 50%; }
        .orbit::before { content: ""; position: absolute; inset: 0; border-radius: 50%; background: repeating-radial-gradient(circle, transparent 0 27px, rgba(37,160,130,.35) 28px 29px); }
        .orbit > div { position: absolute; }
        .orbit .o1 { left: -2%; top: 24%; transform: rotate(-9deg); }
        .orbit .o2 { right: -4%; top: 8%; }
        .orbit .o3 { left: 8%; bottom: 2%; }
        .orbit .o4 { right: 8%; bottom: 0; }
        .orbit .o5 { left: 36%; top: -3%; transform: rotate(8deg); }
        .orbit .p-tee { background: #16131f; }
        .orbit .p-tote { width: 112px; height: 122px; }
        .orbit .p-tote i { inset: 24px 20px; }
        .p-case { width: 82px; height: 156px; border-radius: 18px; background: #16131f; position: relative; transform: rotate(8deg); }
        .p-case i { position: absolute; inset: 46px 10px 24px; }
        .p-case::before { content: ""; position: absolute; left: 10px; top: 10px; width: 28px; height: 28px; border-radius: 9px; background: #4a4658; }
        .p-round { width: 112px; height: 112px; border-radius: 50%; border: 6px solid #fff; box-shadow: 0 8px 20px rgba(0,0,0,.2); }
        .t-bands .credit { text-align: center; font-size: 13px; opacity: .6; margin-top: 22px; }
        .t-bands .more { display: inline-block; margin-top: 24px; color: var(--cta); font-weight: 700; font-size: 18px; }
        .t-bands .money { background: var(--lilac); text-align: center; }
        .t-bands .money strong { display: block; font-size: clamp(36px, 5vw, 60px); margin-top: 14px; }

        @media (max-width: 900px) { .t-bands .split { grid-template-columns: 1fr; gap: 40px; } .t-bands .four { grid-template-columns: 1fr 1fr; } .t-bands .search { display: none; } }

        /* =========== E · EDITORIAL BANDS (1 + D) =========== */
        .t-edbands { --ink: #1e1247; --violet: #4b2ee8; --signal: #d63a0a; --sun: #ffd166; --sand: #fbf1d8; --lilac: #eadcff; --paper: #f7f6f2; background: var(--paper); color: var(--ink); font-family: 'Inter Tight', sans-serif; }
        .t-edbands .nav { padding: 18px 0; gap: 32px; }
        .t-edbands .logo { font-size: 26px; letter-spacing: -.04em; }
        .t-edbands .nav ul { font-size: 15px; font-weight: 500; }
        .t-edbands .search { flex: 1; display: flex; justify-content: space-between; border-bottom: 1px solid var(--ink); padding: 9px 0; font-size: 15px; color: #655d85; }
        .t-edbands .search b { color: var(--ink); font-weight: 600; }
        .t-edbands .band { padding: 72px 0; }
        .t-edbands h1, .t-edbands .huge { font-weight: 600; font-size: clamp(54px, 12vw, 176px); line-height: .86; letter-spacing: -.055em; }
        .t-edbands h2 { font-weight: 600; font-size: clamp(34px, 4.6vw, 64px); line-height: .98; letter-spacing: -.04em; }
        .t-edbands p { font-size: 17px; line-height: 1.45; }
        .t-edbands .foot { display: grid; grid-template-columns: 1fr auto; gap: 24px; align-items: center; margin-top: 44px; padding-top: 22px; border-top: 1px solid currentColor; }
        .t-edbands .foot p { max-width: 460px; }
        .t-edbands .go { display: inline-flex; gap: 14px; background: var(--signal); color: #fff; font-size: 16px; font-weight: 600; padding: 17px 26px; transition: background .2s; }
        .t-edbands .go:hover, .t-edbands .go:focus-visible { background: var(--ink); }
        .t-edbands .hero { background: var(--violet); color: #fff; padding: 60px 0 32px; }
        .t-edbands .hero h1 span { color: var(--sun); }
        .t-edbands .head { display: flex; justify-content: space-between; align-items: baseline; gap: 24px; margin-bottom: 28px; }
        .t-edbands .head a { font-weight: 600; text-decoration: underline; text-underline-offset: 4px; white-space: nowrap; }
        .t-edbands .ruled { gap: 0; border-top: 1px solid var(--ink); border-left: 1px solid var(--ink); }
        .t-edbands .ruled > * { border-right: 1px solid var(--ink); border-bottom: 1px solid var(--ink); }
        .t-edbands .card { padding: 14px; transition: background .2s; }
        .t-edbands .card:hover { background: var(--lilac); }
        .t-edbands .card .art { aspect-ratio: 3/4; }
        .t-edbands .card small { opacity: 1; color: #655d85; }
        .t-edbands .card .price { color: var(--violet); white-space: nowrap; }
        .t-edbands .how { background: var(--sand); }
        .t-edbands .four { display: grid; grid-template-columns: repeat(4, 1fr); margin-top: 48px; border-top: 1px solid var(--ink); border-bottom: 1px solid var(--ink); }
        .t-edbands .four li { padding: 22px 24px 28px; border-left: 1px solid var(--ink); }
        .t-edbands .four b { display: block; font-weight: 600; font-size: clamp(72px, 9vw, 128px); line-height: .9; letter-spacing: -.06em; color: var(--violet); margin-bottom: 28px; }
        .t-edbands .split { display: grid; grid-template-columns: 5fr 7fr; gap: 64px; align-items: center; }
        .t-edbands .split p { margin: 22px 0 30px; max-width: 420px; }
        .t-edbands .shelf4 { display: grid; grid-template-columns: 1fr 1fr; }
        .t-edbands .shelf4 > div { display: grid; place-items: center; height: 270px; background: #fff; }
        .t-edbands .shelf4 .p-tee { background: var(--ink); }
        .t-edbands .shelf4 .p-round { width: 150px; height: 150px; box-shadow: 0 0 0 1px var(--ink); }
        .t-edbands .money { background: var(--lilac); }
        .t-edbands .money .huge { margin-top: 34px; color: var(--violet); }
        .t-edbands .tag { opacity: .7; }
        @media (max-width: 900px) {
            .t-edbands .nav { flex-wrap: wrap; gap: 6px 24px; }
            .t-edbands .search { order: 3; flex-basis: 100%; }
            .t-edbands .band { padding: 52px 0; }
            .t-edbands .foot, .t-edbands .split { grid-template-columns: 1fr; gap: 28px; }
            .t-edbands .go { justify-self: start; }
            .t-edbands .four { grid-template-columns: 1fr 1fr; }
            .t-edbands .four li { padding: 18px 14px 28px; }
            .t-edbands .four li:nth-child(n+3) { border-top: 1px solid var(--ink); }
            .t-edbands .card { padding: 10px; }
            .t-edbands .card .meta { flex-direction: column; gap: 4px; }
            .t-edbands .shelf4 > div { height: 200px; overflow: hidden; }
            .t-edbands .shelf4 > div > * { zoom: .72; }
            .t-edbands .money { padding-bottom: 110px; }
            .t-edbands .tag { display: none; }
            .switcher { flex-wrap: nowrap; justify-content: flex-start; overflow-x: auto; scrollbar-width: none; }
        }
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

    {{-- A / B / C · "SELL YOUR ART" DIRECTIONS --}}
    @foreach ($sellThemes as $theme)
        <section id="{{ $theme['slug'] }}" class="theme sell t-{{ $theme['slug'] }}">
            <div class="wrap">
                <nav class="nav">
                    <a class="logo" href="#{{ $theme['slug'] }}">quirka</a>
                    <ul>@foreach ($nav as $n)<li>{{ $n }}</li>@endforeach</ul>
                    <a class="sbtn" href="#{{ $theme['slug'] }}">Start selling</a>
                </nav>

                <div class="hero">
                    <div>
                        <h1>{{ $theme['headline'] }}</h1>
                        <p>{{ $theme['sub'] }}</p>
                        <a class="sbtn" href="#{{ $theme['slug'] }}">Open your shop →</a>
                    </div>
                    @if ($theme['slug'] === 'stall')
                        <div class="portrait">
                            <div class="p-poster" style="background: {{ $art[1]['bg'] }}"></div>
                            <blockquote>“I draw at night. By morning someone in Alexandria has ordered it.”<small>Sample quote — artist story goes here</small></blockquote>
                        </div>
                    @else
                        <div class="collage">
                            <div class="c1"><div class="p-poster" style="background: {{ $art[0]['bg'] }}"></div></div>
                            <div class="c2"><div class="p-tee"><i style="background: {{ $art[0]['bg'] }}"></i></div></div>
                            <div class="c3"><div class="p-mug"><i style="background: {{ $art[0]['bg'] }}"></i></div></div>
                        </div>
                    @endif
                </div>

                <div class="block">
                    <h2>How it works</h2>
                    <div class="steps">
                        @foreach ($steps as [$title, $text])
                            <div class="box step"><b>{{ $loop->iteration }}</b><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
                        @endforeach
                    </div>
                </div>

                <div class="block">
                    <h2>One design, many products</h2>
                    <div class="grid4">
                        @foreach ($products as [$shape, $name, $price])
                            <div class="box pcard">
                                <div class="stage">
                                    @if ($shape === 'poster')
                                        <div class="p-poster" style="background: {{ $art[1]['bg'] }}"></div>
                                    @else
                                        <div class="p-{{ $shape }}"><i style="background: {{ $art[1]['bg'] }}"></i></div>
                                    @endif
                                </div>
                                <div class="meta"><h3>{{ $name }}</h3><span class="price">EGP {{ $price }}</span></div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="block">
                    <div class="box earn">
                        <div><h2>What could you earn?</h2><p>Sample: 20 sales a month at EGP 80 profit each.</p></div>
                        <strong>EGP 1,600 / month</strong>
                    </div>
                </div>

                <div class="block faq">
                    <h2>Questions</h2>
                    <details class="box"><summary>Does it cost anything to start?</summary><p>Sample answer: opening a shop is free.</p></details>
                    <details class="box"><summary>Who prints and ships?</summary><p>Sample answer: we do, for every order.</p></details>
                    <details class="box"><summary>Who owns the artwork?</summary><p>Sample answer: you do.</p></details>
                </div>

                <div class="closing">
                    <h2>Ready to sell your art?</h2>
                    <a class="sbtn" href="#{{ $theme['slug'] }}">Open your shop →</a>
                </div>
            </div>
            <div class="tag">{{ $theme['note'] }}</div>
        </section>
    @endforeach

    {{-- D · COLOUR BANDS --}}
    <section id="bands" class="theme t-bands">
        <div class="wrap">
            <nav class="nav">
                <a class="logo" href="#bands">quirka</a>
                <div class="search">Search designs, artists or products</div>
                <ul><li>Sell your art</li><li>Sign in</li><li>Cart</li></ul>
            </nav>
        </div>

        <div class="band hero">
            <div class="wrap split">
                <div class="photos">
                    <div class="shot s1">Artist photo</div>
                    <div class="shot s2">Artist photo</div>
                    <div class="shot s3">Artist photo</div>
                    <span class="spark k1">✦</span><span class="spark k2">✦</span>
                </div>
                <div>
                    <h1>You draw it. Egypt wears it. You get paid.</h1>
                    <p>Sell your art on posters, apparel and mugs. We print each order and deliver it for you.</p>
                    <a class="go" href="#bands">Start selling</a>
                </div>
            </div>
        </div>

        <div class="band">
            <div class="wrap split">
                <div>
                    <h2>Meet your people</h2>
                    <p>Make what you love and reach the people who love it too, from Alexandria to Aswan.</p>
                </div>
                <div class="film"><b>▶</b></div>
            </div>
        </div>

        <div class="band how">
            <div class="wrap">
                <h2>How Quirka works</h2>
                <div class="four">
                    @foreach (['You upload your designs and choose the products.', 'Customers find something they love with your art on it.', 'We print it to order and deliver it across Egypt.', 'Your earnings land in your Quirka wallet.'] as $step)
                        <div><b>{{ $loop->iteration }}</b><p>{{ $step }}</p></div>
                    @endforeach
                </div>
                <a class="go" href="#bands">Start selling</a>
            </div>
        </div>

        <div class="band">
            <div class="wrap split">
                <div>
                    <div class="orbit">
                        <div class="o1"><div class="p-poster" style="background: {{ $art[0]['bg'] }}"></div></div>
                        <div class="o2"><div class="p-tee"><i style="background: {{ $art[0]['bg'] }}"></i></div></div>
                        <div class="o3"><div class="p-tote"><i style="background: {{ $art[0]['bg'] }}"></i></div></div>
                        <div class="o4"><div class="p-case"><i style="background: {{ $art[0]['bg'] }}"></i></div></div>
                        <div class="o5"><div class="p-round" style="background: {{ $art[0]['bg'] }}"></div></div>
                    </div>
                    <div class="credit">Artwork by <b>{{ $art[0]['artist'] }}</b></div>
                </div>
                <div>
                    <h2>One design, a whole shelf of products</h2>
                    <p>Upload once and offer it on posters, T-shirts, mugs and more. Each piece is printed only when someone orders it, so nothing sits unsold.</p>
                    <a class="more" href="#bands">See all products →</a>
                </div>
            </div>
        </div>

        <div class="band money">
            <div class="wrap">
                <h2>What could you earn?</h2>
                <p>Sample: 20 sales a month at EGP 80 profit each.</p>
                <strong>EGP 1,600 / month</strong>
                <a class="go" href="#bands">Start selling</a>
            </div>
        </div>
        <div class="tag">D · Colour Bands — full-width blocks, artist photos, four steps, product circle</div>
    </section>
    {{-- E · EDITORIAL BANDS: 1's oversized type and ruled grid on D's colour bands --}}
    <section id="edbands" class="theme t-edbands">
        <div class="wrap">
            <nav class="nav">
                <a class="logo" href="#edbands">quirka®</a>
                <div class="search"><span>Search designs, artists or products</span><b>Search</b></div>
                <ul><li>Sell your designs</li><li>Sign in</li></ul>
                <span>Cart (0)</span>
            </nav>
        </div>

        <div class="band hero">
            <div class="wrap">
                <h1>Art you love, printed <span>to order.</span></h1>
                <div class="foot">
                    <p>Original work from independent artists. Pick a design, choose the product it goes on, and we make it for you.</p>
                    <a class="go" href="#edbands">Shop designs <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </div>

        <div class="band">
            <div class="wrap">
                <div class="head"><h2>New designs</h2><a href="#edbands">See all designs</a></div>
                <div class="grid4 ruled">
                    @foreach (array_slice($art, 0, 4) as $a)
                        <div class="card">
                            <div class="art" style="background: {{ $a['bg'] }}"></div>
                            <div class="meta"><div><h3>{{ $a['title'] }}</h3><small>by {{ $a['artist'] }}</small></div><span class="price">EGP {{ $a['price'] }}</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="band how">
            <div class="wrap">
                <h2>How Quirka works</h2>
                <ol class="four" style="list-style: none; border-right: 1px solid var(--ink)">
                    @foreach (['Artists upload their designs and choose the products.', 'You find something you love and order it.', 'We print it to order and deliver it across Egypt.', 'The artist earns on every sale.'] as $step)
                        <li><b aria-hidden="true">{{ $loop->iteration }}</b><p>{{ $step }}</p></li>
                    @endforeach
                </ol>
            </div>
        </div>

        <div class="band">
            <div class="wrap split">
                <div>
                    <h2>One design, many products</h2>
                    <p>Upload once and choose what your art appears on. Each piece is printed only when someone orders it, so nothing sits unsold.</p>
                    <a class="go" href="#edbands">Sell your designs <span aria-hidden="true">→</span></a>
                </div>
                <div class="shelf4 ruled">
                    <div><div class="p-poster" style="background: {{ $art[0]['bg'] }}"></div></div>
                    <div><div class="p-tee"><i style="background: {{ $art[0]['bg'] }}"></i></div></div>
                    <div><div class="p-tote"><i style="background: {{ $art[0]['bg'] }}"></i></div></div>
                    <div><div class="p-round" style="background: {{ $art[0]['bg'] }}"></div></div>
                </div>
            </div>
        </div>

        <div class="band money">
            <div class="wrap">
                <h2>What could you earn?</h2>
                <div class="huge">EGP 1,600</div>
                <div class="foot">
                    <p>A month, if you make 20 sales at EGP 80 profit each. Sample figures: you set your own profit.</p>
                    <a class="go" href="#edbands">Estimate your earnings <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </div>
        <div class="tag">E · Editorial Bands — theme 1's oversized type and ruled grid, theme D's colour bands</div>
    </section>
</body>
</html>
