@extends('layouts.admin')

@section('content')
    <div class="space-y-6">

        <!-- Header -->
        <div>
            <h1 class="text-2xl font-bold text-white">Versões do app</h1>
            <p class="text-sm text-gray-400 mt-1">O Android é distribuído por APK, pelo link público abaixo. Se preencher o link da loja, o app passa a usar a loja.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach($versions as $platform => $version)
                @php($label = \App\Models\AppVersion::PLATFORMS[$platform])
                @php($byApk = $platform === 'android' && ! $version->store_url)
                <form
                    class="app-version-form bg-gray-900 border border-gray-700 rounded-xl p-6 space-y-4"
                    data-url="{{ route('admin.app-versions.update', $platform) }}"
                    data-label="{{ $label }}"
                    data-min="{{ $version->min_version }}"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-white">{{ $label }}</h2>
                        <span class="text-xs text-gray-400">
                            {{ $version->exists ? 'Atualizado em ' . $version->updated_at->format('d/m/Y H:i') : 'Ainda não cadastrada' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="latest-{{ $platform }}" class="block text-sm text-gray-400 mb-1">Versão em produção</label>
                            <input id="latest-{{ $platform }}" name="latest_version" value="{{ $version->latest_version }}" placeholder="1.2.3" required @readonly($byApk)
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white text-sm">
                        </div>
                        <div>
                            <label for="min-{{ $platform }}" class="block text-sm text-gray-400 mb-1">Versão mínima</label>
                            <input id="min-{{ $platform }}" name="min_version" value="{{ $version->min_version }}" placeholder="1.0.0" required
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white text-sm">
                        </div>
                    </div>
                    <p class="text-xs text-gray-400">Quem estiver abaixo da versão mínima fica bloqueado até atualizar o app.</p>

                    <div>
                        <label for="store-{{ $platform }}" class="block text-sm text-gray-400 mb-1">Link da loja</label>
                        <input id="store-{{ $platform }}" name="store_url" type="url" value="{{ $version->store_url }}" placeholder="https://"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white text-sm">
                    </div>

                    <div>
                        <label for="notes-{{ $platform }}" class="block text-sm text-gray-400 mb-1">Novidades</label>
                        <textarea id="notes-{{ $platform }}" name="release_notes" rows="3" maxlength="2000"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white text-sm">{{ $version->release_notes }}</textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white text-sm font-medium rounded-lg transition-colors">
                            Salvar
                        </button>
                    </div>
                </form>
            @endforeach
        </div>

        <section class="bg-gray-900 border border-gray-700 rounded-xl p-6 space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-white">Versões em uso</h2>
                <p class="text-sm text-gray-400 mt-1">Usuários que abriram o app nos últimos {{ \App\Models\AppVersion::USAGE_DAYS }} dias, pela última versão usada em cada aparelho. Quem usa dois aparelhos pode aparecer em mais de uma versão.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach($versions as $platform => $version)
                    <div>
                        <h3 class="text-sm font-semibold text-gray-300 mb-2">{{ \App\Models\AppVersion::PLATFORMS[$platform] }}</h3>
                        @if($usage[$platform]->isEmpty())
                            <p class="text-sm text-gray-400">Nenhum uso registrado.</p>
                        @else
                            <table class="w-full text-sm">
                                <thead class="text-gray-400 text-xs">
                                    <tr>
                                        <th class="py-2 text-left">Versão</th>
                                        <th class="py-2 text-right">Usuários</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-700/50">
                                    @foreach($usage[$platform] as $row)
                                        <tr class="text-gray-300">
                                            <td class="py-2">
                                                {{ $row->app_version }}
                                                @if(\App\Models\AppVersion::isLower($row->app_version, $version->min_version))
                                                    <span class="text-xs px-1.5 py-0.5 rounded bg-red-500/20 text-red-300">Bloqueada</span>
                                                @endif
                                            </td>
                                            <td class="py-2 text-right">{{ $row->users }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        @php($android = $versions['android'])
        <form
            id="apk-form"
            class="bg-gray-900 border border-gray-700 rounded-xl p-6 space-y-4"
            data-publish-url="{{ route('admin.app-versions.apk.publish') }}"
        >
            <div>
                <h2 class="text-lg font-semibold text-white">Publicar APK do Android</h2>
                <p class="text-sm text-gray-400 mt-1">
                    @if($android->apk_path)
                        Atual: versão {{ $android->apk_version }} (versionCode {{ $android->apk_version_code }}), publicada em {{ $android->apk_uploaded_at->format('d/m/Y H:i') }}.
                    @else
                        Nenhum APK publicado.
                    @endif
                </p>
            </div>

            @if($android->apk_path)
                <div class="text-sm space-y-2">
                    <p class="text-gray-400">Link público: <a href="{{ route('app.download') }}" target="_blank" class="text-cyan-400">{{ route('app.download') }}</a></p>
                    <p class="text-xs text-gray-400" style="overflow-wrap: anywhere">Certificado (SHA-256): {{ $android->apk_cert_sha256 }}</p>
                </div>
            @endif

            <div class="text-sm space-y-2">
                <p class="text-gray-400">Coloque o APK de produção nesta pasta do servidor e recarregue a página. A versão é lida do próprio arquivo e deve ser maior que a atual.</p>
                <p class="bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white font-mono text-xs" style="overflow-wrap: anywhere">{{ \Illuminate\Support\Facades\Storage::path(\App\Services\ApkReleaseService::UPLOAD_DIR) }}</p>
                @forelse($pendingApks as $file)
                    <p class="text-white" style="overflow-wrap: anywhere">{{ $file['name'] }} ({{ number_format($file['size'] / 1048576, 1, ',', '.') }} MB), de {{ \Illuminate\Support\Carbon::createFromTimestamp($file['modified_at'], config('app.timezone'))->format('d/m/Y H:i') }}</p>
                @empty
                    <p class="text-yellow-300">Nenhum APK na pasta.</p>
                @endforelse
                @if(count($pendingApks) > 1)
                    <p class="text-yellow-300">Deixe só o arquivo que será publicado.</p>
                @endif
            </div>

            <div>
                <label for="apk-notes" class="block text-sm text-gray-400 mb-1">Novidades</label>
                <textarea id="apk-notes" rows="3" maxlength="2000"
                    class="w-full bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white text-sm"></textarea>
            </div>

            <div>
                <label for="apk-password" class="block text-sm text-gray-400 mb-1">Sua senha</label>
                <input id="apk-password" type="password" autocomplete="current-password" required
                    class="w-full bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-white text-sm">
            </div>

            <div class="flex items-center justify-between">
                <span id="apk-status" class="text-sm text-gray-400" role="status"></span>
                <button type="submit" @disabled(count($pendingApks) !== 1) class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white text-sm font-medium rounded-lg transition-colors disabled:opacity-50">
                    Validar e publicar
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.app-version-form').forEach(form => {
        form.addEventListener('submit', event => {
            event.preventDefault();
            const data = Object.fromEntries(new FormData(form));

            if (data.min_version === form.dataset.min) {
                saveAppVersion(form, data);
                return;
            }

            showAdminConfirm(
                `Usuários do ${form.dataset.label} com versão abaixo da ${data.min_version} só voltarão a usar o app depois de atualizar.`,
                () => saveAppVersion(form, data),
                { title: 'Alterar a versão mínima?' }
            );
        });
    });

    // Sem link da loja, a versão do Android vem do APK e não é editável
    const androidStore = document.getElementById('store-android');
    androidStore.addEventListener('input', () => {
        document.getElementById('latest-android').readOnly = !androidStore.value;
    });

    document.getElementById('apk-form').addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        const button = form.querySelector('button[type="submit"]');
        const status = document.getElementById('apk-status');
        const password = document.getElementById('apk-password');

        button.disabled = true;
        status.textContent = 'Validando o APK…';

        try {
            const response = await fetch(form.dataset.publishUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({
                    release_notes: document.getElementById('apk-notes').value,
                    password: password.value,
                }),
            });
            const result = await response.json().catch(() => ({}));

            if (!response.ok) {
                const errors = result.errors ? Object.values(result.errors).flat() : [];
                showToast(errors[0] ?? result.message ?? `Não foi possível publicar (erro ${response.status}).`, TOAST_TYPES.ERROR, 8000);
                button.disabled = false;
                return;
            }

            showToast(result.message, TOAST_TYPES.SUCCESS);
            setTimeout(() => location.reload(), 1200);
        } catch {
            showToast('Sem resposta do servidor. Recarregue a página para ver se o APK foi publicado.', TOAST_TYPES.ERROR, 8000);
            button.disabled = false;
        } finally {
            status.textContent = '';
            password.value = '';
        }
    });

    async function saveAppVersion(form, data) {
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;

        try {
            const response = await fetch(form.dataset.url, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify(data),
            });
            const result = await response.json();

            if (!response.ok) {
                const errors = result.errors ? Object.values(result.errors).flat() : [];
                showToast(errors[0] ?? 'Não foi possível salvar. Tente de novo.', TOAST_TYPES.ERROR);
                return;
            }

            form.dataset.min = data.min_version;
            showToast(result.message, TOAST_TYPES.SUCCESS);
        } catch {
            showToast('Não foi possível salvar. Verifique a conexão.', TOAST_TYPES.ERROR);
        } finally {
            button.disabled = false;
        }
    }
</script>
@endpush
