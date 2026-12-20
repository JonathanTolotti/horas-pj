<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * APK distribuído pelo próprio site enquanto o app não está na loja.
     */
    public function up(): void
    {
        Schema::table('app_versions', function (Blueprint $table) {
            $table->string('apk_path')->nullable();
            $table->string('apk_version', 20)->nullable();
            $table->unsignedBigInteger('apk_version_code')->nullable();
            $table->unsignedBigInteger('apk_size')->nullable();
            $table->char('apk_sha256', 64)->nullable();
            $table->char('apk_cert_sha256', 64)->nullable();
            $table->timestamp('apk_uploaded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('app_versions', function (Blueprint $table) {
            $table->dropColumn([
                'apk_path', 'apk_version', 'apk_version_code', 'apk_size',
                'apk_sha256', 'apk_cert_sha256', 'apk_uploaded_at',
            ]);
        });
    }
};
