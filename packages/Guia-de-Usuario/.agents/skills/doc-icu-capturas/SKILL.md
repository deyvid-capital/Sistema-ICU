---
name: doc-icu-capturas
description: "Usar al generar, agregar o actualizar capturas de pantalla de la guía de usuario del Sistema ICU (plugin documentacion-sistema-icu): escribir la receta capturas.mjs de un capítulo, correr guia:capturar, ampliar los datos ficticios de GuiaDemoSeeder o diagnosticar una captura que falla o quedó vieja."
---

# Plugin de documentación: capturas

Las capturas **nunca se sacan a mano** y **nunca muestran ni modifican datos reales**. Las
toma Chrome (Puppeteer) contra una copia temporal del sistema que usa una base aparte con
datos ficticios. Solo se hace en desarrollo.

## Cómo funciona

```text
vendor/bin/sail artisan guia:capturar [capitulo…] [--sin-preparar]
  ├─ crea y reconstruye la base guia_demo        (guia:preparar-demo + GuiaDemoSeeder)
  │     base, seeder y usuario salen de config/documentacion-icu.php (`demo`)
  ├─ levanta una copia del sistema en 127.0.0.1:8090 apuntando a guia_demo
  │     caché en memoria, cola síncrona, correo desactivado
  ├─ scripts/capturar.mjs entra con el usuario de demostración
  └─ por cada capítulo ejecuta su receta y guarda img/<archivo>.webp
```

- Sin argumentos toma todos los capítulos; con nombres, solo esos.
- `--sin-preparar` reutiliza la base tal como quedó: más rápido mientras ajustas una
  receta. Sin esa opción la base se reconstruye, así que las capturas son repetibles.
- Ventana de 1440×900, modo claro, WebP con calidad 85.

## Seguridad: lo que no se toca

- `guia:preparar-demo` borra todas las tablas de la base conectada. Antes comprueba que el
  entorno sea `local`, que la base conectada sea la de demostración configurada y que su
  nombre contenga «demo». **No quites ni debilites esa
  comprobación**, ni la del seeder, que se niega a sembrar otra base.
- No apuntes el servidor de demostración a la base de desarrollo "para probar".
- No copies datos reales al seeder: ni nombres, ni correos, ni service tags.
- Después de capturar, la base de desarrollo debe seguir igual. Si tienes dudas, cuenta
  usuarios y equipos antes y después.

## La receta de un capítulo

`docs/<capitulo>/capturas.mjs` exporta una lista (mira las de `inicio` y `equipos` como
ejemplo):

```js
export default [
    {
        archivo: 'registrar-01',              // -> img/registrar-01.webp
        ir: '/admin/equipos',                 // si falta, sigue en la pantalla anterior
        resaltar: 'Nuevo equipo',             // marco rojo sobre ese texto
    },
    {
        archivo: 'registrar-02',
        pasos: async (page, guia) => {
            await guia.clic('Nuevo equipo');
            await guia.escribir('#form\\.service_tag', 'DEMO-0042');
        },
        resaltar: ['Service tag', 'Crear'],   // varios: marcos numerados 1, 2…
        completa: true,                       // la página entera, no solo lo visible
    },
];
```

| Campo | Uso |
|---|---|
| `archivo` | Nombre sin extensión: `<pagina>-<nn>` |
| `ir` | Ruta a abrir. Sin él, continúa donde quedó la captura anterior |
| `pasos` | Interacción previa. Ayudas: `guia.clic(texto \| {selector})`, `guia.escribir(selector, texto)`, `guia.esperar()` |
| `resaltar` | Texto visible exacto, `{ selector }`, o una lista |
| `completa` | Captura todo el alto de la página |
| `sinSesion` | Pantalla pública, como el inicio de sesión |

## Buenas recetas

- **Una captura muestra una cosa.** Resalta lo que el texto de la guía menciona en ese
  paso, no más de tres elementos.
- **Texto exacto.** `resaltar: 'Nuevo equipo'` debe coincidir con la pantalla, con
  mayúsculas y acentos. Si hay dos elementos con el mismo texto, usa `{ selector }`.
- **Buscador de la tabla, no el global.** Para buscar en un listado usa
  `.fi-ta-search-field input` (y resalta `.fi-ta-search-field`). `input[type="search"]`
  suele acertar primero el buscador global del panel.
- **Orden pensado.** Las capturas de un capítulo comparten sesión y página. Aprovecha
  omitir `ir` para seguir un flujo; pon `ir` cuando necesites empezar limpio.
- **No dejes el sistema a medias.** Si una receta crea o borra algo, las siguientes lo
  verán. Prefiere capturar el formulario lleno sin guardar, salvo que el paso sea el
  resultado.
- **Espera, no adivines.** Tras una acción que carga datos usa `guia.esperar()`; no pongas
  pausas fijas.
- **Sin datos que cambian solos.** Nada de "hace 3 minutos" ni la fecha de hoy: el seeder
  usa fechas fijas y `guia:capturar` detiene el reloj (`GUIA_FECHA_FIJA` /
  `documentacion-icu.demo.fecha`) para que los DatePicker salgan iguales. El servidor de
  capturas usa `SESSION_EXPIRE_ON_CLOSE` para que una fecha fija en el pasado no
  invalide la cookie de sesión en el navegador. **No** escribas la fecha a mano en el
  formulario: abre el calendario y estropea la captura.
- **Mira cada imagen.** En `.avance/<tarea>.md` anota "Capturas vistas una por una: sí"
  antes de dar la tarea por hecha.
- Los flujos difíciles (firma digital, subida de archivos, descargas) se resuelven con
  `pasos` a medida; si uno no se puede automatizar, dilo en el informe en vez de sacar la
  captura a mano.

## Datos ficticios

Viven en `database/seeders/GuiaDemoSeeder.php` del **Sistema ICU** (no en el plugin,
porque usa los modelos del sistema). Cada capítulo agrega **su propio método**
`sembrar<Capitulo>()`, llamado desde `run()`, y no toca los datos de otros capítulos: así
varios agentes pueden trabajar a la vez.

- Al documentar un módulo nuevo, agrega ahí los datos que sus pantallas necesitan: los
  suficientes para que un listado se vea real (8 a 12 filas) y cubra los estados que la
  guía menciona.
- Nombres y correos inventados y verosímiles, con dominio `example.com`.
- Usa las factories de los modelos; fechas relativas a la constante fija del seeder.
- No cambies lo que ya existe sin regenerar las capturas de los capítulos que lo usan: se
  moverían todas.

## Después de capturar

1. **Mira cada imagen nueva.** Comprueba que el marco está donde debe, que no quedó un
   aviso tapando la pantalla ni un menú a medio abrir, y que no hay nada real.
2. Corre los tests del paquete (`--testsuite=Documentacion`): toda captura citada existe y ninguna sobra.
3. Revisa `git status`: solo deben cambiar las imágenes que esperabas. Si cambiaron
   capturas de otro capítulo, algo en los datos o en la pantalla se movió; averigua qué.
4. Las imágenes se versionan en el repositorio del plugin.

## Problemas comunes

| Síntoma | Causa | Solución |
|---|---|---|
| "No se encontró en pantalla" | El texto de `resaltar` o `clic` no coincide | Copiar el texto exacto o usar `{ selector }` |
| No se pudo iniciar sesión | La base no se preparó o el usuario de demostración cambió | Correr sin `--sin-preparar` |
| El servidor de demostración no responde | El puerto 8090 del contenedor está ocupado | Cerrar el proceso que lo usa |
| Marcos encimados | Dos objetivos contiguos | Resaltar uno solo o separar en dos capturas |
| La captura sale cortada | El contenido es más alto que la ventana | `completa: true` |
| Una captura quedó vieja | Cambió la pantalla del sistema | Volver a correr el capítulo |
| Cambió el aspecto del sistema (tema, menú, logo) | Las capturas de capítulos distintos se ven como dos sistemas | Regenerar **todas**: `guia:capturar` sin argumentos, y un commit solo de imágenes |
| Muchas capturas seguidas fallan con "Navigation timeout" | El servidor de demostración quedó bloqueado | `guia:capturar` descarta la salida del servidor a propósito (`disableOutput()`): si se guarda y nadie la lee, el búfer se llena y el servidor se cuelga hacia la captura 12. No quitarlo |
| Sale el menú lateral descolocado | Se usó `fullPage` de Puppeteer | Usar `completa`, que agranda la ventana |
