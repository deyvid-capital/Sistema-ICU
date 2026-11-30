---
name: celulares-uuid-imeis-sin-papelera
description: 2026-11-30 — celulares con id uuid automático, hasta 2 IMEI (jsonb único) y sin softDeletes en todo el dominio celular; reglas de borrado
metadata:
  type: project
---

Commit 55f3ca7 (2026-11-30), pedido por el usuario:
- `celulares.id` es uuid (HasUuids); el formulario ya no pide ID. Se muestra `Celular::etiqueta` (marca modelo · IMEI …) en lugar del id en tablas, fichas, selects y títulos.
- `imei` → `imeis` jsonb único, de 1 a 2 IMEI de 15 dígitos, guardados ordenados; TagsInput + regla `App\Rules\ImeisValidos`.
- SIN softDeletes: celulares, asignaciones_celulares, cargadores_celulares, asignaciones_cargadores_celulares, entregas_celulares, recepciones_celulares (se editaron las migraciones originales; el usuario corre migrate:fresh --seed).
- Borrado real con protecciones: no se borra celular con asignaciones/cargadores ni asignación con entregas/recepciones (FK restrict + PreventsForceDeleteWithDependents); borrar entrega/recepción borra sus PDF y firmantes; el soft delete del usuario ya NO arrastra asignacionesCelulares.
- Firmantes siguen con papelera (son compartidos con equipos).

**Why:** el usuario dice que se registran pocos celulares y la papelera no aporta.
**How to apply:** no reintroducir SoftDeletes/withTrashed/NotTrashed en modelos de celulares; para migraciones, editar las originales en vez de crear nuevas (decisión del usuario). Relacionado: [[inventario-eliminado-crudselect]], [[no-commit-sin-autorizacion]].
