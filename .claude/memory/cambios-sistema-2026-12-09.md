---
name: cambios-sistema-2026-12-09
description: "Bitácora 2026-12-09: sello de firma con fondo blanco y rediseño Entrega → Recepción (sin Asignaciones) para equipos y celulares; suite 1113/1114; pendientes"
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

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull`: `vendor/bin/sail composer dump-autoload`, `vendor/bin/sail artisan migrate`, `vendor/bin/sail artisan optimize:clear`, reiniciar el worker y reconstruir el firmador (`vendor/bin/sail build firmador && vendor/bin/sail up -d firmador`).
