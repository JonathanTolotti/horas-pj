<?php

namespace App\Http\Controllers;

use App\Models\AppVersion;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Link público para baixar o app no celular.
 */
class AppDownloadController extends Controller
{
    public function show(): View
    {
        $version = AppVersion::forPlatform('android');

        return view('app-download', ['version' => $version->apk_path ? $version : null]);
    }

    public function android(): BinaryFileResponse
    {
        $version = AppVersion::forPlatform('android');

        abort_unless($version->apk_path && Storage::exists($version->apk_path), 404);

        return response()->download(
            Storage::path($version->apk_path),
            "horas-pj-{$version->apk_version}.apk",
            [
                'Content-Type' => 'application/vnd.android.package-archive',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-cache', // o endereço é sempre o mesmo, o arquivo muda
            ]
        )->setEtag($version->apk_sha256);
    }
}
