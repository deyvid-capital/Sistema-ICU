<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial de sincronizaciones con Microsoft Graph y los casos que el
     * administrador debe revisar. Nunca guarda tokens ni respuestas completas.
     */
    public function up(): void
    {
        Schema::create('graph_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20);
            $table->string('estado', 20)->default('en_curso')->index();
            $table->foreignUuid('disparada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('programada')->default(false);
            $table->timestamp('iniciada_en')->nullable();
            $table->timestamp('finalizada_en')->nullable();
            $table->unsignedInteger('duracion_segundos')->nullable();
            $table->boolean('catalogo_completo')->nullable();
            $table->boolean('usuarios_completos')->nullable();
            $table->json('contadores')->nullable();
            $table->string('error_codigo', 50)->nullable();
            $table->string('error_resumen', 500)->nullable();
            $table->string('request_id', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('graph_sync_incidencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graph_sync_run_id')->constrained('graph_sync_runs')->cascadeOnDelete();
            $table->string('gravedad', 10);
            $table->string('tipo', 30)->index();
            $table->string('identificador', 255)->nullable();
            $table->string('mensaje', 1000);
            $table->json('detalle')->nullable();
            $table->boolean('corrida_continuo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graph_sync_incidencias');
        Schema::dropIfExists('graph_sync_runs');
    }
};
