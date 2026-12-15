<?php

namespace Database\Seeders;

use App\Enums\DominioActividad;
use App\Enums\EstadoAprobacionExcepcion;
use App\Enums\EstadoCargador;
use App\Enums\EstadoEquipo;
use App\Enums\EventoSeguridad;
use App\Enums\PermisoDocumentoCompartido;
use App\Models\AccesoDaza;
use App\Models\AccesoInternet;
use App\Models\AccesoSharepoint;
use App\Models\AccesoSistema;
use App\Models\AccesoVirtual;
use App\Models\AccUdCompartida;
use App\Models\Area;
use App\Models\AsigCargadorCel;
use App\Models\AsigCelular;
use App\Models\AsignacionCargador;
use App\Models\AsignacionEquipo;
use App\Models\AzureAd;
use App\Models\Cargador;
use App\Models\CargadorCel;
use App\Models\Cargo;
use App\Models\CategoriaSoftware;
use App\Models\Celular;
use App\Models\EntregaCelular;
use App\Models\EntregaEquipo;
use App\Models\Equipo;
use App\Models\Fondo;
use App\Models\Licencia;
use App\Models\LicenciaUsuario;
use App\Models\MailSetting;
use App\Models\MantenimientoEquipo;
use App\Models\MemoriaRam;
use App\Models\Microprocesador;
use App\Models\ModeloLaptop;
use App\Models\Movimiento;
use App\Models\NivelAcceso;
use App\Models\NotaRecepcionEquipo;
use App\Models\NotaSalidaEquipo;
use App\Models\PersonalExternoSoporteTecnico;
use App\Models\RecepcionCelular;
use App\Models\RecepcionEquipo;
use App\Models\ReciboEquipo;
use App\Models\RecursoVpn;
use App\Models\Sistema;
use App\Models\SitioSharepoint;
use App\Models\Software;
use App\Models\SoftwareCargo;
use App\Models\SoftwareExc;
use App\Models\SoftwareUsuario;
use App\Models\TarjetaVideo;
use App\Models\User;
use App\Models\UsuarioExterno;
use App\Models\Virtual;
use App\Services\Formularios\FormularioEquipoNumeroGenerator;
use App\Services\Movimientos\ProcesarBajaColaborador;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Datos ficticios para las capturas de la guía de usuario (`guia:capturar`).
 *
 * Corre SOLO sobre la base de demostración: se niega a sembrar cualquier
 * otra. Nombres, equipos y fechas son inventados y fijos, para que las
 * capturas no muestren datos reales y salgan iguales cada vez.
 */
class GuiaDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public const BASE_DE_DATOS = 'guia_demo';

    public const EMAIL_ADMIN = 'guia.demo@example.com';

    public const PASSWORD_ADMIN = 'guia-demo-2026';

    /**
     * "Hoy" de la base de demostración: todas las fechas parten de aquí.
     */
    private const HOY = '2026-06-15';

    public function run(): void
    {
        if (config('database.connections.'.config('database.default').'.database') !== self::BASE_DE_DATOS) {
            throw new RuntimeException('GuiaDemoSeeder solo corre sobre la base ['.self::BASE_DE_DATOS.'].');
        }

        fake()->seed(20260615);

        $cargos = $this->areasYCargos();
        $admin = $this->administrador($cargos['Oficial de Infraestructura']);

        $this->call(RolesPermissionsSeeder::class);
        $admin->assignRole(config('filament-shield.super_admin.name', 'super_admin'));

        $usuarios = $this->usuarios($cargos);
        $this->sembrarMovimientosDeUsuarios($usuarios);
        $catalogo = $this->sembrarInventario();
        $this->equipos($usuarios, $catalogo);
        $this->sembrarRecibosDeEquipos();
        $this->sembrarAsignacionDeEquipos();
        $this->sembrarCelulares($usuarios);
        $this->sembrarReingresoParaGuia($usuarios);
        $this->sembrarAccesos($usuarios);
        $this->sembrarSoftwareYLicencias($usuarios, $cargos);
        $this->sembrarUsuariosExternos($usuarios);
        $this->sembrarRegistroDeActividad($admin, $usuarios);
        $this->sembrarConfiguracionDeCorreo();
    }

    /**
     * Catálogo de componentes (modelos, micros, RAM, GPU) para el capítulo Inventario
     * y para armar los equipos de demostración.
     *
     * @return array{modelos: array<string, int|string>, micros: array<string, int|string>, rams: array<string, int|string>, gpu: int|string}
     */
    private function sembrarInventario(): array
    {
        $modelos = collect(['Latitude 5440', 'Latitude 7450', 'ThinkPad T14', 'EliteBook 840'])
            ->mapWithKeys(fn (string $nombre): array => [$nombre => ModeloLaptop::query()->create(['nombre' => $nombre])->getKey()]);
        $micros = collect(['Intel Core i5-1345U', 'Intel Core i7-1365U'])
            ->mapWithKeys(fn (string $nombre): array => [$nombre => Microprocesador::query()->create(['nombre_micro' => $nombre])->getKey()]);
        $rams = collect(['16 GB DDR4', '32 GB DDR5'])
            ->mapWithKeys(fn (string $nombre): array => [$nombre => MemoriaRam::query()->create(['tipo_ram' => $nombre])->getKey()]);
        $gpu = TarjetaVideo::query()->create(['nombre_gpu' => 'Intel Iris Xe'])->getKey();

        return [
            'modelos' => $modelos->all(),
            'micros' => $micros->all(),
            'rams' => $rams->all(),
            'gpu' => $gpu,
        ];
    }

    /**
     * @return array<string, Cargo> cargo => modelo
     */
    private function areasYCargos(): array
    {
        $estructura = [
            'Tecnología de la Información' => ['Oficial de Infraestructura', 'Analista de Soporte'],
            'Administración y Finanzas' => ['Contador General', 'Asistente Administrativo'],
            'Inversiones' => ['Analista de Inversiones', 'Gerente de Inversiones'],
            'Auditoría Interna' => ['Auditor Senior'],
        ];

        $cargos = [];

        foreach ($estructura as $nombreArea => $nombresDeCargo) {
            $area = Area::query()->create(['area' => $nombreArea, 'descripcion' => "Área de {$nombreArea}."]);

            foreach ($nombresDeCargo as $nombre) {
                $cargos[$nombre] = Cargo::query()->create([
                    'area_id' => $area->id_area,
                    'cargo' => $nombre,
                    'descripcion' => null,
                ]);
            }
        }

        return $cargos;
    }

    private function administrador(Cargo $cargo): User
    {
        return User::factory()->create([
            'name' => 'Administrador Demo',
            'nombres' => 'Administrador',
            'apellidos' => 'Demo',
            'carnet' => '1000',
            'telefono' => '70000000',
            'email' => self::EMAIL_ADMIN,
            'password' => self::PASSWORD_ADMIN,
            'id_area' => $cargo->area_id,
            'id_cargo' => $cargo->id_cargo,
            'acceso_habilitado' => true,
            'requiere_2fa' => false,
        ]);
    }

    /**
     * @param  array<string, Cargo>  $cargos
     * @return array<string, User> nombre => modelo
     */
    private function usuarios(array $cargos): array
    {
        $personas = [
            ['Lucía Fernández Rojas', 'Lucía', 'Fernández Rojas', 'Analista de Soporte'],
            ['Martín Quiroga Paz', 'Martín', 'Quiroga Paz', 'Contador General'],
            ['Valeria Montaño Ríos', 'Valeria', 'Montaño Ríos', 'Asistente Administrativo'],
            ['Diego Salvatierra Luna', 'Diego', 'Salvatierra Luna', 'Analista de Inversiones'],
            ['Camila Arce Villarroel', 'Camila', 'Arce Villarroel', 'Gerente de Inversiones'],
            ['Andrés Peredo Suárez', 'Andrés', 'Peredo Suárez', 'Auditor Senior'],
        ];

        $usuarios = [];

        foreach ($personas as $indice => [$nombre, $nombres, $apellidos, $cargo]) {
            $usuarios[$nombre] = User::factory()->create([
                'name' => $nombre,
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'carnet' => (string) (1001 + $indice),
                'email' => 'usuario'.($indice + 1).'@example.com',
                'telefono' => '7000000'.($indice + 1),
                'id_area' => $cargos[$cargo]->area_id,
                'id_cargo' => $cargos[$cargo]->id_cargo,
                'acceso_habilitado' => true,
            ]);
        }

        return $usuarios;
    }

    /**
     * Altas de demostración para el capítulo Usuarios (listado de movimientos).
     *
     * @param  array<string, User>  $usuarios
     */
    private function sembrarMovimientosDeUsuarios(array $usuarios): void
    {
        $hoy = Carbon::parse(self::HOY);

        foreach (array_values($usuarios) as $indice => $usuario) {
            Movimiento::query()->create([
                'usuario_id' => $usuario->getKey(),
                'tipo' => 'Alta',
                'fecha' => $hoy->copy()->subMonths(8 - min($indice, 6)),
                'cargo_id' => $usuario->id_cargo,
            ]);
        }
    }

    /**
     * Colaborador con Baja + Alta posterior para capturar «Reasignar todo».
     * WithoutModelEvents: la cascada se dispara a mano.
     *
     * @param  array<string, User>  $usuarios
     */
    private function sembrarReingresoParaGuia(array $usuarios): void
    {
        $hoy = Carbon::parse(self::HOY);
        $martin = $usuarios['Martín Quiroga Paz'];

        $baja = Movimiento::query()->create([
            'usuario_id' => $martin->getKey(),
            'tipo' => 'Baja',
            'fecha' => $hoy->copy()->subMonths(1),
            'cargo_id' => $martin->id_cargo,
        ]);

        app(ProcesarBajaColaborador::class)->paraMovimiento($baja);

        Movimiento::query()->create([
            'usuario_id' => $martin->getKey(),
            'tipo' => 'Alta',
            'fecha' => $hoy->copy()->subDays(3),
            'cargo_id' => $martin->id_cargo,
        ]);
    }

    /**
     * @param  array<string, User>  $usuarios
     * @param  array{modelos: array<string, int|string>, micros: array<string, int|string>, rams: array<string, int|string>, gpu: int|string}  $catalogo
     */
    private function equipos(array $usuarios, array $catalogo): void
    {
        $modelos = $catalogo['modelos'];
        $micros = $catalogo['micros'];
        $rams = $catalogo['rams'];
        $gpu = $catalogo['gpu'];

        $hoy = Carbon::parse(self::HOY);

        // service tag, modelo, micro, RAM, estado, asignado a, meses de garantía restantes
        $equipos = [
            ['DM4K7P2', 'Latitude 5440', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::Asignado, 'Lucía Fernández Rojas', 14],
            ['DM9T3L8', 'Latitude 5440', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::Asignado, 'Martín Quiroga Paz', 2],
            ['DM2H6R5', 'Latitude 7450', 'Intel Core i7-1365U', '32 GB DDR5', EstadoEquipo::Asignado, 'Camila Arce Villarroel', 20],
            ['TP5N8W1', 'ThinkPad T14', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::Asignado, 'Diego Salvatierra Luna', 1],
            ['TP7C2X9', 'ThinkPad T14', 'Intel Core i7-1365U', '32 GB DDR5', EstadoEquipo::Asignado, 'Andrés Peredo Suárez', 9],
            ['EB3V6M4', 'EliteBook 840', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::SinAsignar, null, 22],
            ['EB8J1Q7', 'EliteBook 840', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::SinAsignar, null, 22],
            ['DM6F4Z3', 'Latitude 7450', 'Intel Core i7-1365U', '32 GB DDR5', EstadoEquipo::SinAsignar, null, 18],
            ['TP1B9K6', 'ThinkPad T14', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::EnMantenimiento, null, 5],
            ['DM5S2Y8', 'Latitude 5440', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::Resguardo, null, -3],
            ['EB4G7D2', 'EliteBook 840', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::BajaTemporal, null, -8],
            ['TP3R5H1', 'ThinkPad T14', 'Intel Core i5-1345U', '16 GB DDR4', EstadoEquipo::BajaDefinitiva, null, -20],
        ];

        foreach ($equipos as $indice => [$serviceTag, $modelo, $micro, $ram, $estado, $asignadoA, $mesesDeGarantia]) {
            $vencimiento = $hoy->copy()->addMonths($mesesDeGarantia);

            Equipo::query()->create([
                'service_tag' => $serviceTag,
                'modelo_id' => $modelos[$modelo],
                'microprocesador_id' => $micros[$micro],
                'ram_id' => $rams[$ram],
                'gpu_id' => $gpu,
                'disco_duro' => '512GB SSD',
                'proveedor' => 'Proveedor Demo S.R.L.',
                'inicio_garantia' => $vencimiento->copy()->subYears(3),
                'venc_garantia' => $vencimiento,
                'nombre_equipo' => 'BOCS-'.str_pad((string) ($indice + 1), 3, '0', STR_PAD_LEFT),
                'codigo_activo' => 'ACT-'.str_pad((string) ($indice + 101), 4, '0', STR_PAD_LEFT),
                'so' => 'Windows 11 PRO',
                'licencia_so' => null,
                'bloqueo_bios' => true,
                'etiquetado' => $indice % 4 !== 3,
                'usuario_admin' => false,
                'litigation_hold' => false,
                'bitlocker' => $indice % 3 === 0,
                'estado' => $estado,
                'observaciones' => null,
            ]);

            if ($asignadoA !== null) {
                // Toda asignación nace de una entrega con la misma fecha.
                $asignacion = AsignacionEquipo::query()->create([
                    'service_tag' => $serviceTag,
                    'usuario_id' => $usuarios[$asignadoA]->getKey(),
                    'fecha_inicio' => $hoy->copy()->subMonths(6 + $indice),
                    'fecha_fin' => null,
                ]);

                $asignacion->entrega()->create([
                    'numero' => app(FormularioEquipoNumeroGenerator::class)->next(EntregaEquipo::class, (int) $asignacion->fecha_inicio->format('Y')),
                    'fecha' => $asignacion->fecha_inicio,
                    'accesorios' => [],
                ]);
            }
        }
    }

    /**
     * Recibos PDF ficticios para el capítulo Equipos (pestaña Recibos de equipos).
     */
    private function sembrarRecibosDeEquipos(): void
    {
        $hoy = Carbon::parse(self::HOY);
        $pdfMinimo = "%PDF-1.1\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        $disco = ReciboEquipo::documentDisk();
        $directorio = ReciboEquipo::documentDirectory();

        $recibos = [
            [['DM4K7P2', 'EB3V6M4'], $hoy->copy()->subMonths(5), 'Compra de lote inicial de equipos.'],
            [['DM9T3L8'], $hoy->copy()->subMonths(4), 'Conformidad de recepción del equipo.'],
            [['DM2H6R5'], $hoy->copy()->subMonths(3), null],
            [['TP5N8W1'], $hoy->copy()->subMonths(2), 'Recibo firmado en papel y digitalizado.'],
        ];

        foreach ($recibos as [$serviceTags, $fecha, $observaciones]) {
            $ruta = $directorio.'/recibo_'.$fecha->format('Y-m-d').'_'.$serviceTags[0].'.pdf';
            Storage::disk($disco)->put($ruta, $pdfMinimo);

            $recibo = ReciboEquipo::query()->create([
                'fecha' => $fecha,
                'url' => $ruta,
                'observaciones' => $observaciones,
            ]);

            Equipo::query()
                ->whereIn('service_tag', $serviceTags)
                ->update(['recibo_equipo_id' => $recibo->id]);
        }
    }

    /**
     * Cargadores, entregas, recepciones, notas y mantenimiento para el capítulo
     * Asignación de equipos. Usa los equipos ya creados en equipos().
     */
    private function sembrarAsignacionDeEquipos(): void
    {
        $hoy = Carbon::parse(self::HOY);

        $cargadores = [
            ['CHG-DEMO-001', 'Dell', '65W USB-C', EstadoCargador::Asignado],
            ['CHG-DEMO-002', 'Lenovo', '65W USB-C', EstadoCargador::Asignado],
            ['CHG-DEMO-003', 'HP', '65W USB-C', EstadoCargador::Disponible],
            ['CHG-DEMO-004', 'Dell', '90W USB-C', EstadoCargador::Disponible],
        ];

        foreach ($cargadores as [$serial, $marca, $modelo, $estado]) {
            Cargador::query()->create([
                'serial' => $serial,
                'marca' => $marca,
                'modelo' => $modelo,
                'estado' => $estado,
                'observaciones' => null,
            ]);
        }

        AsignacionCargador::query()->create([
            'serial_cargador' => 'CHG-DEMO-001',
            'service_tag' => 'DM4K7P2',
            'service_tag_origen' => null,
            'fecha_inicio' => $hoy->copy()->subMonths(5),
            'fecha_fin' => null,
            'observaciones' => null,
        ]);

        AsignacionCargador::query()->create([
            'serial_cargador' => 'CHG-DEMO-002',
            'service_tag' => 'DM9T3L8',
            'service_tag_origen' => null,
            'fecha_inicio' => $hoy->copy()->subMonths(4),
            'fecha_fin' => null,
            'observaciones' => null,
        ]);

        // Equipo Sin asignar con cargador: sirve para «Usar cargador de otro equipo».
        Cargador::query()->create([
            'serial' => 'CHG-DEMO-005',
            'marca' => 'Dell',
            'modelo' => '65W USB-C',
            'estado' => EstadoCargador::Asignado,
            'observaciones' => null,
        ]);

        AsignacionCargador::query()->create([
            'serial_cargador' => 'CHG-DEMO-005',
            'service_tag' => 'DM6F4Z3',
            'service_tag_origen' => null,
            'fecha_inicio' => $hoy->copy()->subMonths(1),
            'fecha_fin' => null,
            'observaciones' => null,
        ]);

        $asignacionLucia = AsignacionEquipo::query()
            ->where('service_tag', 'DM4K7P2')
            ->whereNull('fecha_fin')
            ->firstOrFail();

        $asignacionLucia->entrega->update(['accesorios' => ['mouse']]);

        $asignacionCerrada = AsignacionEquipo::query()->create([
            'service_tag' => 'EB3V6M4',
            'usuario_id' => User::query()->where('email', '!=', self::EMAIL_ADMIN)->value('id'),
            'fecha_inicio' => $hoy->copy()->subMonths(10),
            'fecha_fin' => $hoy->copy()->subMonths(2),
        ]);

        // El equipo debe seguir Sin asignar (ya lo está en equipos()); no tocamos estado.
        EntregaEquipo::query()->create([
            'asignacion_id' => $asignacionCerrada->getKey(),
            'numero' => app(FormularioEquipoNumeroGenerator::class)->next(EntregaEquipo::class, (int) $asignacionCerrada->fecha_inicio->format('Y')),
            'fecha' => $asignacionCerrada->fecha_inicio,
            'accesorios' => [],
            'observaciones' => null,
            'nota' => null,
        ]);

        RecepcionEquipo::query()->create([
            'asignacion_id' => $asignacionCerrada->getKey(),
            'numero' => '001-2026',
            'fecha' => $asignacionCerrada->fecha_fin,
            'observaciones' => null,
        ]);

        $externo = PersonalExternoSoporteTecnico::query()->create([
            'nombre' => 'Patricia Mendoza Cruz',
            'carnet' => '7894561',
            'empresa' => 'Consultora Andina S.R.L.',
            'cargo' => 'Auditora',
        ]);

        $externo2 = PersonalExternoSoporteTecnico::query()->create([
            'nombre' => 'Jorge Ríos Almanza',
            'carnet' => '6543210',
            'empresa' => 'Servicios del Altiplano',
            'cargo' => 'Técnico',
        ]);

        foreach ([
            ['EB8J1Q7', $externo, '001-2026', 40, 'Salida temporal para auditoría.'],
            ['EB3V6M4', $externo, '002-2026', 35, 'Préstamo corto a consultora.'],
            ['DM6F4Z3', $externo2, '003-2026', 28, 'Revisión externa de hardware.'],
            ['EB8J1Q7', $externo2, '004-2026', 18, 'Segunda visita de soporte.'],
            ['EB3V6M4', $externo2, '005-2026', 12, 'Calibración en taller externo.'],
        ] as [$equipoId, $quien, $numero, $diasAtras, $nota]) {
            NotaSalidaEquipo::query()->create([
                'equipo_id' => $equipoId,
                'personal_externo_soporte_id' => $quien->getKey(),
                'numero' => $numero,
                'fecha' => $hoy->copy()->subDays($diasAtras),
                'nota' => $nota,
            ]);
        }

        foreach ([
            ['EB8J1Q7', $externo, '001-2026', 5, 'Equipo devuelto sin observaciones.'],
            ['EB3V6M4', $externo, '002-2026', 8, 'Devuelto con funda.'],
            ['DM6F4Z3', $externo2, '003-2026', 10, 'Revisión concluida.'],
            ['EB8J1Q7', $externo2, '004-2026', 3, 'Sin novedades.'],
        ] as [$equipoId, $quien, $numero, $diasAtras, $nota]) {
            NotaRecepcionEquipo::query()->create([
                'equipo_id' => $equipoId,
                'personal_externo_soporte_id' => $quien->getKey(),
                'numero' => $numero,
                'fecha' => $hoy->copy()->subDays($diasAtras),
                'nota' => $nota,
            ]);
        }

        MantenimientoEquipo::query()->create([
            'service_tag' => 'TP1B9K6',
            'fecha_soporte' => $hoy->copy()->subDays(7),
            'observaciones' => 'Revisión de ventilación y actualización de drivers.',
        ]);
    }

    /**
     * Celulares, cargadores, asignaciones, entrega y recepción para el capítulo Celulares.
     *
     * @param  array<string, User>  $usuarios
     */
    private function sembrarCelulares(array $usuarios): void
    {
        $hoy = Carbon::parse(self::HOY);

        $celulares = [
            ['CEL-DEMO-01', 'Samsung', 'Galaxy A54', '356789012345001'],
            ['CEL-DEMO-02', 'Samsung', 'Galaxy A54', '356789012345002'],
            ['CEL-DEMO-03', 'Xiaomi', 'Redmi Note 13', '356789012345003'],
            ['CEL-DEMO-04', 'Apple', 'iPhone 13', '356789012345004'],
        ];

        // El id es un uuid automático: se guarda cada celular por su código de demo.
        $ids = [];

        foreach ($celulares as [$codigo, $marca, $modelo, $imei]) {
            $ids[$codigo] = Celular::query()->create([
                'marca' => $marca,
                'modelo' => $modelo,
                'imei' => $imei,
                'fecha_compra' => $hoy->copy()->subYears(1),
                'precio' => 2500,
                'procesador' => 'Octa-core',
                'disco' => '128 GB',
                'ram' => '6 GB',
                'bateria' => '5000 mAh',
                'color' => 'Negro',
            ])->getKey();
        }

        foreach ([
            ['CHG-CEL-001', 'Cargador USB-C 25W'],
            ['CHG-CEL-002', 'Cargador USB-C 25W'],
            ['CHG-CEL-003', 'Cargador Lightning 20W'],
        ] as [$serial, $modelo]) {
            CargadorCel::query()->create([
                'serial' => $serial,
                'modelo' => $modelo,
                'observacion' => null,
            ]);
        }

        $asignacionLucia = AsigCelular::query()->create([
            'celular_id' => $ids['CEL-DEMO-01'],
            'usuario_id' => $usuarios['Lucía Fernández Rojas']->getKey(),
            'fecha_inicio' => $hoy->copy()->subMonths(4),
            'fecha_fin' => null,
        ]);

        $asignacionMartin = AsigCelular::query()->create([
            'celular_id' => $ids['CEL-DEMO-02'],
            'usuario_id' => $usuarios['Martín Quiroga Paz']->getKey(),
            'fecha_inicio' => $hoy->copy()->subMonths(3),
            'fecha_fin' => null,
        ]);

        $asignacionCerrada = AsigCelular::query()->create([
            'celular_id' => $ids['CEL-DEMO-03'],
            'usuario_id' => $usuarios['Camila Arce Villarroel']->getKey(),
            'fecha_inicio' => $hoy->copy()->subMonths(8),
            'fecha_fin' => $hoy->copy()->subMonths(1),
        ]);

        AsigCargadorCel::query()->create([
            'celulares_id' => $ids['CEL-DEMO-01'],
            'cargador_serial' => 'CHG-CEL-001',
            'fecha' => $hoy->copy()->subMonths(4),
            'motivo' => 'Entrega junto con el celular',
        ]);

        EntregaCelular::query()->create([
            'asignacion_id' => $asignacionLucia->getKey(),
            'numero' => '001-2026',
            'fecha' => $asignacionLucia->fecha_inicio,
            'observaciones' => null,
            'nota' => null,
        ]);

        EntregaCelular::query()->create([
            'asignacion_id' => $asignacionMartin->getKey(),
            'numero' => '003-2026',
            'fecha' => $asignacionMartin->fecha_inicio,
            'observaciones' => null,
            'nota' => null,
        ]);

        EntregaCelular::query()->create([
            'asignacion_id' => $asignacionCerrada->getKey(),
            'numero' => '002-2026',
            'fecha' => $asignacionCerrada->fecha_inicio,
            'observaciones' => null,
            'nota' => null,
        ]);

        RecepcionCelular::query()->create([
            'asignacion_id' => $asignacionCerrada->getKey(),
            'numero' => '001-2026',
            'fecha' => $asignacionCerrada->fecha_fin,
            'nota' => 'Devuelto en buen estado.',
        ]);
    }

    /**
     * Catálogo mínimo + accesos de demostración para el capítulo Accesos.
     * Los catálogos completos se documentan en Recursos compartidos (C7).
     *
     * @param  array<string, User>  $usuarios
     */
    private function sembrarAccesos(array $usuarios): void
    {
        $hoy = Carbon::parse(self::HOY);
        $lucia = $usuarios['Lucía Fernández Rojas'];
        $diego = $usuarios['Diego Salvatierra Luna'];
        $camila = $usuarios['Camila Arce Villarroel'];

        $sistemaContabilidad = Sistema::query()->create([
            'nombre_sistema' => 'Contabilidad Demo',
            'descripcion' => 'Sistema de contabilidad de demostración.',
        ]);
        $sistemaNomina = Sistema::query()->create([
            'nombre_sistema' => 'Nómina Demo',
            'descripcion' => 'Sistema de nómina de demostración.',
        ]);

        $sitioTi = SitioSharepoint::query()->create([
            'nombre_sitio' => 'Documentos TI',
            'url' => 'https://sharepoint.example.com/sites/ti-demo',
            'descripcion' => 'Sitio de documentación de TI.',
            'estado' => true,
        ]);
        SitioSharepoint::query()->create([
            'nombre_sitio' => 'Inversiones',
            'url' => 'https://sharepoint.example.com/sites/inversiones-demo',
            'descripcion' => 'Sitio del área de inversiones.',
            'estado' => true,
        ]);

        $fondoAlfa = Fondo::query()->create([
            'codigo' => 'F001',
            'nombre_completo' => 'Fondo Demo Alfa',
            'descripcion' => 'Fondo de demostración Alfa.',
        ]);
        Fondo::query()->create([
            'codigo' => 'F002',
            'nombre_completo' => 'Fondo Demo Beta',
            'descripcion' => 'Fondo de demostración Beta.',
        ]);

        $vdiUno = Virtual::query()->create([
            'maquina_virtual' => 'VDI-DEMO-01',
            'estado' => true,
        ]);
        Virtual::query()->create([
            'maquina_virtual' => 'VDI-DEMO-02',
            'estado' => true,
        ]);

        $vpnCorp = RecursoVpn::query()->create([
            'nombre_vpn' => 'VPN-Corp',
            'descripcion' => 'VPN corporativa de demostración.',
            'estado' => true,
        ]);
        RecursoVpn::query()->create([
            'nombre_vpn' => 'VPN-Contingencia',
            'descripcion' => 'VPN de contingencia de demostración.',
            'estado' => true,
        ]);

        AzureAd::query()->create([
            'usuario_id' => $lucia->getKey(),
            'iniciales' => 'LFR',
            'sincronizacion' => 'Local / Nube',
            'mfa' => true,
            'estado' => true,
        ]);
        AzureAd::query()->create([
            'usuario_id' => $diego->getKey(),
            'iniciales' => 'DSL',
            'sincronizacion' => 'Nube',
            'mfa' => false,
            'estado' => true,
        ]);

        AccesoDaza::query()->create([
            'usuario_id' => $lucia->getKey(),
            'usuario_daza' => 'lfernandez',
            'nivel_acceso' => 'Usuario Estándar',
            'fondo_id' => $fondoAlfa->getKey(),
            'ambiente' => 'Producción',
            'estado' => true,
            'fecha' => $hoy->copy()->subMonths(5),
        ]);
        AccesoDaza::query()->create([
            'usuario_id' => $camila->getKey(),
            'usuario_daza' => 'carce',
            'nivel_acceso' => 'Usuario Administrador',
            'fondo_id' => $fondoAlfa->getKey(),
            'ambiente' => 'Producción',
            'estado' => true,
            'fecha' => $hoy->copy()->subMonths(3),
        ]);

        AccesoSharepoint::query()->create([
            'usuario_id' => $lucia->getKey(),
            'sitio_id' => $sitioTi->getKey(),
            'estado' => true,
        ]);
        AccesoSharepoint::query()->create([
            'usuario_id' => $diego->getKey(),
            'sitio_id' => $sitioTi->getKey(),
            'estado' => true,
        ]);

        $this->call(NivelAccesoSeeder::class);
        $nivel = fn (string $nombre): int => NivelAcceso::query()->where('nombre', $nombre)->value('id');

        AccesoSistema::query()->create([
            'usuario_id' => $lucia->getKey(),
            'id_sistema' => $sistemaContabilidad->getKey(),
            'usuario_sistema' => 'lfernandez',
            'estado' => true,
            'fecha_inicio' => $hoy->copy()->subMonths(6),
            'fecha_fin' => null,
            'observaciones' => null,
        ])->nivelesAcceso()->sync([$nivel('Usuario Estándar'), $nivel('Consultas')]);
        AccesoSistema::query()->create([
            'usuario_id' => $diego->getKey(),
            'id_sistema' => $sistemaNomina->getKey(),
            'usuario_sistema' => 'dsalvatierra',
            'estado' => true,
            'fecha_inicio' => $hoy->copy()->subMonths(4),
            'fecha_fin' => null,
            'observaciones' => null,
        ])->nivelesAcceso()->sync([$nivel('Soporte HelpDesk')]);

        AccesoInternet::query()->create([
            'usuario_id' => $lucia->getKey(),
            'usuario_red' => 'lfernandez',
            'nivel_acceso' => 'Usuario Estándar',
            'estado' => true,
            'fecha' => $hoy->copy()->subMonths(6),
            'observaciones' => null,
        ]);
        AccesoInternet::query()->create([
            'usuario_id' => $diego->getKey(),
            'usuario_red' => 'dsalvatierra',
            'nivel_acceso' => 'Usuario Estándar',
            'estado' => true,
            'fecha' => $hoy->copy()->subMonths(4),
            'observaciones' => null,
        ]);

        AccesoVirtual::query()->create([
            'usuario_id' => $lucia->getKey(),
            'virtual_id' => $vdiUno->getKey(),
            'vpn_id' => $vpnCorp->getKey(),
            'estado' => true,
        ]);
        AccesoVirtual::query()->create([
            'usuario_id' => $diego->getKey(),
            'virtual_id' => $vdiUno->getKey(),
            'vpn_id' => null,
            'estado' => true,
        ]);

        AccUdCompartida::query()->create([
            'usuario_id' => $lucia->getKey(),
            'unidad_compartida' => 'Daza Producción (P)',
            'estado' => true,
        ]);
        AccUdCompartida::query()->create([
            'usuario_id' => $diego->getKey(),
            'unidad_compartida' => 'Daza Contingencia (Q)',
            'estado' => true,
        ]);
    }

    /**
     * Software, categorías, licencias, asignaciones y excepciones para informes y capturas.
     *
     * @param  array<string, User>  $usuarios
     * @param  array<string, Cargo>  $cargos
     */
    private function sembrarSoftwareYLicencias(array $usuarios, array $cargos): void
    {
        $hoy = Carbon::parse(self::HOY);
        $lucia = $usuarios['Lucía Fernández Rojas'];
        $diego = $usuarios['Diego Salvatierra Luna'];
        $camila = $usuarios['Camila Arce Villarroel'];
        $andres = $usuarios['Andrés Peredo Suárez'];

        $catOfimatica = CategoriaSoftware::query()->create([
            'codigo' => 'OFIMATICA',
            'nombre' => 'Ofimática y productividad',
            'descripcion' => 'Suites de oficina, PDF y colaboración.',
        ]);
        $catSeguridad = CategoriaSoftware::query()->create([
            'codigo' => 'SEGURIDAD',
            'nombre' => 'Seguridad y red',
            'descripcion' => 'Clientes VPN, antivirus y cifrado.',
        ]);
        $catAnalisis = CategoriaSoftware::query()->create([
            'codigo' => 'ANALISIS',
            'nombre' => 'Análisis y finanzas',
            'descripcion' => 'Herramientas de reportes y datos.',
        ]);

        $programas = [
            'Microsoft 365 Apps' => [$catOfimatica, true, $hoy->copy()->subMonths(12)],
            'Adobe Acrobat Reader' => [$catOfimatica, true, $hoy->copy()->subMonths(10)],
            'Microsoft Teams' => [$catOfimatica, true, $hoy->copy()->subMonths(12)],
            '7-Zip' => [$catOfimatica, true, $hoy->copy()->subMonths(9)],
            'FortiClient VPN' => [$catSeguridad, true, $hoy->copy()->subMonths(11)],
            'BitLocker Manager' => [$catSeguridad, true, $hoy->copy()->subMonths(8)],
            'Power BI Desktop' => [$catAnalisis, true, $hoy->copy()->subMonths(7)],
            'Python 3' => [$catAnalisis, true, $hoy->copy()->subMonths(6)],
            'WinRAR' => [$catOfimatica, false, $hoy->copy()->subMonths(5)],
        ];

        $software = [];
        foreach ($programas as $nombre => [$categoria, $estado, $fechaAut]) {
            $software[$nombre] = Software::query()->create([
                'categoria_id' => $categoria->getKey(),
                'nombre_software' => $nombre,
                'estado' => $estado,
                'fecha_autorizacion' => $fechaAut,
                'descripcion' => 'Software de demostración para la guía.',
            ]);
        }

        foreach (['Microsoft 365 Apps', 'Adobe Acrobat Reader', 'FortiClient VPN'] as $nombre) {
            SoftwareCargo::query()->create([
                'software_id' => $software[$nombre]->getKey(),
                'cargo_id' => $cargos['Analista de Soporte']->getKey(),
            ]);
            SoftwareCargo::query()->create([
                'software_id' => $software[$nombre]->getKey(),
                'cargo_id' => $cargos['Analista de Inversiones']->getKey(),
            ]);
        }

        SoftwareCargo::query()->create([
            'software_id' => $software['Power BI Desktop']->getKey(),
            'cargo_id' => $cargos['Auditor Senior']->getKey(),
        ]);

        foreach ([$lucia, $diego, $camila] as $usuario) {
            SoftwareUsuario::query()->create([
                'usuario_id' => $usuario->getKey(),
                'id_software' => $software['Microsoft 365 Apps']->getKey(),
                'estado' => true,
            ]);
            SoftwareUsuario::query()->create([
                'usuario_id' => $usuario->getKey(),
                'id_software' => $software['FortiClient VPN']->getKey(),
                'estado' => true,
            ]);
        }

        $licM365 = Licencia::query()->create([
            'nombre_licencia' => 'Microsoft 365 E3',
            'categoria' => 'Productividad',
            'descripcion' => 'Suite corporativa de correo y Office.',
            'estado' => true,
            'total_licencias' => 25,
            'origen' => 'manual',
        ]);
        $licPowerBi = Licencia::query()->create([
            'nombre_licencia' => 'Power BI Pro',
            'categoria' => 'Análisis',
            'descripcion' => 'Publicación de tableros financieros.',
            'estado' => true,
            'total_licencias' => 10,
            'origen' => 'manual',
        ]);
        $licAdobe = Licencia::query()->create([
            'nombre_licencia' => 'Adobe Acrobat Pro',
            'categoria' => 'Documentos',
            'descripcion' => 'Edición avanzada de archivos PDF.',
            'estado' => true,
            'total_licencias' => 5,
            'origen' => 'manual',
        ]);

        foreach ([$lucia, $diego, $camila, $andres] as $usuario) {
            LicenciaUsuario::query()->create([
                'usuario_id' => $usuario->getKey(),
                'licencia_id' => $licM365->getKey(),
                'fecha' => $hoy->copy()->subMonths(6),
                'estado' => true,
                'origen' => 'manual',
            ]);
        }

        LicenciaUsuario::query()->create([
            'usuario_id' => $andres->getKey(),
            'licencia_id' => $licPowerBi->getKey(),
            'fecha' => $hoy->copy()->subMonths(3),
            'estado' => true,
            'origen' => 'manual',
        ]);
        LicenciaUsuario::query()->create([
            'usuario_id' => $camila->getKey(),
            'licencia_id' => $licAdobe->getKey(),
            'fecha' => $hoy->copy()->subMonths(2),
            'estado' => true,
            'origen' => 'manual',
        ]);

        SoftwareExc::query()->create([
            'usuario_id' => $andres->getKey(),
            'software_id' => $software['Python 3']->getKey(),
            'area_aprobadora_id' => $lucia->id_area,
            'aprobador_id' => $lucia->getKey(),
            'tipo_excepcion' => 'Temporal',
            'motivo' => 'Automatización de reportes financieros trimestrales.',
            'fecha_inicio' => $hoy->copy()->subMonth(),
            'fecha_fin' => $hoy->copy()->addMonths(2),
            'estado_aprobacion' => EstadoAprobacionExcepcion::Aprobada,
            'decidido_por_id' => $lucia->getKey(),
            'decidido_at' => $hoy->copy()->subMonth(),
            'comentario_decision' => 'Aprobada por 3 meses.',
        ]);

        SoftwareExc::query()->create([
            'usuario_id' => $camila->getKey(),
            'software_id' => $software['Power BI Desktop']->getKey(),
            'area_aprobadora_id' => $lucia->id_area,
            'aprobador_id' => $lucia->getKey(),
            'tipo_excepcion' => 'Temporal',
            'motivo' => 'Consulta de indicadores operativos del semestre.',
            'fecha_inicio' => $hoy->copy()->subDays(5),
            'fecha_fin' => $hoy->copy()->addMonth(),
            'estado_aprobacion' => EstadoAprobacionExcepcion::Pendiente,
        ]);
    }

    /**
     * Usuarios externos con acceso temporal para el capítulo Usuarios.
     *
     * @param  array<string, User>  $usuarios
     */
    private function sembrarUsuariosExternos(array $usuarios): void
    {
        $hoy = Carbon::parse(self::HOY);
        $lucia = $usuarios['Lucía Fernández Rojas'];
        $camila = $usuarios['Camila Arce Villarroel'];
        $sitio = SitioSharepoint::query()->first();

        UsuarioExterno::query()->create([
            'numero' => '001-2026',
            'nombre_contacto' => 'Sofía Paredes Luján',
            'empresa' => 'Auditoría Sur S.R.L.',
            'cargo' => 'Auditora Senior',
            'correo' => 'sofia.paredes@example.com',
            'responsable_id' => $lucia->getKey(),
            'sitio_sharepoint_id' => $sitio?->getKey(),
            'onedrive' => null,
            'fecha_inicio' => $hoy->copy()->subMonths(2),
            'fecha_fin' => $hoy->copy()->addMonths(1),
            'motivo' => 'Revisión de estados financieros anuales.',
            'estado' => true,
            'permiso' => PermisoDocumentoCompartido::Lectura,
        ]);

        UsuarioExterno::query()->create([
            'numero' => '002-2026',
            'nombre_contacto' => 'Ricardo Torrez Méndez',
            'empresa' => 'Consultora Andina',
            'cargo' => 'Consultor de Procesos',
            'correo' => 'ricardo.torrez@example.com',
            'responsable_id' => $camila->getKey(),
            'sitio_sharepoint_id' => $sitio?->getKey(),
            'onedrive' => 'Carpeta Procesos 2026',
            'fecha_inicio' => $hoy->copy()->subMonth(),
            'fecha_fin' => $hoy->copy()->addDays(20),
            'motivo' => 'Levantamiento de procedimientos operativos.',
            'estado' => true,
            'permiso' => PermisoDocumentoCompartido::Edicion,
        ]);

        UsuarioExterno::query()->create([
            'numero' => '003-2026',
            'nombre_contacto' => 'Valeria Roca Siles',
            'empresa' => 'Estudio Legal Altiplano',
            'cargo' => 'Abogada Externa',
            'correo' => 'valeria.roca@example.com',
            'responsable_id' => $lucia->getKey(),
            'sitio_sharepoint_id' => null,
            'onedrive' => 'Carpeta Contratos Legales',
            'fecha_inicio' => $hoy->copy()->subMonths(4),
            'fecha_fin' => $hoy->copy()->subDays(10),
            'motivo' => 'Revisión contractual de proveedores.',
            'estado' => false,
            'permiso' => PermisoDocumentoCompartido::Lectura,
        ]);
    }

    /**
     * Correo ficticio para la captura de Configuración → Correo. Sin esta fila,
     * la pantalla muestra la cuenta real del .env del servidor.
     */
    private function sembrarConfiguracionDeCorreo(): void
    {
        MailSetting::query()->create([
            'activo' => true,
            'mailer' => 'smtp',
            'host' => 'smtp.office365.com',
            'port' => 587,
            'scheme' => 'smtp',
            'encryption' => 'tls',
            'require_tls' => true,
            'username' => 'avisos@example.com',
            'from_address' => 'avisos@example.com',
            'from_name' => 'Sistema ICU',
        ]);
    }

    /**
     * Registro de actividad del capítulo Administración. El seeder corre sin eventos de
     * modelo, así que nada se audita solo: se escriben a mano, con el mismo formato que
     * dejan los modelos y el auditor de seguridad, y con fechas fijas.
     *
     * @param  array<string, User>  $usuarios
     */
    private function sembrarRegistroDeActividad(User $admin, array $usuarios): void
    {
        $lucia = $usuarios['Lucía Fernández Rojas'];
        $martin = $usuarios['Martín Quiroga Paz'];
        $equipo = Equipo::query()->orderBy('service_tag')->firstOrFail();
        $dia = Carbon::parse(self::HOY);
        $contexto = ['ip' => '192.0.2.15', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0'];

        $seguridad = function (EventoSeguridad $evento, User $usuario, string $hora, array $extra = []) use ($dia, $contexto): void {
            activity(DominioActividad::Seguridad->value)
                ->event($evento->value)
                ->performedOn($usuario)
                ->causedBy($usuario)
                ->withProperties([...$contexto, 'email' => $usuario->email, ...$extra])
                ->createdAt($dia->copy()->subDay()->setTimeFromTimeString($hora))
                ->log($evento->getLabel());
        };

        $cambio = function (DominioActividad $dominio, string $evento, Model $sujeto, array $cambios, string $hora) use ($admin, $dia): void {
            activity($dominio->value)
                ->event($evento)
                ->performedOn($sujeto)
                ->causedBy($admin)
                ->withChanges($cambios)
                ->createdAt($dia->copy()->subDay()->setTimeFromTimeString($hora))
                ->log($evento);
        };

        $seguridad(EventoSeguridad::IngresoExitoso, $admin, '08:02');
        $cambio(DominioActividad::Usuarios, 'created', $martin, ['attributes' => [
            'name' => $martin->name,
            'email' => $martin->email,
            'carnet' => $martin->carnet,
        ]], '08:15');
        $cambio(DominioActividad::Usuarios, 'updated', $lucia, [
            'attributes' => ['telefono' => '70000099'],
            'old' => ['telefono' => $lucia->telefono],
        ], '08:40');
        $cambio(DominioActividad::Equipos, 'updated', $equipo, [
            'attributes' => ['estado' => EstadoEquipo::Asignado->value],
            'old' => ['estado' => EstadoEquipo::SinAsignar->value],
        ], '09:05');
        $seguridad(EventoSeguridad::PasswordIncorrecta, $lucia, '09:20', ['intentos_restantes' => 2]);
        $seguridad(EventoSeguridad::IngresoExitoso, $lucia, '09:21');
        $seguridad(EventoSeguridad::DosFactoresConfirmado, $lucia, '09:24');
        $seguridad(EventoSeguridad::CierreSesion, $lucia, '12:30');
        $seguridad(EventoSeguridad::CierreSesion, $admin, '18:10');
    }
}
