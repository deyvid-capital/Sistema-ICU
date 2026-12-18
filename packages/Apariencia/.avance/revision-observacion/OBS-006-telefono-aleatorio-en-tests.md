# OBS-006 — Test intermitente por teléfono aleatorio · Claude Code · 2026-11-15
Severidad: baja
Dónde: app — `database/factories/UserFactory.php:37` (`fake()->phoneNumber()`) y
`UserForm.php` (campo `telefono` con `->tel()`).
Qué pasa: Faker genera a veces formatos de EE. UU. que no pasan la validación
`->tel()`; `BajaDesdeUsuarioDesactivaAccesosTest` falla de forma aleatoria.
No tiene relación con el plugin.
Propuesta: en la fábrica, `fake()->numerify('7###-####')` (formato local).
Estado: resuelta — `UserFactory` usa `fake()->numerify('7###-####')` (formato local).
