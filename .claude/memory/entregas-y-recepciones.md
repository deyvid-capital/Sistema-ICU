---
name: entregas-y-recepciones
description: 2026-12-09 — equipos y celulares solo con Entrega y Recepción; la asignación es interna y la escribe GestorAsignaciones; decisiones del usuario y trampas
metadata:
  node_type: memory
  type: project
  originSessionId: aa95679c-0118-421b-8a68-9957d8768209
  modified: 2026-12-09T16:47:30.749Z
---

El 2026-12-09 el usuario pidió simplificar: el flujo de 3 pasos (asignación → entrega → recepción) pasó a 2 (**entrega → recepción**), para equipos y celulares. Pidió algo mantenible, escalable y con validaciones contra errores humanos. Aprobó una migración nueva (no editar las originales esta vez) y borrar los datos de prueba.

Decisiones que tomó o aprobó:
- La asignación queda solo por dentro y el menú «Asignaciones» desaparece. Se borraron AsignacionEquipoResource, AsigCelularResource, sus policies, AsignacionEquipoWorkflow, SincronizarAsignacionEquipo y las reglas Equipo/CelularDisponibleParaAsignacion.
- fecha_inicio = fecha de la entrega y fecha_fin = fecha de la recepción. Solo las escribe `App\Services\Asignaciones\GestorAsignaciones` (variantes AsignacionesEquipo y AsignacionesCelular).
- Fuera `motivo` y `observaciones` de la asignación (no servían para nada).
- Cierres automáticos (Baja, cambio de estado del equipo, usuario a la papelera) **crean la recepción**, con `origen` (enum OrigenRecepcion), para que toda entrega tenga su recepción.
- Accesorios de equipo en JSON con el enum AccesorioEquipo; la recepción verifica cuáles vuelven.
- Equipos también sin papelera, igual que celulares.

Reglas y arquitectura documentadas en `.Doc_Laravel_13/Documentacion Sistema/Entregas-y-Recepciones/README.md`.

**Why:** en la práctica cada entrega tiene su recepción, y la asignación separada solo duplicaba datos y dejaba que las fechas no coincidieran.

**How to apply:**
- Nunca crear ni modificar asignaciones, entregas o recepciones con create()/update() fuera del gestor (salvo en factories y seeders, y siempre con fechas coherentes).
- Para un dispositivo nuevo, extender GestorAsignaciones (pasos en la sección 5 del README).
- Trampa: en Filament, una regla-closure va envuelta en otra closure (`->rule(fn (): Closure => CamposDeAsignacion::regla(...), $condicion)`). Pasarla directa hace que Filament la evalúe con inyección de dependencias.
- Trampa: la base de datos tiene índices únicos parciales y CHECK de fechas. Las factories que crean dos asignaciones activas del mismo equipo fallan con QueryException.
- «Reasignar todo» solo reabre recepciones con origen baja_colaborador creadas después de la última Baja.

Relacionado: [[celulares-uuid-imeis-sin-papelera]], [[cambios-sistema-2026-12-09]].
