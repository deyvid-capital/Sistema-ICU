<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Vínculo informativo con la cuenta de Microsoft 365. No reemplaza el
     * nombre, el correo ni el acceso al panel de la ficha de ICU.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('graph_user_id')->nullable()->unique()->after('requiere_2fa');
            $table->string('graph_upn', 150)->nullable()->after('graph_user_id');
            $table->boolean('graph_cuenta_activa')->nullable()->after('graph_upn');
            $table->timestamp('graph_sincronizado_at')->nullable()->after('graph_cuenta_activa');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['graph_user_id']);
            $table->dropColumn(['graph_user_id', 'graph_upn', 'graph_cuenta_activa', 'graph_sincronizado_at']);
        });
    }
};
