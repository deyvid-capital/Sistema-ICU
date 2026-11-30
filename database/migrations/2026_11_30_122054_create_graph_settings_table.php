<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Conexión de solo lectura con Microsoft Graph (una sola fila).
     * El secreto y la contraseña del certificado se cifran en la aplicación
     * (cast encrypted); el certificado se guarda cifrado en el disco privado.
     */
    public function up(): void
    {
        Schema::create('graph_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('activo')->default(false);
            $table->uuid('tenant_id')->nullable();
            $table->uuid('client_id')->nullable();
            $table->string('dominio', 150)->nullable();
            $table->string('modo_credencial', 20)->default('certificado');
            $table->string('certificado_ruta', 255)->nullable();
            $table->string('certificado_nombre', 255)->nullable();
            $table->string('certificado_huella', 64)->nullable();
            $table->timestamp('certificado_vence_en')->nullable();
            $table->text('certificado_password')->nullable();
            $table->text('client_secret')->nullable();
            $table->timestamp('ultima_prueba_en')->nullable();
            $table->boolean('ultima_prueba_ok')->nullable();
            $table->string('ultima_prueba_mensaje', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graph_settings');
    }
};
