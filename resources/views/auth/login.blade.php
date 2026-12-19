<x-guest-layout title="Entrar">
    <div class="au-head">
        <h2>Bem-vindo de volta</h2>
        <p>Entre na sua conta para continuar.</p>
    </div>

    @if (session('status'))
        <div class="au-status" role="status">{{ session('status') }}</div>
    @endif

    <form id="login-form" method="POST" action="{{ route('login') }}" class="au-form">
        @csrf

        <div class="au-field">
            <label for="email">E-mail</label>
            <input id="email" class="au-input" type="email" name="email" value="{{ old('email') }}" required autofocus
                   autocomplete="username" inputmode="email" placeholder="seu@email.com"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-input-error :messages="$errors->get('email')" class="au-error" id="email-error" />
        </div>

        <div class="au-field">
            <div class="au-row">
                <label for="password">Senha</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="au-link">Esqueceu a senha?</a>
                @endif
            </div>
            <div class="au-pass">
                <input id="password" class="au-input" type="password" name="password" required autocomplete="current-password"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" aria-label="Mostrar senha" aria-pressed="false">
                    <svg class="show-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="hide-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a3 3 0 004.2 4.2M9.9 5.2A10 10 0 0112 5c6.5 0 10 7 10 7a17 17 0 01-3.2 4.1M6.1 6.1C3.5 7.9 2 12 2 12s3.5 7 10 7a9.8 9.8 0 005.1-1.4"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="au-error" id="password-error" />
        </div>

        <label class="au-check" for="remember_me">
            <input id="remember_me" type="checkbox" name="remember">
            Lembrar de mim
        </label>

        <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response-login">
        <x-input-error :messages="$errors->get('g-recaptcha-response')" class="au-error" />

        <button type="submit" class="au-submit" id="login-submit">Entrar</button>

        <p class="au-alt">
            Não tem conta?<a href="{{ route('register') }}" class="au-link">Criar conta grátis</a>
        </p>
    </form>

    @if(config('services.recaptcha.site_key'))
        <p class="au-legal">
            Protegido pelo reCAPTCHA:
            <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Privacidade</a> e
            <a href="https://policies.google.com/terms" target="_blank" rel="noopener noreferrer">Termos</a> do Google.
        </p>
    @endif

    @push('scripts')
    <script>
        @if(config('services.recaptcha.site_key'))
        document.getElementById('login-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const btn = document.getElementById('login-submit');
            btn.disabled = true;
            btn.textContent = 'Entrando…';
            grecaptcha.ready(function() {
                grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {action: 'login'}).then(function(token) {
                    document.getElementById('g-recaptcha-response-login').value = token;
                    form.submit();
                });
            });
        });
        @else
        document.getElementById('login-form').addEventListener('submit', function() {
            const btn = document.getElementById('login-submit');
            btn.disabled = true;
            btn.textContent = 'Entrando…';
        });
        @endif
    </script>
    @endpush
</x-guest-layout>
