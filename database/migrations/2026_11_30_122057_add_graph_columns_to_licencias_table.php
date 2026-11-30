<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datos que entrega Microsoft Graph (`subscribedSkus`). Las filas que ya
     * existen quedan con `origen = manual`.
     */
    public function up(): void
    {
        Schema::table('licencias', function (Blueprint $table) {
            $table->uuid('graph_sku_id')->nullable()->unique()->after('total_licencias');
            $table->string('sku_part_number', 100)->nullable()->unique()->after('graph_sku_id');
            $table->unsignedInteger('consumidas')->nullable()->after('sku_part_number');
            $table->unsignedInteger('suspendidas')->nullable()->after('consumidas');
            $table->unsignedInteger('en_advertencia')->nullable()->after('suspendidas');
            $table->unsignedInteger('bloqueadas')->nullable()->after('en_advertencia');
            $table->string('estado_graph', 20)->nullable()->after('bloqueadas');
            $table->string('aplica_a', 20)->nullable()->after('estado_graph');
            $table->json('planes_servicio')->nullable()->after('aplica_a');
            $table->string('origen', 10)->default('manual')->index()->after('planes_servicio');
            $table->boolean('nombre_editado')->default(false)->after('origen');
            $table->timestamp('last_seen_at')->nullable()->after('nombre_editado');
        });
    }

    public function down(): void
    {
        Schema::table('licencias', function (Blueprint $table) {
            $table->dropUnique(['graph_sku_id']);
            $table->dropUnique(['sku_part_number']);
            $table->dropIndex(['origen']);
            $table->dropColumn([
                'graph_sku_id',
                'sku_part_number',
                'consumidas',
                'suspendidas',
                'en_advertencia',
                'bloqueadas',
                'estado_graph',
                'aplica_a',
                'planes_servicio',
                'origen',
                'nombre_editado',
                'last_seen_at',
            ]);
        });
    }
};
