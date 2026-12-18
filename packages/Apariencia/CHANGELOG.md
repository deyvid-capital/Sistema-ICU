# Changelog

## Unreleased

- **Módulo interno (2026-12-18):** pasa a `packages/Apariencia/` del Sistema ICU con su
  historial; sin `composer.json` ni repositorio propios. Pruebas en la suite `Apariencia`.
- **Solo estilo Clásico (2026-12-18):** se quita el estilo «Suave» y el selector «Estilo» de
  «Tema» y «Texto y diseño». La migración `2026_12_18_000000_keep_only_classic_studio_skin`
  deja `classic` guardado; cualquier otro valor cae a `classic`.
- **Panel en español:** `es.json` se registra en `packageRegistered()`; como módulo interno el
  provider arranca después de los de vendor y el idioma quedaba en caché sin él.
- `canUsePersonalAppearance(?Closure)`: limita quién usa «Mi apariencia». Sin permiso, el enlace
  desaparece, la página responde 403 y se ignora la apariencia propia que haya guardado.

## v1.1.0 — 2026-11-16

### PLAN-002 — Marca centralizada (2026-11-15)

- Ruta segura de imágenes (`StudioImageProcessor`): sin SVG/ICO; recodificación
  con `spatie/image`; perfiles logo / favicon / backdrop.
- Marca en el plugin: `logo_light`, `logo_dark`, `logo_height`, `logo_plate`
  (`auto|always|never`), `favicon` + `favicon_touch`.
- API `StudioBrand` y evento `AparienciaActualizada` para auditoría de la app.
- Modo solo lectura del plugin para otros paneles (docs + test).
- Correcciones tras la revisión:
  - la placa del logo se guarda («Siempre» y «Nunca» volvían a «Automática»);
  - el icono táctil se deduce del favicon (mismo ULID) y se borra con él;
  - los favicons salen con compresión PNG máxima (180×180: de 130 KB a menos de 5 KB);
  - un archivo dañado da error en el campo, no un 500;
  - límite de megapíxeles por perfil;
  - alto del logo acotado también en `px` y `em`;
  - restablecer sin guardar no lanza el evento, y el guardado posterior se registra como «restablecido»;
  - `StudioBrand` lee los ajustes en cada petición (no se queda con valores viejos en colas).

## v1.0.0 — 2026-11-15

### PLAN-001 — Temas Capital SAFI (2026-11-15)

- Seis temas SAFI (claro+oscuro a la vez) con lienzo unificado y test de contraste WCAG AA.
- Estilos reducidos a **Clásico** y **Suave**; fondos solo sólido e imagen; sin vidrio/neón/aurora.
- Editor por pestañas (Tema, Colores, Texto y diseño, Marca, Perfiles) con vista previa fija.
- Botón primario en tono 700/800 con texto blanco; ToggleButtons excluidos de esa regla.
- Placa clara detrás del logo en modo oscuro (`logo_plate`, activa por defecto).
- Badges de ancho natural e ícono en línea; placeholders con color de texto secundario.
- Sin organizador del sidebar; `user_skins` → `allow_personal`.
- Traducciones y README al día con el nuevo modelo.
- Modal Filament al restablecer (sin `confirm()` nativo); ToggleButtons no quedan negros tras reset.
- Sin CI/Dependabot heredados (`.github` eliminado); docs y remotes sin vínculo a upstream.

### Base Capital SAFI

- Paquete `capitalsafi/filament-apariencia` (namespace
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

## Notas históricas

Registro anterior del paquete (skins, perfiles, instalador, tests). Se conserva
solo como contexto; el producto actual es el de las secciones Unreleased /
Capital SAFI arriba.
