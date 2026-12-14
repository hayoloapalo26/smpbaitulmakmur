<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Lembaga · Baitul Makmur</title>
    <style>
        @font-face { font-family: Jakarta; src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans.ttf') }}'); font-weight: 200 800; font-display: swap }
        * { box-sizing: border-box }
        body { margin: 0; color: #322b25; background: #fff9ef; font: 1rem/1.5 Jakarta, system-ui, sans-serif }
        .wrap { width: min(1180px, 92%); margin-inline: auto }
        header { background: #fff; border-bottom: 1px solid #efdfc9 }
        .brand { display: flex; align-items: center; padding-block: 17px }
        .brand img { width: min(370px, 88%); height: auto; display: block }
        main { padding-block: clamp(18px, 3vw, 40px) 48px }
        .intro { position: relative; isolation: isolate; overflow: hidden; padding: clamp(24px, 4vw, 48px); border-radius: 24px; background: linear-gradient(110deg,#84330e,#aa4513 55%,#e67925); color: white }
        .intro::after { content: ""; position: absolute; z-index: -1; inset: 0 0 0 58%; background: repeating-radial-gradient(circle at 100% 108%,transparent 0 27px,#ffd58555 28px 30px,transparent 31px 48px) }
        h1 { font-size: clamp(32px, 4.7vw, 60px); line-height: 1.08; letter-spacing: -.055em; margin: 0 }
        p { max-width: 55ch; margin: 12px 0 0; color: #fff4e3 }
        nav { display: grid; grid-template-columns: repeat(12,minmax(0,1fr)); gap: clamp(12px, 1.65vw, 22px); margin-top: 24px }
        .card { --ink:#8a380e; --tint:#fff0da; grid-column: span 3; display: flex; flex-direction: column; overflow: hidden; background: var(--tint); color: var(--ink); text-decoration: none; border-radius: 18px; border: 1px solid #35291620; box-shadow: 0 4px 12px #4631180c }
        .card:nth-child(-n+3) { grid-column: span 4 }
        .kbtk { --ink:#176656; --tint:#dff5ea }
        .sd { --ink:#973d48; --tint:#ffe6e3 }
        .staff { --ink:#275387; --tint:#e3efff }
        .smk { --ink:#6b4284; --tint:#f4e7ff }
        .ma { --ink:#7a5010; --tint:#fff1c4 }
        .ponpes { --ink:#3c622e; --tint:#e8f2d9 }
        .art { width: 100%; display: block; aspect-ratio: 3 / 2; object-fit: cover }
        .label { flex: 1; display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 14px 16px; font-weight: 800; line-height: 1.35 }
        .arrow { flex: none; width: 30px; height: 30px; display: grid; place-items: center; background: white; border-radius: 50% }
        .card:focus-visible { outline: 3px solid #964315; outline-offset: 3px }
        @media (hover:hover) and (prefers-reduced-motion:no-preference) { .card { transition: transform .18s,box-shadow .18s } .card:hover { transform: translateY(-3px); box-shadow: 0 10px 22px #52381822 } }
        @media(max-width:860px) { nav { grid-template-columns: repeat(2,minmax(0,1fr)) } .card,.card:nth-child(-n+3) { grid-column: auto } }
        @media(max-width:480px) { .label { padding: 12px 9px; font-size: .85rem } .arrow { width: 22px; height: 22px } .card { border-radius: 13px } .intro { border-radius: 16px } }
    </style>
</head>
<body>
    <header><div class="wrap brand"><img src="{{ asset('images/logo-lpi-baitul-makmur.svg') }}" width="868" height="117" alt="LPI Baitul Makmur"></div></header>
    <main class="wrap"><section class="intro" aria-labelledby="portal-heading">
        <h1 id="portal-heading">Pilih lembaga Anda</h1>
        <p>Masuk ke sistem Baitul Makmur melalui lembaga tempat akun Anda terdaftar.</p></section>
        <nav aria-label="Pilihan lembaga">
            @foreach(config('institution_portal') as $panel => $institution)
                <a class="card {{ $panel }}" href="{{ route('filament.'.$panel.'.auth.login', ['portal' => 1]) }}">
                    <img class="art" src="{{ asset('images/portal/'.($panel === 'yayasan' ? 'pengurus-yayasan' : $panel).'.jpg') }}" alt="" decoding="async">
                    <span class="label">{{ $institution['name'] }} <span class="arrow" aria-hidden="true">↗</span></span>
                </a>
            @endforeach
        </nav>
    </main>
</body>
</html>
