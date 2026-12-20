@php
    $logoUrl = asset('images/logo.png?v=' . filemtime(public_path('images/logo.png')));

    // Ciclo de exemplo para a faixa de dias do mockup (horas por dia; null = fim de semana)
    $sampleDays = [
        [1, 'seg', 8.5], [2, 'ter', 7.75], [3, 'qua', 9], [4, 'qui', 8], [5, 'sex', 6.5], [6, 'sáb', null], [7, 'dom', null],
        [8, 'seg', 8.25], [9, 'ter', 8.5], [10, 'qua', 7], [11, 'qui', 9.25], [12, 'sex', 8], [13, 'sáb', 2.5], [14, 'dom', null],
        [15, 'seg', 8], [16, 'ter', 8.75], [17, 'qua', 0, 'today'], [18, 'qui', 8.2, 'ghost'], [19, 'sex', 8.2, 'ghost'],
    ];
    $maxSample = 10;

    // Loja ou página do APK; nulo enquanto não houver app publicado (a LP não o anuncia)
    $appUrl = \App\Models\AppVersion::cached('android')['store_url'];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Controle suas horas como PJ com precisão. Cronômetro, relatórios em PDF, sobreaviso, notas fiscais e projeção do faturamento em um só lugar.">
    <meta name="theme-color" content="#141922" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#f3f5f8" media="(prefers-color-scheme: light)">
    <title>Horas PJ — Controle de Horas para Profissionais Autônomos</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : 1 }}">
    <link rel="preload" as="image" href="{{ $logoUrl }}" fetchpriority="high">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|bricolage-grotesque:500,600,700&display=swap" rel="stylesheet">

    {{-- Mesmo padrão do app: escuro por padrão, claro se o usuário escolheu --}}
    <script>
        try { if (localStorage.getItem('theme') !== 'light') document.documentElement.classList.add('dark'); }
        catch (e) { document.documentElement.classList.add('dark'); }
    </script>

    <style>
        :root {
            --bg: #f3f5f8; --surface: #ffffff; --raised: #eef1f5; --line: #dde2ea;
            --ink: #1a2130; --muted: #4f5969; --faint: #6b7484;
            --accent: #d49a26; --accent-text: #845800; --accent-ink: #241900; --accent-soft: rgba(212,154,38,.14);
            --money: #1b7049; --oncall: #5b67d1; --oncall-text: #3f4ab0; --oncall-soft: rgba(91,103,209,.10);
            --bar-empty: #e2e7ee; --weekend: rgba(26,33,48,.035);
            --nav: rgba(243,245,248,.86);
            color-scheme: light;
        }
        html.dark {
            --bg: #141922; --surface: #1b2130; --raised: #222a3b; --line: #2c3446;
            --ink: #e6eaf2; --muted: #a3acbe; --faint: #8590a5;
            --accent: #e0a93b; --accent-text: #ebbd60; --accent-ink: #1d1505; --accent-soft: rgba(224,169,59,.14);
            --money: #6cc59a; --oncall: #9aa6f2; --oncall-text: #b4bdf7; --oncall-soft: rgba(154,166,242,.13);
            --bar-empty: #252d3e; --weekend: rgba(255,255,255,.03);
            --nav: rgba(20,25,34,.86);
            color-scheme: dark;
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } *, *::before, *::after { animation: none !important; transition: none !important; } }
        body {
            margin: 0; background: var(--bg); color: var(--ink);
            font: 400 16px/1.6 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        img, svg { display: block; }
        a { color: inherit; }
        h1, h2, h3 { margin: 0; font-family: 'Bricolage Grotesque', 'Inter', sans-serif; letter-spacing: -0.02em; line-height: 1.12; }
        p { margin: 0; }
        .num { font-variant-numeric: tabular-nums; }
        .display { font-family: 'Bricolage Grotesque', 'Inter', sans-serif; font-variant-numeric: tabular-nums; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        :is(a, button):focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 8px; }
        [id] { scroll-margin-top: 84px; }

        .skip { position: absolute; left: 16px; top: -60px; z-index: 100; background: var(--accent); color: var(--accent-ink); padding: 12px 16px; border-radius: 10px; font-weight: 700; text-decoration: none; }
        .skip:focus { top: 12px; }

        .wrap { max-width: 1180px; margin: 0 auto; padding: 0 16px; }
        @media (min-width: 768px) { .wrap { padding: 0 32px; } }

        /* ---------- botões (alvos de toque ≥ 48px) ---------- */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 10px;
            min-height: 48px; padding: 0 22px; border-radius: 12px; border: 1px solid transparent;
            font: 700 15px/1 'Inter', sans-serif; text-decoration: none; cursor: pointer;
            transition: filter .15s, background-color .15s, border-color .15s;
        }
        .btn-accent { background: var(--accent); color: var(--accent-ink); }
        .btn-accent:hover { filter: brightness(1.06); }
        .btn-lg { min-height: 56px; padding: 0 28px; font-size: 16px; border-radius: 14px; }
        .btn-outline { background: transparent; color: var(--ink); border-color: var(--line); font-weight: 600; }
        .btn-outline:hover { background: var(--raised); }
        .btn-quiet { background: transparent; color: var(--muted); font-weight: 600; padding: 0 14px; }
        .btn-quiet:hover { color: var(--ink); background: var(--raised); }
        .link { color: var(--accent-text); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }

        /* ---------- navegação ---------- */
        .nav { position: sticky; top: 0; z-index: 50; background: var(--nav); border-bottom: 1px solid var(--line);
               backdrop-filter: saturate(1.4) blur(14px); -webkit-backdrop-filter: saturate(1.4) blur(14px); }
        .nav .wrap { display: flex; align-items: center; justify-content: space-between; gap: 12px; height: 68px; }
        .nav .brand { display: inline-flex; align-items: center; min-height: 48px; }
        .nav .brand img { height: 36px; width: auto; }
        .nav-links { display: none; gap: 4px; list-style: none; margin: 0; padding: 0; }
        @media (min-width: 1024px) { .nav-links { display: flex; } }
        .nav-links a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 14px; border-radius: 10px; color: var(--muted); text-decoration: none; font-size: 15px; font-weight: 500; }
        .nav-links a:hover { color: var(--ink); background: var(--raised); }
        .nav-actions { display: flex; align-items: center; gap: 6px; }
        .nav-actions .btn-register { display: none; }
        @media (min-width: 640px) { .nav-actions .btn-register { display: inline-flex; } }
        .theme-btn { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 10px; border: 0; background: transparent; color: var(--muted); cursor: pointer; }
        .theme-btn:hover { background: var(--raised); color: var(--ink); }
        .theme-btn .sun { display: none; }
        html.dark .theme-btn .sun { display: block; }
        html.dark .theme-btn .moon { display: none; }

        /* ---------- hero ---------- */
        .hero { padding: 48px 0 56px; }
        @media (min-width: 768px) { .hero { padding: 80px 0 88px; } }
        .hero-grid { display: grid; gap: 40px; align-items: center; }
        @media (min-width: 1024px) { .hero-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr); gap: 56px; } }
        .eyebrow { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 600; color: var(--accent-text); background: var(--accent-soft); padding: 6px 12px; border-radius: 999px; }
        .eyebrow i { width: 7px; height: 7px; border-radius: 50%; background: var(--accent); }
        .hero h1 { margin-top: 20px; font-weight: 600; font-size: clamp(36px, 6.4vw, 64px); max-width: 15ch; }
        .hero h1 em { font-style: normal; color: var(--accent-text); }
        .hero .lead { margin-top: 20px; font-size: 18px; color: var(--muted); max-width: 48ch; }
        .hero-ctas { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 32px; }
        .hero-note { margin-top: 16px; font-size: 14px; color: var(--muted); display: flex; flex-wrap: wrap; gap: 6px 18px; list-style: none; padding: 0; }
        .hero-note li { display: inline-flex; align-items: center; gap: 6px; }
        .hero-note svg { color: var(--money); flex-shrink: 0; }

        /* ---------- mockup (mesma linguagem do dashboard beta) ---------- */
        .mock { background: var(--surface); border: 1px solid var(--line); border-radius: 20px; padding: 20px; box-shadow: 0 30px 60px -30px rgba(0,0,0,.35); }
        @media (min-width: 640px) { .mock { padding: 24px; } }
        .tracker { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 20px; border-radius: 16px; background: var(--accent); color: var(--accent-ink); }
        .tracker .clock { font-size: clamp(32px, 5vw, 44px); font-weight: 600; line-height: 1; letter-spacing: -0.02em; }
        .tracker .state { display: flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 14px; font-weight: 500; }
        .tracker .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--accent-ink); animation: pulse 1.6s ease-in-out infinite; }
        .tracker .stop { display: inline-flex; align-items: center; gap: 8px; min-height: 48px; padding: 0 18px; border-radius: 12px; background: var(--accent-ink); color: var(--accent); font-weight: 700; font-size: 15px; flex-shrink: 0; }
        @keyframes pulse { 50% { opacity: .35; } }
        .mock-sum { margin-top: 22px; font-size: clamp(20px, 2.6vw, 25px); font-weight: 500; line-height: 1.25; }
        .mock-sum strong { font-weight: 700; }
        .mock-sub { margin-top: 6px; font-size: 14px; color: var(--muted); }
        .strip { margin: 22px 0 0; }
        .strip-grid { display: grid; grid-template-columns: repeat(19, minmax(0, 1fr)); gap: 3px; }
        @media (min-width: 640px) { .strip-grid { gap: 5px; } }
        .day { display: flex; flex-direction: column; gap: 6px; border-radius: 6px; padding: 4px 0 6px; }
        .day.weekend { background: var(--weekend); }
        .bar { height: 96px; display: flex; align-items: flex-end; justify-content: center; }
        @media (min-width: 768px) { .bar { height: 116px; } }
        .bar span { width: 100%; max-width: 20px; border-radius: 3px 3px 2px 2px; background: var(--accent); transform-origin: bottom; animation: grow .7s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--i) * 25ms); }
        .bar span.empty { height: 3px; background: var(--bar-empty); animation: none; }
        .bar span.ghost { border: 1.5px dashed var(--accent); border-bottom: 0; background: var(--accent-soft); animation: none; }
        .dnum { text-align: center; font-size: 11px; color: var(--faint); font-weight: 600; }
        .day.today .dnum b { background: var(--accent); color: var(--accent-ink); border-radius: 4px; padding: 0 3px; }
        @keyframes grow { from { transform: scaleY(0); } to { transform: scaleY(1); } }
        .legend { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 10px; font-size: 13px; color: var(--muted); }
        .legend span { display: inline-flex; align-items: center; gap: 6px; }
        .legend i { width: 12px; height: 8px; border-radius: 2px; background: var(--accent); }
        .legend i.g { background: var(--accent-soft); border: 1.5px dashed var(--accent); }
        .mock-split { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--line); display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 20px; }
        .mock-split div { display: grid; grid-template-columns: 10px minmax(0, 1fr); column-gap: 10px; }
        .mock-split i { width: 10px; height: 10px; border-radius: 3px; margin-top: 6px; grid-row: span 2; }
        .mock-split span { font-size: 13px; color: var(--muted); }
        .mock-split b { font-size: 19px; font-weight: 600; }

        /* ---------- números ---------- */
        .facts { border-block: 1px solid var(--line); background: var(--surface); }
        .facts ul { list-style: none; margin: 0; padding: 28px 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
        @media (min-width: 768px) { .facts ul { grid-template-columns: repeat(4, minmax(0, 1fr)); padding: 36px 0; } }
        .facts b { display: block; font-size: clamp(26px, 3.4vw, 34px); font-weight: 700; line-height: 1.1; }
        .facts span { font-size: 15px; color: var(--muted); }

        /* ---------- seções ---------- */
        .section { padding: 72px 0; }
        @media (min-width: 768px) { .section { padding: 104px 0; } }
        .section-head { max-width: 640px; }
        .section-head h2 { font-size: clamp(30px, 4.4vw, 46px); font-weight: 600; }
        .section-head p { margin-top: 14px; font-size: 18px; color: var(--muted); }
        .kicker { display: block; font-size: 14px; font-weight: 700; color: var(--accent-text); margin-bottom: 12px; letter-spacing: .02em; }

        .features { list-style: none; margin: 44px 0 0; padding: 0; display: grid; gap: 16px; }
        @media (min-width: 640px) { .features { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1024px) { .features { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .feature { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; padding: 24px; }
        .feature .ic { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 12px; background: var(--accent-soft); color: var(--accent-text); }
        .feature.oc .ic { background: var(--oncall-soft); color: var(--oncall-text); }
        .feature h3 { margin-top: 18px; font-size: 20px; font-weight: 600; letter-spacing: -0.01em; }
        .feature p { margin-top: 8px; color: var(--muted); font-size: 15px; }
        .feature .tag { display: inline-block; margin-left: 6px; vertical-align: middle; font: 600 12px/1 'Inter', sans-serif; letter-spacing: 0; color: var(--accent-text); background: var(--accent-soft); padding: 4px 8px; border-radius: 999px; }

        .steps { list-style: none; margin: 44px 0 0; padding: 0; display: grid; gap: 28px; counter-reset: s; }
        @media (min-width: 768px) { .steps { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 32px; } }
        .steps li { counter-increment: s; border-top: 2px solid var(--line); padding-top: 20px; }
        .steps li::before { content: counter(s, decimal-leading-zero); display: block; font: 700 15px/1 'Bricolage Grotesque', sans-serif; color: var(--accent-text); margin-bottom: 14px; }
        .steps h3 { font-size: 21px; font-weight: 600; }
        .steps p { margin-top: 8px; color: var(--muted); }
        .alt { background: var(--surface); border-block: 1px solid var(--line); }

        /* ---------- API ---------- */
        .api-grid { display: grid; gap: 40px; align-items: center; margin-top: 44px; }
        @media (min-width: 1024px) { .api-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr); gap: 56px; } }
        .checks { list-style: none; margin: 0; padding: 0; display: grid; gap: 20px; }
        .checks li { display: grid; grid-template-columns: 24px minmax(0, 1fr); gap: 14px; }
        .checks svg { color: var(--accent-text); margin-top: 3px; }
        .checks h3 { font: 600 17px/1.4 'Inter', sans-serif; letter-spacing: 0; }
        .checks p { margin-top: 4px; color: var(--muted); font-size: 15px; }
        .api-docs-btn { margin-top: 28px; }
        @media (max-width: 479px) { .api-docs-btn { width: 100%; } }
        .code { margin: 0; background: #10141c; color: #d7dce6; border: 1px solid #2c3446; border-radius: 16px; overflow: hidden; font: 400 13.5px/1.7 ui-monospace, 'Cascadia Code', Menlo, Consolas, monospace; }
        .code figcaption { padding: 12px 18px; border-bottom: 1px solid #2c3446; color: #a3acbe; font-family: 'Inter', sans-serif; font-size: 13px; }
        .code pre { margin: 0; padding: 18px; overflow-x: auto; }
        .code .c { color: #a3acbe; } .code .k { color: #ebbd60; } .code .s { color: #8fd6b1; } .code .p { color: #b4bdf7; }

        /* ---------- app ---------- */
        .app-grid { display: grid; gap: 48px; align-items: center; }
        @media (min-width: 900px) { .app-grid { grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); gap: 56px; } }
        .app-grid h2 { text-wrap: balance; }
        .app-grid .checks { margin-top: 32px; }
        .app-get { display: flex; flex-wrap: wrap; align-items: center; gap: 20px 28px; margin-top: 36px; }
        @media (max-width: 479px) { .app-get .btn { width: 100%; } }
        .app-qr { display: none; }
        @media (min-width: 900px) { .app-qr { display: flex; align-items: center; gap: 14px; } }
        .app-qr svg { width: 112px; height: 112px; border-radius: 10px; flex-shrink: 0; }
        .app-qr p { max-width: 20ch; font-size: 15px; color: var(--muted); }
        .phone { width: 100%; max-width: 310px; margin: 0 auto; padding: 10px; border-radius: 40px; background: var(--line); box-shadow: 0 30px 60px -30px rgba(0,0,0,.45); }
        .phone-screen { display: grid; gap: 20px; padding: 28px 16px 24px; border-radius: 31px; background: var(--bg); }
        .phone .tracker { padding: 16px; }
        .phone .tracker .clock { font-size: 32px; }
        .phone .tracker .stop { width: 48px; padding: 0; justify-content: center; }
        .phone .mock-sum { margin: 0; font-size: 20px; }
        .phone-sync { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); }
        .phone-sync svg { color: var(--accent-text); flex-shrink: 0; }
        .phone-list { border-top: 1px solid var(--line); font-size: 14px; }
        .phone-list div { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--line); }
        .phone-list span { color: var(--muted); }

        /* ---------- planos ---------- */
        .plans { display: grid; gap: 16px; margin-top: 44px; max-width: 860px; }
        @media (min-width: 768px) { .plans { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .plan { display: flex; flex-direction: column; background: var(--surface); border: 1px solid var(--line); border-radius: 18px; padding: 28px; }
        .plan.featured { border: 2px solid var(--accent); }
        .plan-name { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 15px; font-weight: 700; color: var(--muted); }
        .plan.featured .plan-name { color: var(--accent-text); }
        .plan-name small { font-size: 12px; font-weight: 700; color: var(--accent-ink); background: var(--accent); padding: 5px 10px; border-radius: 999px; }
        .price { margin-top: 14px; display: flex; align-items: baseline; gap: 6px; }
        .price b { font-size: 44px; font-weight: 700; line-height: 1; }
        .price span { color: var(--muted); }
        .plan .desc { margin-top: 10px; color: var(--muted); font-size: 15px; }
        .plan .fine { margin-top: 4px; color: var(--faint); font-size: 13px; }
        .plan ul { list-style: none; margin: 22px 0 26px; padding: 0; display: grid; gap: 10px; flex: 1; }
        .plan li { display: grid; grid-template-columns: 18px minmax(0, 1fr); gap: 10px; font-size: 15px; }
        .plan li svg { color: var(--money); margin-top: 4px; }
        .plan .btn { width: 100%; }

        /* ---------- CTA final ---------- */
        .cta { background: var(--accent); color: var(--accent-ink); border-radius: 24px; padding: 40px 24px; display: grid; gap: 24px; align-items: center; }
        @media (min-width: 768px) { .cta { grid-template-columns: minmax(0, 1fr) auto; padding: 56px; } }
        .cta h2 { font-size: clamp(28px, 4vw, 42px); font-weight: 600; }
        .cta p { margin-top: 10px; font-size: 17px; font-weight: 500; }
        .cta .btn { background: var(--accent-ink); color: var(--accent); }
        .cta .btn:hover { filter: brightness(1.25); }
        .cta a.inline { color: var(--accent-ink); font-weight: 700; text-underline-offset: 3px; }
        .cta :is(a, button):focus-visible { outline-color: var(--accent-ink); }

        /* ---------- rodapé ---------- */
        footer { border-top: 1px solid var(--line); padding: 32px 0; }
        footer .wrap { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
        footer img { height: 32px; width: auto; }
        footer p { font-size: 14px; color: var(--muted); }
        footer ul { list-style: none; margin: 0; padding: 0; display: flex; gap: 4px; flex-wrap: wrap; }
        footer ul a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 12px; border-radius: 10px; color: var(--muted); text-decoration: none; font-size: 15px; }
        footer ul a:hover { color: var(--ink); background: var(--raised); }

        /* ---------- zona do polegar: CTA fixo no celular ---------- */
        .thumb-bar {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 60; display: flex; gap: 8px;
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
            background: var(--nav); border-top: 1px solid var(--line);
            backdrop-filter: saturate(1.4) blur(14px); -webkit-backdrop-filter: saturate(1.4) blur(14px);
            transform: translateY(110%); transition: transform .25s ease;
        }
        .thumb-bar.show { transform: none; }
        .thumb-bar .btn { min-height: 52px; }
        .thumb-bar .btn-accent { flex: 1; }
        @media (min-width: 900px) { .thumb-bar { display: none; } }
        @media (max-width: 899px) { body { padding-bottom: calc(80px + env(safe-area-inset-bottom)); } }
    </style>
</head>
<body>
<a href="#conteudo" class="skip">Pular para o conteúdo</a>

<header class="nav">
    <div class="wrap">
        <a href="{{ route('landing') }}" class="brand" aria-label="Horas PJ, página inicial">
            <img src="{{ $logoUrl }}" alt="" width="112" height="36" fetchpriority="high" decoding="async">
        </a>
        <nav aria-label="Seções da página">
            <ul class="nav-links">
                <li><a href="#funcionalidades">Funcionalidades</a></li>
                <li><a href="#como-funciona">Como funciona</a></li>
                @if($appUrl)
                    <li><a href="#app">App</a></li>
                @endif
                <li><a href="#api">API</a></li>
                <li><a href="#planos">Planos</a></li>
            </ul>
        </nav>
        <div class="nav-actions">
            <button type="button" class="theme-btn" onclick="toggleTheme()" aria-label="Alternar tema claro ou escuro">
                <svg class="sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
            </button>
            <a href="{{ route('login') }}" class="btn btn-quiet">Entrar</a>
            <a href="{{ route('register') }}" class="btn btn-accent btn-register">Começar grátis</a>
        </div>
    </div>
</header>

<main id="conteudo">

    {{-- HERO --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="wrap hero-grid">
            <div>
                <span class="eyebrow"><i aria-hidden="true"></i>Para profissionais PJ e autônomos</span>
                <h1 id="hero-title">Suas horas viram <em>faturamento</em>, sem planilha.</h1>
                <p class="lead">
                    Aperte o cronômetro, trabalhe e pare. O Horas PJ calcula quanto você já faturou no ciclo,
                    projeta o fechamento do mês e gera o relatório pronto para a nota fiscal.
                </p>
                <div class="hero-ctas" id="hero-ctas">
                    <a href="{{ route('register') }}" class="btn btn-accent btn-lg">
                        Criar conta gratuita
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-outline btn-lg">Já tenho conta</a>
                </div>
                <ul class="hero-note">
                    <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Sem cartão de crédito</li>
                    <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Configuração em 1 minuto</li>
                    <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>7 dias de Premium grátis</li>
                    @if($appUrl)
                        <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg><a href="#app" class="link">App para Android</a></li>
                    @endif
                </ul>
            </div>

            {{-- Prévia do painel (dados ilustrativos) --}}
            <figure class="mock" aria-label="Prévia do painel com dados ilustrativos" style="margin:0">
                <div class="tracker">
                    <div>
                        <div class="clock display" id="demo-clock" aria-hidden="true">02:14:37</div>
                        <div class="state"><span class="dot" aria-hidden="true"></span>Cronômetro rodando · Projeto Alpha</div>
                    </div>
                    <span class="stop" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><rect x="5" y="5" width="14" height="14" rx="2"/></svg>
                        Parar
                    </span>
                </div>

                <p class="mock-sum display">Neste ciclo você registrou <strong>115:15</strong> horas, que somam <strong>R$ 13.830,00</strong>.</p>
                <p class="mock-sub">14 dias com lançamento. Faltam 2 dias úteis para fechar o ciclo.</p>

                <div class="strip" aria-hidden="true">
                    <div class="strip-grid">
                        @foreach($sampleDays as $i => $d)
                            @php [$num, $wd, $h] = $d; $flag = $d[3] ?? null; @endphp
                            <div class="day {{ $h === null ? 'weekend' : '' }} {{ $flag === 'today' ? 'today' : '' }}">
                                <div class="bar">
                                    @if($flag === 'ghost')
                                        <span class="ghost" style="height: {{ round($h / $maxSample * 100) }}%"></span>
                                    @elseif($h)
                                        <span style="height: {{ round($h / $maxSample * 100) }}%; --i: {{ $i }}"></span>
                                    @else
                                        <span class="empty"></span>
                                    @endif
                                </div>
                                <div class="dnum"><b>{{ $num }}</b></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="legend">
                        <span><i></i>Horas trabalhadas</span>
                        <span><i class="g"></i>Projeção dos dias restantes</span>
                    </div>
                </div>

                <div class="mock-split">
                    <div><i style="background: var(--accent)" aria-hidden="true"></i><span>Cliente Alpha</span><b class="display">R$ 9.420,00</b></div>
                    <div><i style="background: var(--money)" aria-hidden="true"></i><span>Cliente Beta</span><b class="display">R$ 4.410,00</b></div>
                </div>
                <figcaption class="sr-only">
                    Exemplo do painel: cronômetro em andamento, 115 horas e 15 minutos registradas no ciclo,
                    somando R$ 13.830,00, divididos entre dois clientes.
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- NÚMEROS --}}
    <section class="facts" aria-label="Destaques">
        <div class="wrap">
            <ul>
                <li><b class="display">R$ 0</b><span>para começar a usar</span></li>
                <li><b class="display">1 min</b><span>para configurar</span></li>
                <li><b class="display">+12</b><span>tipos de relatório</span></li>
                <li><b class="display">hh:mm</b><span>precisão ao segundo</span></li>
            </ul>
        </div>
    </section>

    {{-- FUNCIONALIDADES --}}
    <section class="section" id="funcionalidades" aria-labelledby="feat-title">
        <div class="wrap">
            <div class="section-head">
                <span class="kicker">Funcionalidades</span>
                <h2 id="feat-title">Tudo o que um PJ precisa para fechar o mês com tranquilidade.</h2>
                <p>Do primeiro minuto trabalhado até a nota fiscal emitida, em um só lugar.</p>
            </div>

            <ul class="features">
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/></svg></div>
                    <h3>Cronômetro de um toque</h3>
                    <p>Inicie e pare quando terminar. O lançamento é salvo com as horas calculadas ao segundo, inclusive se você fechar o navegador.</p>
                </li>
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 20h18M6 16v-5M11 16V6M16 16v-8M21 16v-3"/></svg></div>
                    <h3>Projeção do ciclo</h3>
                    <p>Veja quanto já faturou e quanto o mês deve fechar mantendo sua média diária. Sem surpresas no fim do ciclo.</p>
                </li>
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg></div>
                    <h3>Relatórios em PDF e Excel</h3>
                    <p>Relatórios mensais, anuais e por empresa, prontos para enviar ao cliente ou ao contador.</p>
                </li>
                <li class="feature oc">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0"/></svg></div>
                    <h3>Sobreaviso calculado</h3>
                    <p>Cadastre períodos com valor/hora próprio. As horas efetivamente trabalhadas são descontadas automaticamente.</p>
                </li>
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 21V5a2 2 0 012-2h8a2 2 0 012 2v16M16 9h2a2 2 0 012 2v10M2 21h20M8 7h4M8 11h4M8 15h4"/></svg></div>
                    <h3>Vários clientes e CNPJs</h3>
                    <p>Divida projetos por empresa e veja exatamente quanto faturar para cada CNPJ no ciclo.</p>
                </li>
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 14l2 2 4-4"/><path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/></svg></div>
                    <h3>Notas fiscais e limite anual</h3>
                    <p>Envie os XMLs das notas, vincule às faturas e acompanhe o faturamento anual frente ao limite do MEI ou Simples.</p>
                </li>
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg></div>
                    <h3>Importação de planilha</h3>
                    <p>Já controla em planilha? Importe seus lançamentos via CSV com pré-visualização antes de confirmar.</p>
                </li>
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0114 0M17 11a3 3 0 100-6M22 21a6 6 0 00-4-5.6"/></svg></div>
                    <h3>Modo supervisor</h3>
                    <p>Dê acesso de leitura ao seu gestor ou contador, com permissões e prazo de validade definidos por você.</p>
                </li>
                <li class="feature">
                    <div class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/></svg></div>
                    <h3>API REST</h3>
                    <p>Integre com suas automações e scripts. <a href="{{ route('api-docs') }}" class="link">Ver a documentação da API</a></p>
                </li>
            </ul>
        </div>
    </section>

    {{-- COMO FUNCIONA --}}
    <section class="section alt" id="como-funciona" aria-labelledby="how-title">
        <div class="wrap">
            <div class="section-head">
                <span class="kicker">Como funciona</span>
                <h2 id="how-title">Três passos, e o mês se organiza sozinho.</h2>
            </div>
            <ol class="steps">
                <li>
                    <h3>Configure</h3>
                    <p>Informe seu valor/hora, seus projetos e as empresas para quem você fatura. Leva menos de um minuto.</p>
                </li>
                <li>
                    <h3>Lance suas horas</h3>
                    <p>Use o cronômetro ou registre manualmente. Cada lançamento já mostra quanto vale em reais.</p>
                </li>
                <li>
                    <h3>Feche e fature</h3>
                    <p>No fim do ciclo, gere o relatório por empresa e emita a nota fiscal com o valor exato.</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- APLICATIVO --}}
    @if($appUrl)
        <section class="section" id="app" aria-labelledby="app-title">
            <div class="wrap app-grid">
                <div>
                    <div class="section-head">
                        <span class="kicker">Aplicativo para Android</span>
                        <h2 id="app-title">Leve o cronômetro no bolso.</h2>
                        <p>Registre suas horas pelo celular e acompanhe o ciclo com a mesma conta que você usa no site.</p>
                    </div>
                    <ul class="checks">
                        <li>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            <div><h3>Cronômetro em qualquer tela</h3><p>Inicie no computador e pare no celular, ou o contrário.</p></div>
                        </li>
                        <li>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            <div><h3>Funciona sem internet</h3><p>Lance horas e use o cronômetro offline. O app sincroniza quando a conexão voltar.</p></div>
                        </li>
                        <li>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            <div><h3>Seu ciclo sempre à mão</h3><p>Horas, valores e divisão por cliente, como no painel do site.</p></div>
                        </li>
                    </ul>
                    <div class="app-get">
                        <a href="{{ $appUrl }}" class="btn btn-accent btn-lg">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                            Baixar para Android
                        </a>
                        <div class="app-qr">
                            {!! \App\Support\QrCode::svg($appUrl) !!}
                            <p>No computador? Aponte a câmera do celular para o código.</p>
                        </div>
                    </div>
                </div>

                {{-- Prévia do app (dados ilustrativos) --}}
                <div class="phone" aria-hidden="true">
                    <div class="phone-screen">
                        <div class="tracker">
                            <div>
                                <div class="clock display">00:47:12</div>
                                <div class="state"><span class="dot"></span>Projeto Alpha</div>
                            </div>
                            <span class="stop"><svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><rect x="5" y="5" width="14" height="14" rx="2"/></svg></span>
                        </div>
                        <p class="mock-sum display">Neste ciclo você registrou <strong>115:15</strong> horas, que somam <strong>R$ 13.830,00</strong>.</p>
                        <div class="phone-sync">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 11a8 8 0 00-14.5-4L3 9.500M3 4v5.500h5.500M4 13a8 8 0 0014.500 4l2.500-2.500M21 20v-5.500h-5.500"/></svg>
                            1 lançamento aguardando conexão
                        </div>
                        <div class="phone-list num">
                            <div><b>08:45</b><span>ter, 16 · Cliente Alpha</span></div>
                            <div><b>08:00</b><span>seg, 15 · Cliente Beta</span></div>
                            <div><b>02:30</b><span>sáb, 13 · Cliente Alpha</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- API (o fundo alterna conforme a seção do app aparece ou não) --}}
    <section class="section{{ $appUrl ? ' alt' : '' }}" id="api" aria-labelledby="api-title">
        <div class="wrap">
            <div class="section-head">
                <span class="kicker">Para desenvolvedores</span>
                <h2 id="api-title">Uma API REST aberta para tudo o que existe no app.</h2>
                <p>Autenticação por token, permissões por recurso e documentação com exemplos prontos.</p>
            </div>

            <div class="api-grid">
                <div>
                <ul class="checks">
                    <li>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                        <div><h3>Tokens de acesso pessoal</h3><p>Gere nas configurações e revogue quando quiser, sem afetar o restante da conta.</p></div>
                    </li>
                    <li>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                        <div><h3>Permissões granulares</h3><p>Defina o que cada token pode ler ou alterar: lançamentos, projetos, cronômetro, sobreaviso.</p></div>
                    </li>
                    <li>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                        <div><h3>Documentação com exemplos</h3><p>Requisições e respostas de cada endpoint, com códigos de erro e exemplos em cURL.</p></div>
                    </li>
                </ul>
                <a href="{{ route('api-docs') }}" class="btn btn-outline api-docs-btn">
                    Ver documentação completa
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                </div>

                <figure class="code">
                    <figcaption>Exemplo: listar os lançamentos do mês</figcaption>
<pre><code><span class="c"># Requisição</span>
<span class="k">curl</span> "https://app.horaspj.com.br/api/v1/time-entries?month=2026-11" \
  -H <span class="s">"Authorization: Bearer SEU_TOKEN"</span>

<span class="c"># Resposta</span>
{
  <span class="p">"data"</span>: [
    { <span class="p">"id"</span>: 1, <span class="p">"date"</span>: <span class="s">"2026-11-03"</span>, <span class="p">"hours"</span>: 8.5,
      <span class="p">"project"</span>: <span class="s">"Projeto Alpha"</span> }
  ],
  <span class="p">"meta"</span>: { <span class="p">"total"</span>: 22 }
}</code></pre>
                </figure>
            </div>
        </div>
    </section>

    {{-- PLANOS --}}
    <section class="section{{ $appUrl ? '' : ' alt' }}" id="planos" aria-labelledby="plans-title">
        <div class="wrap">
            <div class="section-head">
                <span class="kicker">Planos</span>
                <h2 id="plans-title">Comece grátis. Evolua quando precisar.</h2>
            </div>

            <div class="plans">
                <article class="plan" aria-labelledby="plan-free">
                    <h3 class="plan-name" id="plan-free">Gratuito</h3>
                    <p class="price"><b class="display">R$ 0</b><span>/mês</span></p>
                    <p class="desc">Para quem está começando.</p>
                    <ul>
                        @foreach(['Lançamentos ilimitados', 'Cronômetro de horas', '1 projeto e 1 empresa', 'Painel com resumo do ciclo', 'Cálculo financeiro mensal'] as $feature)
                            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-outline btn-lg">Começar grátis</a>
                </article>

                <article class="plan featured" aria-labelledby="plan-premium">
                    <h3 class="plan-name" id="plan-premium">Premium <small>Mais popular</small></h3>
                    <p class="price"><span>a partir de</span><b class="display">R$ 9,90</b><span>/mês</span></p>
                    <p class="desc">Para quem trabalha a sério como PJ.</p>
                    <p class="fine">O valor varia conforme o período escolhido.</p>
                    <ul>
                        @foreach(['Tudo do plano Gratuito', 'Projetos e empresas ilimitados', 'Relatórios em PDF e Excel', 'Notas fiscais e limite anual', 'Controle de sobreaviso', 'Projeção e gráficos', 'Importação via CSV', 'Modo supervisor'] as $feature)
                            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-accent btn-lg">Testar 7 dias grátis</a>
                </article>
            </div>
        </div>
    </section>

    {{-- CTA FINAL --}}
    <section class="section" aria-labelledby="cta-title">
        <div class="wrap">
            <div class="cta">
                <div>
                    <h2 id="cta-title">Pronto para saber quanto vale o seu mês?</h2>
                    <p>Crie sua conta agora. É grátis e não pede cartão. Já tem conta? <a href="{{ route('login') }}" class="inline">Entrar</a></p>
                </div>
                <a href="{{ route('register') }}" class="btn btn-lg">
                    Criar minha conta
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <img src="{{ $logoUrl }}" alt="Horas PJ" width="100" height="32" loading="lazy" decoding="async">
        <p>© {{ date('Y') }} Horas PJ. Todos os direitos reservados.</p>
        <nav aria-label="Rodapé">
            <ul>
                <li><a href="{{ route('api-docs') }}">API</a></li>
                @if($appUrl)
                    <li><a href="{{ $appUrl }}">Baixar o app</a></li>
                @endif
                <li><a href="{{ route('legal.privacy') }}">Privacidade</a></li>
                <li><a href="{{ route('legal.terms') }}">Termos de uso</a></li>
                <li><a href="{{ route('login') }}">Entrar</a></li>
                <li><a href="{{ route('register') }}">Cadastrar</a></li>
            </ul>
        </nav>
    </div>
</footer>

{{-- Zona do polegar: aparece no celular quando os botões do topo saem da tela --}}
<div class="thumb-bar" id="thumb-bar" aria-hidden="true" inert>
    <a href="{{ route('login') }}" class="btn btn-outline">Entrar</a>
    <a href="{{ route('register') }}" class="btn btn-accent">Começar grátis</a>
</div>

<script>
    function toggleTheme() {
        var dark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
    }

    (function () {
        // Barra fixa inferior só quando os CTAs do hero não estão visíveis
        var bar = document.getElementById('thumb-bar');
        var ctas = document.getElementById('hero-ctas');
        if (bar && ctas && 'IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                var hidden = !entries[0].isIntersecting;
                bar.classList.toggle('show', hidden);
                bar.toggleAttribute('inert', !hidden);
                bar.setAttribute('aria-hidden', hidden ? 'false' : 'true');
            }).observe(ctas);
        }

        // Cronômetro ilustrativo do mockup
        var clock = document.getElementById('demo-clock');
        if (clock && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var s = 2 * 3600 + 14 * 60 + 37;
            setInterval(function () {
                s++;
                var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
                clock.textContent = [h, m, x].map(function (n) { return String(n).padStart(2, '0'); }).join(':');
            }, 1000);
        }
    })();
</script>
</body>
</html>
