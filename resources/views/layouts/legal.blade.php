@php $logoUrl = asset('images/logo.png?v=' . filemtime(public_path('images/logo.png'))); @endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description')">
    <meta name="theme-color" content="#141922" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#f3f5f8" media="(prefers-color-scheme: light)">
    <title>@yield('title') — Horas PJ</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|bricolage-grotesque:500,600,700&display=swap" rel="stylesheet">
    <script>
        try { if (localStorage.getItem('theme') !== 'light') document.documentElement.classList.add('dark'); }
        catch (e) { document.documentElement.classList.add('dark'); }
    </script>
    <style>
        /* Tokens iguais aos da landing */
        :root {
            --bg: #f3f5f8; --surface: #ffffff; --raised: #eef1f5; --line: #dde2ea;
            --ink: #1a2130; --muted: #4f5969; --accent: #d49a26; --accent-text: #845800;
            color-scheme: light;
        }
        html.dark {
            --bg: #141922; --surface: #1b2130; --raised: #222a3b; --line: #2c3446;
            --ink: #e6eaf2; --muted: #a3acbe; --accent: #e0a93b; --accent-text: #ebbd60;
            color-scheme: dark;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 400 16px/1.7 'Inter', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        a { color: var(--accent-text); text-underline-offset: 3px; }
        :is(a, button):focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 6px; }
        [id] { scroll-margin-top: 24px; }
        .wrap { max-width: 760px; margin: 0 auto; padding: 0 16px; }
        header .wrap { display: flex; align-items: center; justify-content: space-between; min-height: 68px; }
        header { border-bottom: 1px solid var(--line); }
        header img { display: block; height: 36px; width: auto; }
        .brand { display: inline-flex; align-items: center; min-height: 48px; }
        .theme-btn { width: 44px; height: 44px; display: grid; place-items: center; border: 0; border-radius: 10px; background: transparent; color: var(--muted); cursor: pointer; }
        .theme-btn:hover { background: var(--raised); color: var(--ink); }
        .theme-btn .sun, html.dark .theme-btn .moon { display: none; }
        html.dark .theme-btn .sun { display: block; }
        main { padding: 40px 0 64px; }
        h1, h2 { font-family: 'Bricolage Grotesque', 'Inter', sans-serif; letter-spacing: -.02em; line-height: 1.2; }
        h1 { margin: 0; font-size: clamp(32px, 6vw, 44px); font-weight: 600; }
        h2 { margin: 40px 0 0; font-size: 24px; font-weight: 600; }
        p, ul, ol { margin: 12px 0 0; }
        ul, ol { padding-left: 22px; }
        li + li { margin-top: 6px; }
        .updated { color: var(--muted); font-size: 15px; }
        .table { margin-top: 16px; overflow-x: auto; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); }
        table { width: 100%; border-collapse: collapse; font-size: 15px; line-height: 1.5; }
        th, td { padding: 12px 16px; text-align: left; vertical-align: top; min-width: 150px; }
        tr + tr { border-top: 1px solid var(--line); }
        thead { border-bottom: 1px solid var(--line); }
        footer { border-top: 1px solid var(--line); padding: 20px 0; font-size: 15px; }
        footer ul { list-style: none; display: flex; flex-wrap: wrap; gap: 4px 20px; margin: 0; padding: 0; }
        footer li + li { margin: 0; }
        footer a { display: inline-flex; align-items: center; min-height: 44px; }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a href="{{ route('landing') }}" class="brand" aria-label="Horas PJ, página inicial">
            <img src="{{ $logoUrl }}" alt="" width="112" height="36">
        </a>
        <button type="button" class="theme-btn" onclick="toggleTheme()" aria-label="Alternar tema claro ou escuro">
            <svg class="sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            <svg class="moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
        </button>
    </div>
</header>

<main>
    <div class="wrap">
        <h1>@yield('title')</h1>
        @sectionMissing('plain')
        <p class="updated">Última atualização: {{ \Illuminate\Support\Carbon::parse(config('legal.updated_at'))->format('d/m/Y') }}</p>
        @endif
        @yield('content')
    </div>
</main>

<footer>
    <nav class="wrap" aria-label="Rodapé">
        <ul>
            <li><a href="{{ route('landing') }}">Página inicial</a></li>
            <li><a href="{{ route('legal.privacy') }}">Política de privacidade</a></li>
            <li><a href="{{ route('legal.terms') }}">Termos de uso</a></li>
            <li><a href="{{ route('legal.delete-account') }}">Excluir conta</a></li>
        </ul>
    </nav>
</footer>

<script>
    function toggleTheme() {
        var dark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
    }
</script>
</body>
</html>
