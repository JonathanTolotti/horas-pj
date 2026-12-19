@php $logoUrl = asset('images/logo.png?v=' . filemtime(public_path('images/logo.png'))); @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#141922" media="(prefers-color-scheme: dark)">
        <meta name="theme-color" content="#f3f5f8" media="(prefers-color-scheme: light)">

        <title>{{ $title ?? 'Horas PJ' }} — Controle de Horas PJ</title>
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : 1 }}">

        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|bricolage-grotesque:500,600,700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @if(config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}" async defer></script>
        @endif

        <script>
            try { if (localStorage.getItem('theme') !== 'light') document.documentElement.classList.add('dark'); }
            catch (e) { document.documentElement.classList.add('dark'); }
        </script>
        <style>
            /* O badge do reCAPTCHA é ocultado — aviso exibido nos formulários conforme política do Google */
            .grecaptcha-badge { visibility: hidden !important; }

            /* Tokens iguais ao dashboard beta / landing */
            .au {
                --bg: #f3f5f8; --surface: #ffffff; --raised: #eef1f5; --line: #d3d9e2; --line-soft: #dde2ea;
                --ink: #1a2130; --muted: #4f5969; --faint: #6b7484; --field: #ffffff;
                --accent: #d49a26; --accent-text: #845800; --accent-ink: #241900; --accent-soft: rgba(212,154,38,.14);
                --money: #1b7049; --danger: #b4382c; --danger-soft: rgba(180,56,44,.08);
                color-scheme: light;
            }
            html.dark .au {
                --bg: #141922; --surface: #1b2130; --raised: #222a3b; --line: #343d51; --line-soft: #2c3446;
                --ink: #e6eaf2; --muted: #a3acbe; --faint: #8590a5; --field: #141922;
                --accent: #e0a93b; --accent-text: #ebbd60; --accent-ink: #1d1505; --accent-soft: rgba(224,169,59,.14);
                --money: #6cc59a; --danger: #f08a7e; --danger-soft: rgba(240,138,126,.10);
                color-scheme: dark;
            }
            .au { min-height: 100vh; min-height: 100dvh; display: flex; background: var(--bg); color: var(--ink); font: 400 16px/1.55 'Inter', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
            .au *, .au *::before, .au *::after { box-sizing: border-box; }
            .au :is(h1, h2, h3) { font-family: 'Bricolage Grotesque', 'Inter', sans-serif; letter-spacing: -0.02em; line-height: 1.15; margin: 0; }
            .au :is(a, button, input, select):focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
            .au .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }

            /* ---------- painel lateral (desktop) ---------- */
            .au-side { display: none; position: relative; flex-direction: column; justify-content: space-between; width: 46%; max-width: 620px; padding: 40px 48px; background: var(--surface); border-right: 1px solid var(--line-soft); overflow: hidden; }
            @media (min-width: 1024px) { .au-side { display: flex; } }
            .au-side .back { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; color: var(--muted); text-decoration: none; font-size: 15px; font-weight: 500; }
            .au-side .back:hover { color: var(--ink); }
            .au-side h1 { margin-top: 28px; font-size: clamp(32px, 3.2vw, 44px); font-weight: 600; max-width: 14ch; }
            .au-side h1 em { font-style: normal; color: var(--accent-text); }
            .au-side .lead { margin: 16px 0 0; color: var(--muted); max-width: 40ch; }
            .au-side ul { list-style: none; margin: 32px 0 0; padding: 0; display: grid; gap: 14px; }
            .au-side li { display: grid; grid-template-columns: 22px minmax(0, 1fr); gap: 12px; font-size: 15px; }
            .au-side li svg { color: var(--accent-text); margin-top: 2px; }
            .au-side .copy { font-size: 13px; color: var(--faint); margin: 0; }

            /* mini faixa de dias decorativa */
            .au-bars { display: grid; grid-template-columns: repeat(14, minmax(0, 1fr)); gap: 5px; align-items: end; height: 96px; margin-top: 40px; max-width: 380px; }
            .au-bars span { display: block; border-radius: 3px 3px 2px 2px; background: var(--accent); transform-origin: bottom; animation: au-grow .7s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--i) * 30ms); }
            .au-bars span.off { background: var(--raised); height: 3px !important; animation: none; }
            .au-bars span.ghost { background: var(--accent-soft); border: 1.5px dashed var(--accent); border-bottom: 0; animation: none; }
            @keyframes au-grow { from { transform: scaleY(0); } to { transform: scaleY(1); } }
            @media (prefers-reduced-motion: reduce) { .au-bars span { animation: none; } }

            /* ---------- área do formulário ---------- */
            .au-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
            .au-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 16px; }
            @media (min-width: 1024px) { .au-top { justify-content: flex-end; padding: 20px 28px; } }
            .au-top .brand { display: inline-flex; align-items: center; min-height: 48px; }
            .au-top .brand img { height: 34px; width: auto; display: block; }
            @media (min-width: 1024px) { .au-top .brand { display: none; } }
            .au-theme { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 10px; border: 0; background: transparent; color: var(--muted); cursor: pointer; }
            .au-theme:hover { background: var(--raised); color: var(--ink); }
            .au-theme .sun { display: none; }
            html.dark .au-theme .sun { display: block; }
            html.dark .au-theme .moon { display: none; }

            /* No celular o formulário fica na metade de baixo da tela (zona do polegar) */
            .au-body { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; padding: 8px 16px calc(24px + env(safe-area-inset-bottom)); }
            @media (min-height: 760px) and (max-width: 1023px) { .au-body { justify-content: center; } }
            @media (min-width: 1024px) { .au-body { justify-content: center; align-items: center; padding: 24px 48px 64px; } }
            .au-card { width: 100%; max-width: 440px; margin: 0 auto; }
            @media (min-width: 640px) { .au-card { background: var(--surface); border: 1px solid var(--line-soft); border-radius: 20px; padding: 32px; } }
            @media (min-width: 1024px) { .au-card { background: transparent; border: 0; padding: 0; } }

            /* ---------- componentes do formulário ---------- */
            .au-head h2 { font-size: 30px; font-weight: 600; }
            .au-head p { margin: 8px 0 0; color: var(--muted); font-size: 15px; }
            .au-form { display: grid; gap: 18px; margin-top: 28px; }
            .au-field { display: grid; gap: 6px; min-width: 0; }
            .au-field label, .au-label { font-size: 14px; font-weight: 600; color: var(--ink); }
            .au-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
            .au-input {
                width: 100%; min-height: 52px; background: var(--field); color: var(--ink);
                border: 1px solid var(--line); border-radius: 12px; padding: 0 16px;
                font: 400 16px/1.3 'Inter', sans-serif; /* 16px evita zoom no iOS */
                transition: border-color .15s, box-shadow .15s;
            }
            .au-input::placeholder { color: var(--faint); }
            .au-input:hover { border-color: var(--faint); }
            .au .au-input:focus, .au .au-input:focus-visible { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-soft); }
            .au-input[aria-invalid="true"] { border-color: var(--danger); }
            .au-pass { position: relative; }
            .au-pass .au-input { padding-right: 56px; }
            .au-pass button { position: absolute; right: 4px; top: 4px; width: 44px; height: 44px; display: grid; place-items: center; border: 0; border-radius: 10px; background: transparent; color: var(--muted); cursor: pointer; }
            .au-pass button:hover { color: var(--ink); background: var(--raised); }
            .au-pass .hide-ic { display: none; }
            .au-pass button[aria-pressed="true"] .show-ic { display: none; }
            .au-pass button[aria-pressed="true"] .hide-ic { display: block; }
            .au-grid2 { display: grid; gap: 18px; }
            @media (min-width: 480px) { .au-grid2 { grid-template-columns: 1fr 1fr; gap: 14px; } }
            .au-hint { font-size: 13px; color: var(--muted); margin: 0; }
            .au-check { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; font-size: 15px; color: var(--ink); cursor: pointer; }
            .au-check input { width: 20px; height: 20px; accent-color: var(--accent); margin: 0; cursor: pointer; }
            .au-link { display: inline-flex; align-items: center; min-height: 44px; color: var(--accent-text); font-weight: 600; font-size: 14px; text-decoration: underline; text-underline-offset: 3px; text-decoration-thickness: 1px; }
            .au-link:hover { text-decoration-thickness: 2px; }
            .au-submit {
                display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 56px;
                border: 0; border-radius: 14px; background: var(--accent); color: var(--accent-ink);
                font: 700 16px/1 'Inter', sans-serif; cursor: pointer; transition: filter .15s;
            }
            .au-submit:hover { filter: brightness(1.06); }
            .au-submit:disabled { opacity: .65; cursor: progress; }
            .au .au-submit:focus-visible { outline: 2px solid var(--ink); outline-offset: 3px; }
            .au-alt { margin: 0; text-align: center; font-size: 15px; color: var(--muted); }
            .au-alt a { margin-left: 4px; }
            .au-legal { margin: 20px 0 0; text-align: center; font-size: 13px; color: var(--muted); }
            .au-legal a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
            .au .au-error { font-size: 14px; color: var(--danger); margin: 0; padding: 0; list-style: none; }
            .au .au-status { font-size: 14px; font-weight: 500; color: var(--money); background: var(--accent-soft); padding: 12px 14px; border-radius: 10px; margin-top: 20px; }

            .au-sandbox { position: fixed; left: 0; right: 0; top: 0; z-index: 1000; background: #c2410c; color: #fff; text-align: center; font: 600 13px/1.4 'Inter', sans-serif; padding: 6px 12px; }
        </style>
    </head>
    <body style="margin:0">
        <div class="au">
            @if(config('app.env') !== 'production')
                <div class="au-sandbox" role="note">Ambiente sandbox — este não é o ambiente de produção (APP_ENV={{ config('app.env') }})</div>
            @endif

            {{-- Painel lateral (desktop) --}}
            <aside class="au-side" aria-label="Sobre o Horas PJ">
                <div>
                    <a href="{{ route('landing') }}" class="back">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                        Página inicial
                    </a>
                    <div style="margin-top: 40px">
                        <img src="{{ $logoUrl }}" alt="Horas PJ" width="137" height="44" style="height:44px;width:auto;display:block" decoding="async">
                    </div>
                    <h1>Suas horas viram <em>faturamento</em>, sem planilha.</h1>
                    <p class="lead">Para profissionais PJ e autônomos que querem controle real sobre horas e receita.</p>

                    <div class="au-bars" aria-hidden="true">
                        @foreach([78, 70, 86, 74, 60, 0, 0, 80, 82, 66, 90, 76, 'g', 'g'] as $i => $h)
                            @if($h === 'g')
                                <span class="ghost" style="height: 78%"></span>
                            @elseif($h === 0)
                                <span class="off"></span>
                            @else
                                <span style="height: {{ $h }}%; --i: {{ $i }}"></span>
                            @endif
                        @endforeach
                    </div>

                    <ul>
                        <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Cronômetro de horas com um toque</li>
                        <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Relatórios em PDF e Excel por empresa</li>
                        <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>7 dias grátis de Premium, sem cartão de crédito</li>
                        <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Verificação em duas etapas</li>
                    </ul>
                </div>
                <p class="copy">&copy; {{ date('Y') }} Horas PJ</p>
            </aside>

            {{-- Formulário --}}
            <div class="au-main">
                <div class="au-top" @if(config('app.env') !== 'production') style="margin-top: 30px" @endif>
                    <a href="{{ route('landing') }}" class="brand" aria-label="Horas PJ, página inicial">
                        <img src="{{ $logoUrl }}" alt="" width="106" height="34" decoding="async">
                    </a>
                    <button type="button" class="au-theme" onclick="auToggleTheme()" aria-label="Alternar tema claro ou escuro">
                        <svg class="sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                        <svg class="moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
                    </button>
                </div>

                <main class="au-body">
                    <div class="au-card">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        <script>
            function auToggleTheme() {
                var dark = document.documentElement.classList.toggle('dark');
                try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
            }
            // Botão "mostrar senha" (qualquer .au-pass)
            document.querySelectorAll('.au-pass button').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var input = btn.parentElement.querySelector('input');
                    var show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
                });
            });
        </script>
        @stack('scripts')
    </body>
</html>
