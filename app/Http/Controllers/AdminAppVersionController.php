<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidApkException;
use App\Http\Requests\PublishApkRequest;
use App\Http\Requests\UpdateAppVersionRequest;
use App\Http\Requests\UploadApkRequest;
use App\Models\AppVersion;
use App\Services\ApkReleaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AdminAppVersionController extends Controller
{
    public function index(): View
    {
        return view('admin.app-versions.index', [
            'versions' => collect(AppVersion::PLATFORMS)
                ->map(fn (string $label, string $platform) => AppVersion::forPlatform($platform)),
            'usage' => collect(AppVersion::PLATFORMS)
                ->map(fn (string $label, string $platform) => AppVersion::inUse($platform)),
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

    /**
     * Recebe uma parte do APK.
     */
    public function uploadApk(UploadApkRequest $request, ApkReleaseService $releases): JsonResponse
    {
        try {
            $received = $releases->append(
                $request->user()->id,
                $request->validated('upload_id'),
                $request->integer('offset'),
                $request->file('chunk'),
            );
        } catch (InvalidApkException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['received' => $received]);
    }

    /**
     * Valida o APK já enviado e o publica.
     */
    public function publishApk(PublishApkRequest $request, ApkReleaseService $releases): JsonResponse
    {
        try {
            $version = $releases->publish(
                $request->user()->id,
                $request->validated('upload_id'),
                $request->validated('release_notes'),
            );
        } catch (InvalidApkException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Versão {$version->apk_version} publicada.",
        ]);
    }
}
