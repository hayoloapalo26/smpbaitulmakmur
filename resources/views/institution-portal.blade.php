<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Lembaga · Baitul Makmur</title>
    <style>
        @font-face { font-family: Jakarta; src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans.ttf') }}'); font-weight: 200 800; font-display: swap }
        * { box-sizing: border-box }
        body { margin: 0; background: #fff9f2; color: #392919; font-family: Jakarta, system-ui, sans-serif }
        header { background: white; border-bottom: 1px solid #efddca }
        .brand, main { width: min(1080px, 90%); margin: auto }
        .brand { display: flex; align-items: center; gap: 12px; padding: 15px 0; font-weight: 800 }
        .brand img { width: 48px; height: 48px; object-fit: contain }
        main { padding: clamp(26px,5vw,62px) 0 }
        h1 { font-size: clamp(32px,5vw,56px); letter-spacing: -.055em; margin: 0 }
        p { margin: 10px 0 30px; color: #725c4a }
        nav { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 18px }
        a { display: flex; flex-direction: column; background: white; color: inherit; text-decoration: none; border: 1px solid #eed9c7; border-radius: 20px; overflow: hidden; box-shadow: 0 5px 16px #64350009 }
        a:hover, a:focus-visible { outline: 3px solid #ef741e; outline-offset: 2px }
        .art { height: 112px; display: grid; place-items: center; color: #873509; background: repeating-radial-gradient(circle at 100% 120%,transparent 0 22px,#ffffff40 23px 24px),linear-gradient(120deg,#ffe5bb,#ff9e47) }
        a:nth-child(3n+2) .art { background-color: #ffbb75; background-blend-mode: soft-light }
        .art svg { width: 62px; height: 62px; stroke-width: 1.35 }
        .label { flex: 1; display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 20px; font-weight: 800 }
        .arrow { color: #aa4308 }
        @media(max-width:760px) { nav { grid-template-columns: repeat(2,minmax(0,1fr)) } }
        @media(max-width:460px) { nav { gap: 10px } .art { height: 88px } .label { padding: 13px; font-size: 14px } }
    </style>
</head>
<body>
    <header><div class="brand"><img src="{{ asset('images/logo-bmos-transparent.png') }}" alt="">LPI Baitul Makmur</div></header>
    <main>
        <h1>Pilih lembaga Anda</h1>
        <p>Masuk ke sistem Baitul Makmur melalui lembaga tempat akun Anda terdaftar.</p>
        <nav aria-label="Pilihan lembaga">
            @foreach(config('institution_portal') as $panel => $institution)
                <a href="{{ route('filament.'.$panel.'.auth.login', ['portal' => 1]) }}">
                    <span class="art" aria-hidden="true"><x-dynamic-component :component="$institution['icon']" /></span>
                    <span class="label">{{ $institution['name'] }} <span class="arrow" aria-hidden="true">↗</span></span>
                </a>
            @endforeach
        </nav>
    </main>
</body>
</html>
