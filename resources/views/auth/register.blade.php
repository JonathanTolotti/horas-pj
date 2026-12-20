<x-guest-layout title="Criar conta">
    <div class="au-head">
        <h2>Crie sua conta</h2>
        <p>Comece grátis, sem cartão de crédito.</p>
    </div>

    <form id="register-form" method="POST" action="{{ route('register') }}" class="au-form">
        @csrf

        <div class="au-field">
            <label for="name">Nome completo</label>
            <input id="name" class="au-input" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-input-error :messages="$errors->get('name')" class="au-error" id="name-error" />
        </div>

        <div class="au-grid2">
            <div class="au-field">
                <label for="phone">Telefone</label>
                <input id="phone" class="au-input" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel"
                       inputmode="tel" placeholder="(11) 99999-9999" maxlength="15"
                       @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                <x-input-error :messages="$errors->get('phone')" class="au-error" id="phone-error" />
            </div>

            <div class="au-field">
                <label for="tax_id">CPF ou CNPJ</label>
                <input id="tax_id" class="au-input" type="text" name="tax_id" value="{{ old('tax_id') }}" required
                       inputmode="numeric" placeholder="000.000.000-00" maxlength="18"
                       @error('tax_id') aria-invalid="true" aria-describedby="tax_id-error" @enderror>
                <x-input-error :messages="$errors->get('tax_id')" class="au-error" id="tax_id-error" />
            </div>
        </div>

        <div class="au-field">
            <label for="email">E-mail</label>
            <input id="email" class="au-input" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   inputmode="email" placeholder="seu@email.com"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-input-error :messages="$errors->get('email')" class="au-error" id="email-error" />
        </div>

        <div class="au-field">
            <label for="password">Senha</label>
            <div class="au-pass">
                <input id="password" class="au-input" type="password" name="password" required autocomplete="new-password"
                       aria-describedby="password-hint @error('password') password-error @enderror"
                       @error('password') aria-invalid="true" @enderror>
                <button type="button" aria-label="Mostrar senha" aria-pressed="false">
                    <svg class="show-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="hide-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a3 3 0 004.2 4.2M9.9 5.2A10 10 0 0112 5c6.5 0 10 7 10 7a17 17 0 01-3.2 4.1M6.1 6.1C3.5 7.9 2 12 2 12s3.5 7 10 7a9.8 9.8 0 005.1-1.4"/></svg>
                </button>
            </div>
            <p class="au-hint" id="password-hint">Use pelo menos 8 caracteres.</p>
            <x-input-error :messages="$errors->get('password')" class="au-error" id="password-error" />
        </div>

        <div class="au-field">
            <label for="password_confirmation">Confirmar senha</label>
            <div class="au-pass">
                <input id="password_confirmation" class="au-input" type="password" name="password_confirmation" required autocomplete="new-password"
                       @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
                <button type="button" aria-label="Mostrar senha" aria-pressed="false">
                    <svg class="show-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="hide-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a3 3 0 004.2 4.2M9.9 5.2A10 10 0 0112 5c6.5 0 10 7 10 7a17 17 0 01-3.2 4.1M6.1 6.1C3.5 7.9 2 12 2 12s3.5 7 10 7a9.8 9.8 0 005.1-1.4"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="au-error" id="password_confirmation-error" />
        </div>

        <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response-register">
        <x-input-error :messages="$errors->get('g-recaptcha-response')" class="au-error" />

        <p class="au-legal" style="margin: 0">
            Ao criar a conta, você concorda com os
            <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Termos de uso</a> e a
            <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Política de privacidade</a>.
        </p>

        <button type="submit" class="au-submit" id="register-submit">Criar conta grátis</button>

        <p class="au-alt">
            Já tem conta?<a href="{{ route('login') }}" class="au-link">Entrar</a>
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
        document.getElementById('phone')?.addEventListener('input', function(e) {
            let v = e.target.value.replace(/\D/g, '');
            if (v.length <= 11) {
                v = v.replace(/^(\d{2})(\d)/, '($1) $2').replace(/(\d{5})(\d)/, '$1-$2');
            }
            e.target.value = v;
        });

        document.getElementById('tax_id')?.addEventListener('input', function(e) {
            let v = e.target.value.replace(/\D/g, '').slice(0, 14);
            if (v.length <= 11) {
                // CPF: 000.000.000-00
                if      (v.length > 9) v = v.slice(0,3)+'.'+v.slice(3,6)+'.'+v.slice(6,9)+'-'+v.slice(9);
                else if (v.length > 6) v = v.slice(0,3)+'.'+v.slice(3,6)+'.'+v.slice(6);
                else if (v.length > 3) v = v.slice(0,3)+'.'+v.slice(3);
            } else {
                // CNPJ: 00.000.000/0000-00
                if      (v.length > 12) v = v.slice(0,2)+'.'+v.slice(2,5)+'.'+v.slice(5,8)+'/'+v.slice(8,12)+'-'+v.slice(12);
                else if (v.length > 8)  v = v.slice(0,2)+'.'+v.slice(2,5)+'.'+v.slice(5,8)+'/'+v.slice(8);
                else if (v.length > 5)  v = v.slice(0,2)+'.'+v.slice(2,5)+'.'+v.slice(5);
                else if (v.length > 2)  v = v.slice(0,2)+'.'+v.slice(2);
            }
            e.target.value = v;
        });

        (function () {
            const form = document.getElementById('register-form');
            const btn = document.getElementById('register-submit');
            form.addEventListener('submit', function(e) {
                btn.disabled = true;
                btn.textContent = 'Criando sua conta…';
                @if(config('services.recaptcha.site_key'))
                e.preventDefault();
                grecaptcha.ready(function() {
                    grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {action: 'register'}).then(function(token) {
                        document.getElementById('g-recaptcha-response-register').value = token;
                        form.submit();
                    });
                });
                @endif
            });
        })();
    </script>
    @endpush
</x-guest-layout>
