# Changelog

## Unreleased (fork Capital SAFI)

### PLAN-001 — Temas Capital SAFI (2026-11-15)

- Seis temas SAFI (claro+oscuro a la vez) con lienzo unificado y test de contraste WCAG AA.
- Estilos reducidos a **Clásico** y **Suave**; fondos solo sólido e imagen; sin vidrio/neón/aurora.
- Editor por pestañas (Tema, Colores, Texto y diseño, Marca, Perfiles) con vista previa fija.
- Botón primario en tono 700/800 con texto blanco; ToggleButtons excluidos de esa regla.
- Placa clara detrás del logo en modo oscuro (`logo_plate`, activa por defecto).
- Badges de ancho natural e ícono en línea; placeholders con color de texto secundario.
- Sin organizador del sidebar; `user_skins` → `allow_personal`.
- Traducciones y README al día con el nuevo modelo.

### Base del fork

- Fork renombrado a `capitalsafi/filament-apariencia` (namespace
  `CapitalSafi\Apariencia`, plugin `AparienciaPlugin`, rutas `/apariencia` y
  `/mi-apariencia`). Se conservan las tablas `studio_*` y el grupo `studio`.
- Traducción completa al español (`resources/lang/es.json`).
- Lato embebida como fuente por defecto, sin internet; las fuentes de Google
  siguen disponibles.
- `user_id` como texto: admite usuarios con ID entero, UUID y ULID. Antes, en
  PostgreSQL, la consulta fallida abortaba la transacción del request.
- Barra superior activable desde el editor; el menú de usuario (con el selector
  de modo claro/oscuro) se mueve con ella.
- Subida de favicon con respaldo al favicon del panel.
- Color de íconos y de resaltado del ítem activo del sidebar, por modo.
- Las imágenes reemplazadas, quitadas o restablecidas se borran del disco si
  ningún perfil ni usuario las usa; comando `apariencia:limpiar`.
- Validación de tipo y tamaño de imágenes y de rutas dentro de su carpeta.
- El editor global aparece en el menú de usuario («Apariencia del panel»).
- Documentación en español (README y `docs/MANTENIMIENTO.md`).

## Historial del paquete original (filamizer/filamizer)

## Unreleased

- Pin CI actions to verified commit hashes, restrict token permissions and add
  scheduled dependency auditing, Dependabot updates and a security policy.

- Use `capitalsafi/filament-apariencia` as the Composer package and asset vendor identity.

- License Apariencia under MIT, copyright 2026 Mohamed Abdallah.

- Rename the public package, PHP namespace, installer, configuration, asset and
  view paths to Apariencia while retaining persisted settings/profile identifiers.
- Add refreshed Apariencia listing artwork and development-upgrade instructions.

- Establish an independent Apariencia package and PHP namespace.
- Remove branded presets and warm neutral palette; use Royal Indigo defaults.
- Include independent light/dark appearance, five skins, backgrounds, typography,
  sidebar customization, shared profiles and personal profiles.
- Require explicit authorization for shared editing and use panel authentication
  for personal appearance ownership.
- Include a scoped installer, Testbench tests, CI and generic integration docs.
