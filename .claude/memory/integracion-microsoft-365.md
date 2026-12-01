---
name: integracion-microsoft-365
description: "Integración de solo lectura con Microsoft Graph (licencias M365), implementada 2026-11-30 desde Docs/Integracion-MicrosoftTenant; decisiones no obvias y trampas"
metadata:
  node_type: memory
  type: project
  originSessionId: a1efd7c3-0022-4ddf-ba47-95455763acf0
  modified: 2026-11-30T16:38:45.122Z
---

Implementada el 2026-11-30 (fases 1–5 del plan `Docs/Integracion-MicrosoftTenant/plan-integracion-microsoft-tenant.md`), sin commit al terminar la sesión.

Piezas: páginas `Configuracion/Pages/Microsoft365` y `SincronizacionLicencias` (permisos `View:Microsoft365`, `View:SincronizacionLicencias`, creados por migración), servicios en `app/Services/MicrosoftGraph`, trabajo `SincronizarLicenciasMicrosoftJob`, comando `microsoft:sincronizar-licencias` (programado 02:30 La Paz), mapa de nombres SKU en `database/data/microsoft-sku-nombres.php`.

Decisiones tomadas por mí (el plan no las fijaba):
- Migraciones **nuevas** (add columns), no editadas las originales.
- La corrida escribe con query builder: así no dispara cupo (`EnforcesLicenciaCupo`/Halt), notificaciones ni activity log por fila.
- Si una página de usuarios falla no se puede «seguir con la siguiente» (no hay nextLink): la corrida para y queda parcial.
- `.env` MSGRAPH_* solo se usa si la fila está inactiva **y** MSGRAPH_ACTIVO=true.
- Certificado guardado cifrado con APP_KEY en disco `local` (`microsoft-graph/`), JWT RS256 + x5t.
- Conflicto de graph_user_id = incidencia error (deja la corrida parcial); usuario sin ficha = aviso.

**Trampas:**
- `$response->json('@odata.nextLink')` lee la clave como anidada por el punto; usar `$response->json()['@odata.nextLink']`.
- `GraphClient` y `GraphTokenProvider` llevan `#[Scoped]`: sin eso cada servicio recibía otra instancia sin conexión.
- En tests, `Http::fake()` acumula stubs y gana el primero; el trait `tests/Feature/MicrosoftGraph/FalsificaMicrosoftGraph` lo registra una vez.
- `Radio::options(Enum::class)` entrega el enum, no el string.

Relacionado: [[suite-completa-verde]], [[dashboard-widgets]]
