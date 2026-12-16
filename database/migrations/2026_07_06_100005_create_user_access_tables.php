<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('tipo', 50);
            $table->date('fecha');
            $table->foreignId('cargo_id')->nullable()->constrained('cargos', 'id_cargo')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['usuario_id', 'fecha']);
        });

        Schema::create('accesos_sharepoint', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('sitio_id')->constrained('sitios_sharepoint')->restrictOnDelete();
            $table->boolean('estado')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['usuario_id', 'sitio_id']);
        });

        // Catálogo de niveles de acceso a sistemas (Usuario, Administrador, Exchange Administrador…).
        Schema::create('niveles_acceso', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->timestamps();
        });

        Schema::create('accesos_sistemas', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('id_sistema')->constrained('sistemas', 'id_sistema')->restrictOnDelete();
            $table->string('usuario_sistema', 50)->nullable();
            $table->boolean('estado')->default(false);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Un acceso puede tener varios niveles (por ejemplo, varios roles en el tenant de Microsoft).
        Schema::create('acceso_sistema_nivel', function (Blueprint $table) {
            $table->foreignId('acceso_sistema_id')->constrained('accesos_sistemas')->cascadeOnDelete();
            $table->foreignId('nivel_acceso_id')->constrained('niveles_acceso')->restrictOnDelete();

            $table->primary(['acceso_sistema_id', 'nivel_acceso_id']);
        });

        Schema::create('accesos_daza', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('usuario_daza', 50)->nullable();
            $table->string('nivel_acceso', 50)->nullable();
            $table->foreignId('fondo_id')->constrained('fondos', 'id_fondo')->restrictOnDelete();
            $table->string('ambiente', 50)->nullable();
            $table->boolean('estado')->nullable();
            $table->date('fecha')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('software_excepciones', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('software_id')->constrained('softwares', 'id_software')->restrictOnDelete();
            $table->string('tipo_excepcion', 50)->nullable();
            $table->text('motivo');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            // Aviso a los administradores cuando la excepción llega a su fecha de fin.
            $table->timestamp('aviso_fin_enviado_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('accesos_wifi', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('usuario_red', 50);
            $table->string('nivel_acceso', 50);
            $table->boolean('estado');
            $table->date('fecha')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('usuario_fortitokens', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->unique()->constrained('users')->restrictOnDelete();
            $table->text('serial');
            $table->boolean('estado')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('licencias_usuarios', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('licencia_id')->constrained('licencias')->restrictOnDelete();
            $table->date('fecha')->nullable();
            $table->boolean('estado');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['usuario_id', 'licencia_id']);
        });

        Schema::create('software_usuarios', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('id_software')->constrained('softwares', 'id_software')->restrictOnDelete();
            $table->boolean('estado')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['usuario_id', 'id_software']);
        });

        Schema::create('cuentas_azure_ad', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('iniciales', 10)->nullable();
            $table->string('sincronizacion', 50)->nullable();
            $table->boolean('mfa')->nullable();
            $table->boolean('estado')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('accesos_unidades_compartidas', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('unidad_compartida', 100);
            $table->boolean('estado')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('accesos_virtuales', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('usuario_id')->constrained('users')->restrictOnDelete();
            // Opcional: hay accesos solo por VPN. El formulario exige al menos uno de los dos.
            $table->foreignId('virtual_id')->nullable()->constrained('virtuales')->restrictOnDelete();
            $table->foreignId('vpn_id')->nullable()->constrained('recursos_vpn')->restrictOnDelete();
            $table->boolean('estado')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['usuario_id', 'virtual_id', 'vpn_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accesos_virtuales');
        Schema::dropIfExists('accesos_unidades_compartidas');
        Schema::dropIfExists('cuentas_azure_ad');
        Schema::dropIfExists('software_usuarios');
        Schema::dropIfExists('licencias_usuarios');
        Schema::dropIfExists('usuario_fortitokens');
        Schema::dropIfExists('accesos_wifi');
        Schema::dropIfExists('software_excepciones');
        Schema::dropIfExists('accesos_daza');
        Schema::dropIfExists('acceso_sistema_nivel');
        Schema::dropIfExists('accesos_sistemas');
        Schema::dropIfExists('niveles_acceso');
        Schema::dropIfExists('accesos_sharepoint');
        Schema::dropIfExists('movimientos');
    }
};
