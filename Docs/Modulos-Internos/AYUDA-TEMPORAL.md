# Ayuda temporal: tareas en paralelo (se borra al terminar)

Instrucciones para que el usuario, u otro agente (Cursor), adelante trabajo mientras Claude
mueve los módulos. **Se borra este archivo y la carpeta `ayuda/` al cerrar el plan.**

## Reglas para no chocar con Claude

Mientras Claude trabaja:

1. **No correr pruebas** (`artisan test`, suites, `guia:capturar`). La base de pruebas es
   compartida y dos corridas a la vez se rompen entre sí.
2. **No tocar** `composer.json`, `composer.lock`, `vendor/`, `bootstrap/providers.php`,
   `phpunit.xml`, `.gitignore`, `resources/css/filament/admin/theme.css` ni nada dentro de
   `packages/`. Tampoco correr `composer` ni `pnpm run build`.
3. **No hacer commits** en el repo del sistema. Claude hace un commit por módulo.
4. **Solo escribir resultados en `Docs/Modulos-Internos/ayuda/`**: un archivo por tarea, con
   el nombre de la tarea (por ejemplo `ayuda/A2-pruebas-apariencia.md`).
5. Leer, buscar y mirar el sistema en el navegador está permitido.

## Tareas

Marca `[x]` al terminar y deja el resultado en `ayuda/`.

### A1. Subir los commits pendientes (usuario) — **primero, antes que todo**

- [ ] `cd /proyectos/Sistema-ICU && git push` (commit `2d89108`, PDF del Centro de Informes).
- [ ] `cd packages/capitalsafi/documentacion-sistema-icu && git push` (commit `de5e827`).

Así queda una copia en GitHub antes de mover nada.

### A2. Inventario de pruebas de Apariencia, Breezy y Shield

Hoy cada paquete tiene `tests/` que corre aislado con testbench. Al pasar a módulo, esas
pruebas tienen que correr con la app.

Para cada paquete (`packages/capitalsafi/filament-apariencia`, `filament-breezy`,
`filament-shield`), sin ejecutar nada, solo leyendo:

- [ ] Listar los archivos de `tests/` y cuántas pruebas hay en cada uno.
- [ ] Marcar cuáles dependen de testbench (`Orchestra\Testbench`, `TestCase` propio,
      `defineEnvironment`, `getPackageProviders`) y qué configuran ahí.
- [ ] Marcar cuáles usan Pest (`it(`, `test(`, `uses(`): el sistema usa **PHPUnit** y hay que
      convertirlas.
- [ ] Marcar cuáles ya están cubiertas por pruebas del sistema (buscar en `tests/` del sistema
      la misma funcionalidad).

Resultado: `ayuda/A2-pruebas-<paquete>.md` con una tabla: archivo, nº de pruebas,
testbench (sí/no), Pest (sí/no), ¿ya cubierta? (sí/no/parcial), propuesta (mover / convertir
/ descartar).

### A3. Usos de las fachadas sin `use`

Breezy y Shield declaraban alias globales (`FilamentBreezy`, `FilamentShield`).

- [ ] Buscar en `app/`, `resources/views/`, `config/`, `routes/`, `database/`, `tests/` y
      `packages/` usos de `FilamentBreezy::` y `FilamentShield::` **sin** su `use` completo
      (`CapitalSafi\Breezy\Facades\FilamentBreezy`, `CapitalSafi\Shield\Facades\FilamentShield`),
      incluido `@php` o `{{ }}` en Blade.

Resultado: `ayuda/A3-fachadas.md` con archivo:línea, o «ninguno».

### A4. Referencias a las rutas viejas en memoria, skills y documentos

- [ ] Buscar `packages/capitalsafi`, `vendor/capitalsafi`, `vendor/deyvid-capital` y
      `documentacion-sistema-icu` en `.claude/` (memoria y skills), `.cursor/`, `.agents/`,
      `AGENTS.md`, `CLAUDE.md`, `Docs/` (menos `Docs/Modulos-Internos/`) y `README.md`.

Resultado: `ayuda/A4-referencias.md` con archivo:línea y la ruta nueva que corresponde
(ver la tabla «Nombres de las carpetas» en el [README](README.md)). **No editar los
archivos**: Claude los actualiza en el cierre.

### A5. Fotos de cómo se ve hoy (usuario, en el navegador)

Para comparar después de mover cada módulo. Capturas de pantalla normales, guardadas en
`ayuda/capturas-antes/`:

- [ ] `/guia`: portada, un capítulo abierto y el menú plegado.
- [ ] Apariencia: la pantalla de ajustes de apariencia y el panel con el tema aplicado.
- [ ] Mi perfil: datos, dos pasos (2FA), passkeys y sesiones.
- [ ] Login con el paso del código de 2FA.
- [ ] Roles y permisos: lista de roles y un rol abierto con sus grupos de permisos.

### A6. Revisión de la documentación del plan

- [ ] Leer `README.md` y los cuatro documentos de esta carpeta, y anotar en
      `ayuda/A6-observaciones.md` lo que no se entienda, falte o esté mal (por ejemplo, un
      nombre de carpeta que prefieras distinto). **Mejor antes de que Claude llegue a ese
      módulo.**

## Cómo lo usa Claude

Antes de mover cada módulo, Claude lee `ayuda/` y usa lo que haya: A2 para mover las pruebas,
A3 para los alias, A4 en el cierre y A5 para comparar las pantallas.
