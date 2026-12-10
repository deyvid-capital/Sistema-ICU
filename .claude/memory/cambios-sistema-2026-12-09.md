---
name: cambios-sistema-2026-12-09
description: "Bitácora 2026-12-09/10: sello de firma con fondo blanco, rediseño Entrega → Recepción (sin Asignaciones), test de la guía al día con el fork de Shield y tarea T6 para regenerar la guía"
metadata:
  type: project
---

Continúa [[cambios-sistema-2026-12-03]]. Todo quedó **sin commit** ([[no-commit-sin-autorizacion]]).

- **Firma digital:** el sello visible tiene fondo blanco para las pruebas (`docker/firmador/sello.py`, constante `COLOR_FONDO`). Para volver al fondo transparente se borran las dos líneas del rectángulo. Hay que reconstruir el contenedor `firmador`.
- **Entregas y recepciones:** detalle y decisiones en [[entregas-y-recepciones]]. Documentación en `.Doc_Laravel_13/Documentacion Sistema/Entregas-y-Recepciones/README.md`.
  - Migración nueva `2026_12_09_122952_redisenar_entregas_y_recepciones`: borra los datos de prueba de asignaciones, entregas y recepciones.
  - Tests nuevos: `tests/Feature/Asignaciones/*`. Se adaptaron 22 archivos de test existentes.
- **Suite completa: 1114 pruebas, 1113 en verde.** La que falla viene de antes (commit ad7c2ab): `GuiaUsuarioTest` (paquete de la guía) busca el trait `BezhanSalleh\…\HasPageShield` y `PanelDeControl` usa el del fork `CapitalSafi\Shield`. Antes quedaba oculta porque fallaba primero lo de asignaciones.
- **Trampa:** el contenedor `worker` mantiene el código viejo en memoria. Tras cambiar modelos o columnas hay que correr `vendor/bin/sail artisan queue:restart` o `docker compose restart worker`; si no, los PDF fallan con columnas que ya no existen (pasó con `deleted_at`).
- Se corrió `composer dump-autoload`: el classmap optimizado apuntaba a las clases borradas.
- Pendientes:
  - Reescribir los capítulos 04 (asignación de equipos) y 05 (celulares) de la guía en `packages/capitalsafi/documentacion-sistema-icu`. Por ahora solo se corrigieron los permisos de la cabecera; el texto describe el flujo viejo.
  - Arreglar `GuiaUsuarioTest` para que acepte el `HasPageShield` del fork.
  - Pendiente por decisión del usuario (2026-12-09): si al eliminar una entrega o recepción su número puede reutilizarse. Hoy sí, porque ya no hay papelera.
  - Los permisos de Shield de AsignacionEquipo y AsigCelular que quedaron sin uso los limpia el usuario con el seeder de permisos.

- **2026-12-10, commits:**
  - Sistema: `1d1cc03` (sello), `a8a4189` (entregas y recepciones) y `704429c`. Este último son cambios del usuario: roles administrador, registrador y consultoria; 3 intentos de acceso; composer.lock.
  - Guía: `eb402bf`, `1fecc54` y `103d2b5`.
- **Test de la guía arreglado** (`1fecc54`): `GuiaUsuarioTest` acepta el `HasPageShield` del fork y lee los `custom_permissions` agrupados. Detrás del primer error estaba oculto otro, `Export:InformePersonal`. La suite `Documentacion` quedó 43/43. La suite completa no se volvió a correr; debería dar 1114/1114.
- **T6 de la guía** (`103d2b5` en `TAREAS.md`): poner al día y regenerar todos los capítulos. Instrucciones detalladas, por fases y por capítulo, en `.avance/T6-regenerar-guia.md` del paquete (local, no se versiona). Las hace otro equipo y después yo reviso en `.avance/revision/AAAA-MM-DD-T6.md`.
  - El capítulo 03 Inventario se elimina.
  - El 04 y el 05 se reescriben con el flujo Entrega → Recepción.
  - Las recetas usan URL viejas, de cuando había clusters.

- **2026-12-10, T6 de la guía cerrada:**
  - El otro equipo hizo `e692ceb`..`09108c0` y corrigió con `3942abb`.
  - Mi revisión está en `.avance/revision/2026-12-10-T6.md`. Corregí yo las dos medias que quedaban, T6-5 (eliminar y restaurar: áreas y cargos sin papelera) y T6-14 (textos del cambio de estado), en `41eca39`.
  - Pendiente baja T6-9: la captura de la pestaña «Entregas y recepciones» de la ficha del equipo.
- **2026-12-10, más commits:**
  - Guía: `1d6603f`, menú lateral plegado (un ícono por capítulo, nombre al pasar el mouse y desplegable de páginas).
  - Sistema: `9db598c`, `CambiarEstadoEquipoAction` con los textos de la recepción automática; elegir «Asignado» da un error de validación.
  - Sistema: `2e9679f`, `GuiaDemoSeeder` del equipo con software, licencias, usuarios externos y un recibo con varios equipos.
- **Sin commit, del usuario:** permisos de seguridad por pestaña (`PermisoSeguridadUsuario`, migración `2026_12_10_160944`, páginas `ManageUser*`, `UserPolicy`, `filament-shield.php` y sus tests).
  - La pestaña del usuario pasó a llamarse «Recursos».
  - El README de Entregas-y-Recepciones ya cita «Recursos» y queda con ese trabajo.
- `ff1152c`: el aviso del modal de cambio de estado salía partido en renglones (lo anotó el revisor). Ahora se lee como un solo párrafo, y también el de baja definitiva. Lo verifiqué en pantalla.
- Trampa: el contenido de un `Placeholder` (que es un `TextEntry`) va en un contenedor flex. Un `HtmlString` con texto y `<strong>` sueltos se parte en renglones; hay que envolverlo en un solo elemento (`<span class="block">`).

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull`: `vendor/bin/sail composer dump-autoload`, `vendor/bin/sail artisan migrate`, `vendor/bin/sail artisan optimize:clear`, reiniciar el worker y reconstruir el firmador (`vendor/bin/sail build firmador && vendor/bin/sail up -d firmador`).
