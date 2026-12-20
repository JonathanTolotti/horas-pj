<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identificador gerado no aparelho: permite reenviar a mesma criação sem duplicar.
     */
    public function up(): void
    {
        foreach (['time_entries', 'on_call_periods'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->uuid('client_uuid')->nullable();
                // client_uuid primeiro: no MySQL, um índice iniciado por user_id passaria a
                // atender a chave estrangeira e não poderia ser removido no rollback.
                $table->unique(['client_uuid', 'user_id']);
            });
        }

        Schema::table('active_trackings', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['time_entries', 'on_call_periods'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['client_uuid', 'user_id']);
                $table->dropColumn('client_uuid');
            });
        }

        Schema::table('active_trackings', function (Blueprint $table) {
            $table->dropColumn('client_uuid');
        });
    }
};
