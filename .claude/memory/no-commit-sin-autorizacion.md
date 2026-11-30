---
name: no-commit-sin-autorizacion
description: No hacer commits hasta que el usuario lo pida explícitamente; él revisa los archivos modificados antes
metadata:
  node_type: memory
  type: feedback
  originSessionId: 33e22bc8-c914-4bee-aa89-8b95ca7e66f4
  modified: 2026-11-30T01:43:07.258Z
---

Desde el 2026-11-29 el usuario quiere revisar los archivos modificados en el working tree antes de cualquier commit. No hacer `git commit` (ni de código ni de memoria/bitácora) hasta que diga que lo haga.

**Why:** quiere ver los cambios sin commitear para revisarlos él mismo.
**How to apply:** al terminar una tarea, dejar los cambios sin commit, listar los archivos tocados y esperar su orden. Relacionado: [[commits-sin-co-authored-by]].
