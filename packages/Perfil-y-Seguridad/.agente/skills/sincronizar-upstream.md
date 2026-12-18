# Skill: traer cambios del Breezy original

El paquete cambia de namespace, así que **no se hacen merges** del original (D8).
Se revisa qué cambió y se trae a mano lo que sirva, sobre todo correcciones de
seguridad.

## 1. Ver qué hay nuevo

El módulo ya no tiene git propio (2026-12-18). Para comparar, clonar el original
aparte, fuera del proyecto:

```sh
git clone https://github.com/jeffgreco13/filament-breezy.git /tmp/breezy-original
cd /tmp/breezy-original
git fetch --tags
git log --oneline <ultimo-revisado>..origin/3.x -- src resources database composer.json
```

El último commit revisado del original se anota abajo, en «Registro».
Para ver solo PHP y vistas, sin ruido de CI ni dependencias JS:

```sh
git diff <ultimo-revisado>..origin/3.x --stat -- src resources/views database
```

## 2. Decidir

| Tipo de cambio | Qué hacer |
|---|---|
| Seguridad (2FA, passkeys, sesiones, validación) | Traer siempre. Tarea propia, prioridad alta. |
| Compatibilidad con Filament/Laravel nuevo | Traer cuando la organización suba de versión. |
| Funcionalidad nueva | Anotar como observación; Vladimir decide. |
| CI, Dependabot, JS de passkeys | Normalmente no; revisar si toca `resources/dist`. |
| Traducciones | Traer solo `es` y `en`. |

## 3. Traer

```sh
git cherry-pick -n <sha>      # sin commit, para ajustar el namespace
grep -rln "Jeffgreco13\\\\FilamentBreezy" src tests | xargs sed -i 's/Jeffgreco13\\FilamentBreezy/CapitalSafi\\Breezy/g'
```

Resolver conflictos a mano: en un archivo que el plugin ya personalizó, manda lo propio y
se agrega solo la corrección. Correr la skill `verificar.md` completa.

## 4. Registrar

- Línea en `../CAMBIOS.md`: «Upstream `<sha>`: qué se trajo y por qué».
- Actualizar «Registro» de esta skill.

## Registro

| Fecha | Último commit del original revisado | Notas |
|---|---|---|
| 2026-11-22 | `fca79a6` (`3.x`; `v3.2.8` + 16) | Base del fork. Los 16 commits tras `v3.2.8` son CI y JS. |
