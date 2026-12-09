# Entregas y recepciones de equipos y celulares

Desde el 2026-12-09, equipos y celulares se manejan con **dos formularios: Entrega y
Recepción**. El menú «Asignaciones» ya no existe. La asignación sigue existiendo en la
base de datos, pero ya no se carga a mano: **la entrega la abre y la recepción la
cierra**.

```
 Entrega N° 001-2026  ──abre──▶  Asignación  ◀──cierra──  Recepción N° 001-2026
 (fecha de entrega)              fecha_inicio = fecha de entrega
                                 fecha_fin    = fecha de recepción
```

Equipos y celulares siguen exactamente las mismas reglas y tienen la misma estructura de
tablas.

---

## 1. Reglas de negocio

| # | Regla | Dónde se garantiza |
|---|---|---|
| 1 | La **fecha de alta** de la asignación es la **fecha de la entrega** | Servicio (único que escribe `fecha_inicio`) |
| 2 | La **fecha de baja** de la asignación es la **fecha de la recepción** | Servicio (único que escribe `fecha_fin`) |
| 3 | Si se corrige la fecha de una entrega o recepción, la de alta o baja se ajusta sola | Servicio |
| 4 | Cada asignación tiene **una sola entrega** y **a lo sumo una recepción** | Índices únicos en `asignacion_id` |
| 5 | Un equipo o celular tiene **a lo sumo una asignación activa** (sin recepción) | Índice único parcial `WHERE fecha_fin IS NULL` |
| 6 | La fecha de baja nunca es anterior a la de alta | `CHECK (fecha_fin >= fecha_inicio)` |
| 7 | Ninguna fecha de entrega o recepción puede ser **futura** | Servicio y formulario (`maxDate`) |
| 8 | La recepción no puede ser **anterior a su entrega** (sí del mismo día) | Servicio y formulario |
| 9 | Una entrega nueva no puede ser anterior a la **última recepción** de ese dispositivo | Servicio y formulario |
| 10 | Solo se entregan equipos **«Sin asignar»** (no en mantenimiento, resguardo, baja ni papelera) | Servicio y formulario |
| 11 | No se entrega a usuarios **en la papelera** ni **dados de baja** (último movimiento = Baja) | Servicio y formulario |
| 12 | El dispositivo y el usuario de una entrega **no se cambian**. Si hubo un error, se elimina la entrega y se registra de nuevo | Formulario (campos deshabilitados al editar) y servicio |
| 13 | Una entrega con recepción **no se elimina**: primero se elimina la recepción | Servicio |
| 14 | Eliminar una recepción **reabre** la entrega, solo si el dispositivo sigue libre y no hay entregas posteriores | Servicio |
| 15 | Una entrega o recepción con **PDF firmado o en firma digital** no se edita ni se elimina | `Resource::canEdit/canDelete` y servicio |
| 16 | No hay borrado masivo de entregas ni recepciones (pasaría por alto las reglas) | `canDeleteAny() = false` |
| 17 | Sin papelera: eliminar una entrega o recepción borra definitivamente sus PDF y firmantes | `HasDocumentoOficialPdf` / `HasDocumentoOficialCelularPdf` |

### Estado del equipo

- Al registrar la entrega, el equipo pasa a **Asignado**.
- Al registrar la recepción, vuelve a **Sin asignar**, salvo que esté en mantenimiento,
  resguardo o baja: esos estados se respetan.
- Los celulares no tienen estado propio: están libres mientras no tengan una entrega sin
  recepción.

### Accesorios (solo equipos)

- En la entrega se marcan los accesorios que se entregan (`App\Enums\AccesorioEquipo`:
  Mouse, Cooler, Audífonos).
- En la recepción solo aparecen los accesorios que se entregaron, y se marcan los que
  vuelven. Si falta alguno, el formulario lo advierte y la ficha de la recepción lo
  muestra como «Accesorios no devueltos».
- **Para sumar un accesorio** basta con agregar un caso al enum. No hace falta migración:
  se guardan como JSON (`entregas_equipos.accesorios`, `recepciones_equipos.accesorios`).
- El PDF de entrega sigue mostrando Mouse, Cooler y Audífonos como antes, tomados de esa
  lista.

---

## 2. Recepciones automáticas

Cuando el sistema cierra una entrega por su cuenta, **también crea la recepción**, así
toda entrega queda con su recepción. El campo `origen` (`App\Enums\OrigenRecepcion`)
indica quién la cerró:

| Origen | Cuándo pasa | Fecha de la recepción |
|---|---|---|
| `manual` | Alguien la registró desde el formulario | La que se eligió |
| `baja_colaborador` | Se registra un movimiento de **Baja** del usuario (`ProcesarBajaColaborador`) | La fecha de la Baja |
| `cambio_estado` | Un equipo entregado pasa a mantenimiento, resguardo, baja, etc. (`CambiarEstadoEquipo`) | Hoy |
| `usuario_eliminado` | El usuario se manda a la papelera (`User::deleting`) | Hoy |

En las recepciones automáticas la fecha nunca es futura (si lo fuera, se usa hoy) ni
anterior a la entrega (si lo fuera, se usa la fecha de la entrega). En sus
observaciones queda anotado el motivo.

### Reingreso («Reasignar todo»)

`ReasignarTrasReingreso` deshace **solo** las recepciones con origen `baja_colaborador`
creadas después de la última Baja: elimina esa recepción y reabre la entrega. No la
reabre, y la informa como omitida, si:

- la recepción está firmada o en firma digital,
- el dispositivo ya se entregó a otra persona o tiene entregas posteriores,
- el equipo ya no está disponible (mantenimiento, baja, etc.).

Las recepciones manuales nunca se deshacen solas.

> Cambio respecto de antes: al mandar un usuario a la papelera, sus asignaciones de
> equipo ya **no** se mandan a la papelera con él: se cierran con una recepción
> automática y el historial se conserva. Restaurar al usuario no las reabre.

---

## 3. Arquitectura

### Un solo punto de entrada: el gestor

Todo alta, cambio o cierre pasa por `App\Services\Asignaciones\GestorAsignaciones`, con
sus dos variantes:

| Clase | Qué agrega |
|---|---|
| `AsignacionesEquipo` | Estado del equipo (Asignado / Sin asignar) y accesorios |
| `AsignacionesCelular` | Nada más: la recepción guarda sus comentarios en `nota` |

Operaciones públicas:

```php
$gestor->entregar($dispositivoId, $usuarioId, $datos);              // crea asignación + entrega
$gestor->actualizarEntrega($entrega, $datos);
$gestor->eliminarEntrega($entrega);
$gestor->recibir($asignacion, $datos, OrigenRecepcion::Manual);     // crea recepción + cierra
$gestor->actualizarRecepcion($recepcion, $datos);
$gestor->eliminarRecepcion($recepcion);                             // reabre
$gestor->cerrarAutomaticamente($asignacion, $fecha, $origen);       // recepción automática
$gestor->reabrirTrasBaja($asignacion);                              // «Reasignar todo»
```

Cada operación corre en una transacción y bloquea la fila del dispositivo
(`lockForUpdate`), así dos personas no pueden entregar el mismo equipo al mismo tiempo.
Si una regla no se cumple, lanza `ValidationException` con la clave del campo (`fecha`,
`usuario_id`, `service_tag`, `celular_id`, `asignacion_id`) o una clave general
(`documento`, `entrega`, `recepcion`).

Los formularios usan **las mismas validaciones** del gestor (`errorDispositivo`,
`errorUsuario`, `errorFechaEntrega`, `errorFechaRecepcion`) mediante
`CamposDeAsignacion::regla()`. Así el error aparece bajo el campo antes de guardar, y el
gestor vuelve a validar al guardar como última defensa.

**No crear ni modificar asignaciones, entregas ni recepciones con `Model::create()` o
`update()` fuera del gestor.** Las factories y el `GuiaDemoSeeder` lo hacen solo para
preparar datos, y siempre con fechas coherentes.

### Archivos

| Archivo | Qué es |
|---|---|
| `database/migrations/2026_12_09_122952_redisenar_entregas_y_recepciones.php` | Reestructura las 6 tablas, agrega índices y `CHECK`, y borra los datos de prueba anteriores |
| `app/Services/Asignaciones/GestorAsignaciones.php` | Reglas comunes |
| `app/Services/Asignaciones/AsignacionesEquipo.php`, `AsignacionesCelular.php` | Variantes por dispositivo |
| `app/Enums/OrigenRecepcion.php`, `app/Enums/AccesorioEquipo.php` | Origen de la recepción y accesorios |
| `app/Models/Concerns/EsAsignacionDeDispositivo.php` | Scopes `activas()` / `cerradas()` y `estaActiva()` |
| `app/Models/Concerns/EsDocumentoDeAsignacion.php` | `estaBloqueadoPorFirma()` de entregas y recepciones |
| `app/Filament/Resources/Concerns/CamposDeAsignacion.php` | Campos compartidos (usuario, fechas) con las validaciones del gestor |
| `app/Filament/Resources/Concerns/UsaGestorAsignaciones.php` | Las páginas Create/Edit llaman al gestor y ubican sus errores en el campo correcto |
| `app/Filament/Resources/Concerns/AccionesDocumentoDeAsignacion.php` | Acción «Eliminar» que pasa por el gestor |
| `app/Filament/Resources/Concerns/TablaHistorialAsignaciones.php` | Historial de solo lectura «Entrega N° → Recepción N°» |

### Dónde se ve el historial

Sin el menú de Asignaciones, el historial queda en pestañas de solo lectura, con enlaces
a cada entrega y recepción:

- **Ficha del equipo** → «Entregas y recepciones».
- **Ficha del celular** → «Entregas y recepciones».
- **Usuario** → «Carpetas, AD, equipos y celulares» → «Equipos entregados» y «Celulares
  entregados».

La pestaña solo aparece a quien tiene permiso para ver las entregas de ese tipo.

---

## 4. Base de datos

| Tabla | Cambios |
|---|---|
| `asignaciones_equipos` | Sin `motivo`, `observaciones` ni `deleted_at`. `CHECK` de fechas. Índice único parcial por `service_tag` activo |
| `entregas_equipos` | `mouse`/`cooler`/`audifonos` → `accesorios` (JSON). `numero` obligatorio. Sin `deleted_at`. `asignacion_id` único, FK `restrict` |
| `recepciones_equipos` | Nuevos `accesorios` (JSON) y `origen`. Sin `deleted_at`. `asignacion_id` único, FK `restrict` |
| `asignaciones_celulares` | `fecha_ini` → `fecha_inicio` (obligatoria). `CHECK` de fechas. Índice único parcial por `celular_id` activo |
| `entregas_celulares` | `asignacion_cel_id` → `asignacion_id` (único). `numero` único |
| `recepciones_celulares` | `asignacion_cel_id` → `asignacion_id` (único). `numero` único. `fecha` obligatoria. Nuevo `origen` |

Las FK de entrega y recepción a la asignación son `restrict`, así que la base de datos
impide borrar una asignación que todavía tiene documentos. El gestor primero borra el
documento (y con él sus PDF y firmantes) y después la asignación.

La migración **borró** las asignaciones, entregas y recepciones que había (eran datos de
prueba), junto con sus PDF y firmantes, y devolvió a «Sin asignar» los equipos que
estaban «Asignado». Para revertirla: `vendor/bin/sail artisan migrate:rollback --step=1`.
Revierte la estructura, pero no recupera los datos.

---

## 5. Agregar otro tipo de dispositivo

Por ejemplo, tablets:

1. Tablas `asignaciones_tablets`, `entregas_tablets` y `recepciones_tablets` con la misma
   forma que las de celulares, incluidos el índice único parcial y el `CHECK`.
2. Modelos con los traits `EsAsignacionDeDispositivo` y `EsDocumentoDeAsignacion`, y las
   relaciones `dispositivo()`, `entrega()` y `recepcion()`.
3. Una clase `AsignacionesTablet extends GestorAsignaciones` que indique los modelos, el
   campo del dispositivo y, si corresponde, `motivoNoDisponible()`, `alAbrir()` y
   `alCerrar()`.
4. Recursos de Entrega y Recepción que usen `CamposDeAsignacion`,
   `UsaGestorAsignaciones` y `AccionesDocumentoDeAsignacion`, y el historial con
   `TablaHistorialAsignaciones`.
5. Sumarlo a la cascada de `ProcesarBajaColaborador`, a `ReasignarTrasReingreso` y a
   `User::recibirDispositivosEntregados()`.

---

## 6. Pruebas

- `tests/Feature/Asignaciones/AsignacionesEquipoTest.php`: todas las reglas de la sección
  1, incluidos los límites de la base de datos.
- `tests/Feature/Asignaciones/AsignacionesCelularTest.php`: las mismas reglas en
  celulares y la recepción automática al eliminar un usuario.
- Además: las pruebas de formularios, PDF, baja, reingreso y cambio de estado, adaptadas
  al flujo nuevo.
