<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAppVersionRequest;
use App\Models\AppVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AdminAppVersionController extends Controller
{
    public function index(): View
    {
        return view('admin.app-versions.index', [
            'versions' => collect(AppVersion::PLATFORMS)
                ->map(fn (string $label, string $platform) => AppVersion::forPlatform($platform)),
        ]);
    }

    public function update(UpdateAppVersionRequest $request, string $platform): JsonResponse
    {
        AppVersion::forPlatform($platform)->fill($request->validated())->save();

        return response()->json([
            'success' => true,
            'message' => 'Versão do '.AppVersion::PLATFORMS[$platform].' atualizada.',
        ]);
    }
}
