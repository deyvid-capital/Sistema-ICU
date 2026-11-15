# Avance — PLAN-001 (temas Capital SAFI)

Plan: `../.agente/planes/PLAN-001-temas-safi.md` · Reglas: `../.agente/README.md`

Estados: `libre` → `en curso` → `por revisar` → `hecha` (solo el revisor) · `bloqueada`

| Tarea | Qué | Estado | Responsable | Depende de | Revisión |
|---|---|---|---|---|---|
| T0 | Identidad git, commit base, decisiones D1–D4 | libre | Vladimir | — | — |
| T1 | `theme.css` de la app compatible con el plugin | libre | — | T0 | — |
| T2 | Quitar el «Organizador del sidebar» | libre | — | T0 | — |
| T3 | Temas completos (claro + oscuro) y selector de tema | bloqueada | — | T2, D1, D3 | — |
| T4 | Definir los 6 temas SAFI + test de contraste | bloqueada | — | T3 | — |
| T5 | Revisión de estilos en claro y oscuro | bloqueada | — | T4, D2 | — |
| T6 | Retirar el tema antiguo de la app | bloqueada | — | T5, D4 (confirmación) | — |
| T7 | Cierre: docs, traducciones, versión | bloqueada | revisor | T6 | — |

## Decisiones

| # | Tema | Respuesta | Fecha |
|---|---|---|---|
| D1 | Color propio del sidebar por tema | pendiente (defecto: sí) | |
| D2 | Estilos disponibles | pendiente (defecto: Clásico, Suave, Minimalista) | |
| D3 | Eliminar presets genéricos | pendiente (defecto: sí) | |
| D4 | Retirar «Tema y colores» de la app | pendiente (defecto: sí, al final) | |

## Registro por tarea

Al tomar o entregar una tarea, añade aquí una entrada (lo más nuevo arriba):

```
### T? — título · quién · fecha
Estado: en curso | por revisar
Archivos tocados:
Verificación: (salida de tests, rutas de capturas)
Notas / dudas:
```

### Línea base · Claude Code · 2026-11-15
Paquete: 28 tests en verde. App: 211/214 en `tests/Feature/Filament`
(fallan 3 de `TemaColoresRenderTest`, esperado hasta T6). Nada commiteado.
