# A1. Subir los commits pendientes

Revisado el 2026-12-18 (solo lectura; el push lo hace el usuario).

## Resultado

Los dos commits que pedía A1 **ya están en GitHub**. No hace falta `git push` de esos dos.

| Repo | Rama | HEAD local | `origin/main` | ¿Pendiente? |
|---|---|---|---|---|
| Sistema ICU | `main` | `2d89108` Centro de Informes: descarga en PDF… | `2d89108` | No |
| Guía (`packages/capitalsafi/documentacion-sistema-icu`) | `main` | `de5e827` Centro de Informes: descarga en PDF | `de5e827` | No |

Los otros tres paquetes también están alineados con su `origin/main` y sin cambios locales:

| Paquete | HEAD |
|---|---|
| `filament-apariencia` | `c39a13f` (merge; incluye `7ac694b`) |
| `filament-breezy` | `5eee2f7` |
| `filament-shield` | `e342fb7` |

Apariencia ya no está divergente: el `git pull` que falló por ramas divergentes quedó resuelto con el merge `c39a13f`.

## Lo que sí hay ahora en el repo del sistema (no es A1)

```
## main...origin/main
M  app/Filament/Resources/Users/Tables/UsersTable.php
?? Docs/Modulos-Internos/
```

- `UsersTable.php`: un cambio staged (`->button()` → `->hiddenLabel()`). **No mezclarlo** con los commits de módulos.
- `Docs/Modulos-Internos/` está sin trackear. Conviene commitearlo (o dejarlo) **antes** del paso 1, para que el plan viaje con el repo.

## Nota

La bitácora `.claude/memory/cambios-sistema-2026-12-18.md` todavía dice que la guía (`de5e827`) está «sin push». Eso ya no es cierto.
