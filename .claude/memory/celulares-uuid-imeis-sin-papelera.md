---
name: celulares-uuid-imeis-sin-papelera
description: 2026-11-30 — celulares con id uuid automático, IMEI en texto libre (string) y sin softDeletes en todo el dominio celular; reglas de borrado
metadata:
  type: project
---

Commit 55f3ca7 (2026-11-30), pedido por el usuario:
- `celulares.id` es uuid (HasUuids); el formulario ya no pide ID. Se muestra `Celular::etiqueta` (solo marca y modelo, decisión del usuario) en lugar del id en tablas, fichas, selects y títulos.
- IMEI (commits `29620a7` y `cb228c9`): se descartó el jsonb `imeis` con TagsInput y la regla ImeisValidos. Ahora es `imei` string(100) obligatorio (igual que los demás datos técnicos), sin único ni formato; TextInput con ayuda «si son dos, sepáralos con /». Motivo: son pocos celulares, no vale la restricción.
- SIN softDeletes: celulares, asignaciones_celulares, cargadores_celulares, asignaciones_cargadores_celulares, entregas_celulares, recepciones_celulares (se editaron las migraciones originales; el usuario corre migrate:fresh --seed).
- Borrado real con protecciones: no se borra celular con asignaciones/cargadores ni asignación con entregas/recepciones (FK restrict + PreventsForceDeleteWithDependents); borrar entrega/recepción borra sus PDF y firmantes; el soft delete del usuario ya NO arrastra asignaciones: desde 2026-12-09 crea la recepción automática (origen usuario_eliminado) de sus equipos y celulares, ver [[entregas-y-recepciones]].
- 2026-12-09: el dominio de equipos (asignaciones, entregas, recepciones) también quedó sin papelera, y `fecha_ini` pasó a `fecha_inicio`.
- Firmantes siguen con papelera (son compartidos con equipos).

**Why:** el usuario dice que se registran pocos celulares y la papelera no aporta.
**How to apply:** no reintroducir SoftDeletes/withTrashed/NotTrashed en modelos de celulares; para migraciones, editar las originales en vez de crear nuevas (decisión del usuario). Relacionado: [[inventario-eliminado-crudselect]], [[no-commit-sin-autorizacion]].
