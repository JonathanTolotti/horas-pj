@extends('layouts.legal')

@section('title', 'Baixar o app')
@section('description', 'Baixe o aplicativo Horas PJ para Android.')
@section('plain', '1')

@section('content')
    <style>
        .download { display: inline-flex; align-items: center; justify-content: center; min-height: 56px; margin-top: 24px; padding: 0 28px; border-radius: 14px; background: var(--accent); color: #1d1505; font-weight: 700; text-decoration: none; }
        .download:hover { filter: brightness(1.06); }
        @media (max-width: 639px) { .download { display: flex; } }
        .notes { white-space: pre-line; }
        .hash { font-family: ui-monospace, Consolas, monospace; font-size: 14px; overflow-wrap: anywhere; }
    </style>

    @if($version)
        <p>Horas PJ para Android, versão {{ $version->apk_version }} ({{ number_format($version->apk_size / 1048576, 1, ',', '.') }} MB), publicada em {{ $version->apk_uploaded_at->format('d/m/Y') }}.</p>

        <a href="{{ route('app.download.android') }}" class="download">Baixar para Android</a>

        @if($version->release_notes)
            <h2>Novidades</h2>
            <p class="notes">{{ $version->release_notes }}</p>
        @endif

        <h2>Como instalar</h2>
        <ol>
            <li>Abra esta página no celular e toque em <strong>Baixar para Android</strong>.</li>
            <li>Abra o arquivo baixado.</li>
            <li>Se o Android pedir, permita que o navegador instale apps. Você pode desfazer essa permissão depois.</li>
            <li>Toque em <strong>Instalar</strong> ou <strong>Atualizar</strong>.</li>
        </ol>
        <p>Para atualizar, não desinstale o app: alterações ainda não sincronizadas seriam perdidas.</p>

        <h2>Conferir o arquivo</h2>
        <p>Baixe o app somente por esta página. O código SHA-256 do arquivo é:</p>
        <p class="hash">{{ $version->apk_sha256 }}</p>
    @else
        <p>O aplicativo ainda não está disponível para download. Enquanto isso, use o <a href="{{ route('landing') }}">Horas PJ pelo navegador</a>.</p>
    @endif
@endsection
