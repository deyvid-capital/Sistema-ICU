# OBS-004 — Los ajustes guardados en desarrollo no son los por defecto · Claude Code · 2026-11-15
Severidad: baja
Dónde: base de datos local, tabla `settings`, grupo `studio`.
Qué pasa: están en `preset = royal_indigo`, primario `#4F46E5`, fuente Inter y
tamaño `sm`. El 2026-11-09 se habían dejado en Capital SAFI / Lato / `md`. Por
eso las capturas de T1 y T2 salen en morado y con Inter. No es un fallo de
código: alguien aplicó el perfil «Pruebas anteriores (Royal Indigo)» o cambió
los valores a mano.
Propuesta: antes de las capturas de T3 en adelante, restablecer por defecto
desde el editor (o confirmar con Vladimir que quiere mantener esos valores).
El registro de T1 dice «`font_size` restaurado a `sm`»; el valor por defecto es `md`.
Estado: resuelta — 2026-11-15 Auto restableció defaults (Capital SAFI / Lato / `md`) antes de capturas T3
