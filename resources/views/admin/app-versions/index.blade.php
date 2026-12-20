@extends('layouts.admin')

@section('content')
    <div class="space-y-6">

        <!-- Header -->
        <div>
            <h1 class="text-2xl font-bold text-white">Versões do app</h1>
            <p class="text-sm text-gray-400 mt-1">Só altere a versão em produção depois que ela estiver 100% liberada na loja.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach($versions as $platform => $version)
                @php($label = \App\Models\AppVersion::PLATFORMS[$platform])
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
                            <input id="latest-{{ $platform }}" name="latest_version" value="{{ $version->latest_version }}" placeholder="1.2.3" required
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
