# Skill: portar una personalización del Sistema ICU al plugin

1. Anotar en `../INVENTARIO-ICU.md` el archivo de la app, qué hace y el destino.
2. Escribir la versión del plugin **sin `use App\...`**: lo que dependa del proyecto
   entra por config, opción del plugin (`src/Concerns/Plugin/`) o closure.
3. Test PHPUnit en `tests/CapitalSafi/` con el fixture `tests/Fixtures/SafiPanel`
   (tiene la forma del ICU: cluster en grupo, cluster oculto abierto desde el menú de
   usuario, pantallas ocultas, escritorio con widgets). Si falta un caso, agregarlo al
   fixture.
4. En la app: usar la pieza del plugin, borrar la copia y adaptar sus tests.
5. `verificar.md` completa (paquete + tests de la app relacionados).
6. Línea en `../CAMBIOS.md`.
