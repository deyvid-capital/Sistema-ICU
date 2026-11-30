<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Las asignaciones que ya existen quedan con `origen = manual`: la
     * sincronización nunca las apaga.
     */
    public function up(): void
    {
        Schema::table('licencias_usuarios', function (Blueprint $table) {
            $table->string('origen', 10)->default('manual')->index()->after('estado');
            $table->json('planes_deshabilitados')->nullable()->after('origen');
            $table->timestamp('last_seen_at')->nullable()->after('planes_deshabilitados');
        });
    }

    public function down(): void
    {
        Schema::table('licencias_usuarios', function (Blueprint $table) {
            $table->dropIndex(['origen']);
            $table->dropColumn(['origen', 'planes_deshabilitados', 'last_seen_at']);
        });
    }
};
