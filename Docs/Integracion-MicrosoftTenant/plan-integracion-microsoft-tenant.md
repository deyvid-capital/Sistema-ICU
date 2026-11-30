# Especificación técnica: sincronización de licencias Microsoft 365 en ICU

## 1. Objetivo

ICU lee, en solo lectura, el catálogo de licencias de Microsoft 365 y las licencias asignadas a cada usuario del dominio `@capitalsafi.com`. Esos datos se guardan en las tablas que el sistema ya usa: `licencias` y `licencias_usuarios`.

El administrador:

- cambia la conexión con Microsoft desde **Configuración**, sin editar código ni `.env`;
- lanza la sincronización cuando quiera;
- ve si terminó bien, si terminó a medias o si falló, qué se creó, qué se actualizó, qué se desactivó y qué quedó sin emparejar;
- sigue pudiendo asignar una licencia a un usuario mientras corre la sincronización.

ICU no asigna, quita ni modifica licencias en Microsoft.

## 2. Fuera de alcance

- Fechas de vencimiento, suscripciones contractuales y recordatorios. Graph no entrega la fecha del contrato y ICU no la va a guardar.
- Tablas paralelas `license_skus`, `license_subscriptions` y `user_license_assignments`. No se crean.
- Crear usuarios de ICU a partir de Microsoft. Un buzón no trae carnet, área, cargo ni rol.
- Escribir en Graph (`POST`, `PATCH`, `DELETE`).
- Reemplazar el nombre, el carnet o el correo de un usuario que ya existe en ICU.
- Sincronización incremental. Con el tamaño del tenant basta una lectura completa.

## 3. Decisiones

1. Se amplían `licencias` y `licencias_usuarios`. El panel, el cupo, los PDF y la ficha del usuario siguen leyendo esas tablas.
2. La clave de una licencia de Microsoft es `graph_sku_id` (`skuId`). Nunca el nombre amigable.
3. Si la licencia ya existe, se actualiza esa fila. No se crea otra con el mismo SKU.
4. El nombre, la categoría y la descripción los controla ICU. Graph no los pisa después de creados.
5. Las cantidades, el estado técnico y los planes de servicio los controla Graph y sí se actualizan en cada corrida.
6. Las credenciales viven en una sola fila, cifradas, editables en Configuración. El mismo criterio que el correo SMTP (`mail_settings`).
7. La sincronización no bloquea el uso del panel. No hay un candado de tabla ni una transacción que envuelva toda la corrida.
8. Un fallo de un usuario o de una licencia no aborta el resto. Solo un fallo de autenticación o de permiso detiene toda la corrida.
9. Lo que no vino en una lectura fallida no se interpreta como “ya no existe”.

## 4. Credenciales, en el panel

Pantalla nueva en el cluster **Configuración**, junto a Correo y Firma digital: **Microsoft 365**.

Una sola fila en `graph_settings`. Si `activo` es falso, no se pide token y no se encola ningún trabajo.

| Campo | Qué es | Cómo se guarda |
|---|---|---|
| `activo` | Usa esta configuración | booleano |
| `tenant_id` | Id del tenant de Entra | uuid, obligatorio si está activo |
| `client_id` | Id de la App Registration de ICU | uuid, obligatorio si está activo |
| `dominio` | Filtro de usuarios. Inicial: `capitalsafi.com` | texto, sin `@`, en minúsculas |
| `modo_credencial` | `certificado` o `secreto` | enum |
| `certificado_ruta` | Ruta interna del archivo subido | no la escribe el administrador |
| `certificado_nombre` | Nombre original, solo para mostrar | texto |
| `certificado_huella` | Thumbprint calculado por ICU al subir | texto |
| `certificado_password` | Contraseña del `.pfx`, si la tiene | `encrypted` |
| `client_secret` | Solo si el modo es secreto | `encrypted` |
| `ultima_prueba_en` | Cuándo se probó la conexión | timestamp |
| `ultima_prueba_ok` | Si el token se obtuvo | booleano |
| `ultima_prueba_mensaje` | Resultado, sin secretos | texto corto |

Reglas de la pantalla:

- El certificado se **sube** (`.pem` o `.pfx`). No se pide una ruta del servidor. El archivo queda en el disco privado, fuera de `public` y fuera de Git. ICU calcula la huella; no se confía en una huella escrita a mano.
- La contraseña del certificado y el client secret no se vuelven a mostrar. El campo llega vacío. Si el administrador lo deja vacío, se conserva el valor anterior. Si escribe uno nuevo, reemplaza al cifrado.
- Tenant, aplicación y dominio sí se muestran, porque no son secretos, pero solo en esta pantalla y solo para quien tenga el permiso.
- Botón **Probar conexión**: pide un token y no escribe licencias ni usuarios. Guarda el resultado de la prueba.
- Botón **Guardar**. Cada cambio queda en la auditoría de configuración, con los secretos fuera del registro.
- El `.env` (`MSGRAPH_*`) queda solo como respaldo mientras `activo` es falso, igual que el correo. La operación diaria no depende de él.
- Preferir certificado. El client secret existe para cuando el certificado todavía no está disponible. Managed Identity queda anotada si más adelante ICU se aloja en Azure; no es parte de esta entrega.
- Desactivar la integración impide pruebas, sincronizaciones manuales y la tarea programada.

Permiso de aplicación en Entra, de solo lectura, con consentimiento de un administrador de Microsoft:

- `LicenseAssignment.Read.All` para `subscribedSkus` y las asignaciones.
- `User.Read.All` para leer usuarios y `assignedLicenses`.
- `Directory.Read.All` solo si una prueba documentada demuestra que los dos anteriores no alcanzan.

No se conceden permisos de escritura (`User.ReadWrite.All`, `Directory.ReadWrite.All`, `Organization.ReadWrite.All`).

## 5. Tablas

Son columnas nuevas. No se reemplaza la tabla ni se rompe lo que ya guardan los formularios. Quien vaya a reconstruir la base puede hacer `migrate:fresh` y volver a cargar los datos: las columnas entran con el resto de migraciones.

### 5.1 `licencias`

Se conservan `nombre_licencia`, `categoria`, `descripcion`, `estado`, `total_licencias`.

| Columna nueva | Uso |
|---|---|
| `graph_sku_id` | uuid, único, nullable. Clave de sincronización. |
| `sku_part_number` | Código técnico (`ENTERPRISEPACK`). Único cuando viene de Graph. |
| `consumidas` | `consumedUnits`. |
| `suspendidas` | `prepaidUnits.suspended`. |
| `en_advertencia` | `prepaidUnits.warning`. |
| `bloqueadas` | `prepaidUnits.lockedOut`. |
| `estado_graph` | `capabilityStatus` (`Enabled`, `Suspended`, `Warning`, `LockedOut`). |
| `aplica_a` | `appliesTo` (`User`, `Company`). |
| `planes_servicio` | JSON con los `servicePlans` de ese SKU. |
| `origen` | `graph` o `manual`. Default `manual` para las filas que ya existen. |
| `nombre_editado` | Verdadero cuando alguien cambió el nombre en ICU. Graph no lo vuelve a escribir. |
| `last_seen_at` | Última corrida en la que Graph la devolvió. |

`total_licencias` pasa a ser `prepaidUnits.enabled` para las filas de origen `graph`. Ese número es el cupo que ya usa el panel.

Graph no envía «Office 365 E3». Envía `ENTERPRISEPACK`. Al crear la fila, el nombre sale de un mapa local de nombres conocidos y, si no está en el mapa, del `sku_part_number`. El administrador lo corrige en la pantalla de licencias. Al guardarlo, `nombre_editado` queda en verdadero y las corridas siguientes no lo tocan. Categoría y descripción tampoco se pisan: la categoría inicial de una licencia de Graph es `MICROSOFT`.

### 5.2 `licencias_usuarios`

Se conservan `usuario_id`, `licencia_id`, `fecha`, `estado` y la unicidad `(usuario_id, licencia_id)`.

| Columna nueva | Uso |
|---|---|
| `origen` | `graph` o `manual`. |
| `planes_deshabilitados` | JSON de `disabledPlans` que venga en `assignedLicenses`. Nullable. |
| `last_seen_at` | Última corrida en la que esa asignación vino en Graph. |

`fecha` se llena solo al crear la fila (día de la primera detección o del alta manual). No se reescribe.

La sincronización no hace soft delete. Si Microsoft ya no asigna esa licencia, la fila de origen `graph` pasa a `estado = false`. Así se puede volver a activar sin chocar con el índice único. Una fila de origen `manual` no se apaga aunque Graph no la mencione.

### 5.3 `users`

| Columna nueva | Uso |
|---|---|
| `graph_user_id` | uuid, único, nullable. Se llena al emparejar por correo. |
| `graph_upn` | `userPrincipalName`. No sustituye a `email`. |
| `graph_cuenta_activa` | `accountEnabled`. Informativo. No enciende ni apaga `acceso_habilitado`. |
| `graph_sincronizado_at` | Última lectura correcta de ese usuario. |

No se agregan columnas de nombre para mostrar. `name`, `nombres` y `apellidos` siguen siendo los de ICU.

### 5.4 Corridas

`graph_sync_runs`, una fila por ejecución:

- inicio, fin, duración;
- disparada por un usuario o por el programador;
- tipo: `catalogo`, `asignaciones` o `completa`;
- estado: `en_curso`, `correcta`, `parcial`, `fallida`;
- contadores de la sección 8;
- código y resumen del error de corrida, si la corrida entera se detuvo;
- `request_id` de Graph cuando Microsoft lo devuelve.

`graph_sync_incidencias`, una fila por cada caso que el administrador debe ver:

- corrida;
- gravedad: `error`, `aviso`;
- tipo: `usuario_omitido`, `usuario_sin_ficha`, `sku_desconocido`, `asignacion_omitida`, `conflicto_graph_id`, `throttling`, `http`, `cupo`;
- identificador legible (correo, SKU o nombre);
- mensaje;
- si el resto de la corrida siguió.

No se guarda el token, ni el certificado, ni el cuerpo completo de la respuesta.

## 6. Qué se actualiza y qué no

### Licencias

Orden para encontrar la fila, y así reemplazar la misma en lugar de duplicar:

1. `graph_sku_id`.
2. Si no hay, `sku_part_number`.
3. Si no hay, el nombre actual contra el mapa de nombres conocidos (sirve para las licencias Microsoft que ya cargó el seeder, por ejemplo «Exchange Online (Plan 1)»). Al encontrarla, se le escribe el `graph_sku_id` y el `origen` pasa a `graph`.

Si no hay coincidencia, se crea la fila.

En cada corrida Graph reescribe solo: `sku_part_number`, `consumidas`, `total_licencias`, `suspendidas`, `en_advertencia`, `bloqueadas`, `estado_graph`, `aplica_a`, `planes_servicio`, `last_seen_at`. El `estado` de ICU sigue a `estado_graph`: `Enabled` y `Warning` dejan `estado = true`; `Suspended` y `LockedOut` dejan `estado = false`.

Una licencia de origen `graph` que no aparezca en una lectura **completa y correcta** del catálogo pasa a `estado = false`. No se borra. Si la lectura del catálogo falló a medias, no se desactiva ninguna.

### Usuarios

Graph se filtra así, en el servidor:

- el `userPrincipalName` termina en `@` + dominio configurado;
- `userType` es `Member`;
- se descartan las cuentas de invitado (`#EXT#`).

Emparejamiento, en este orden:

1. `graph_user_id` ya guardado.
2. Correo de ICU, sin distinguir mayúsculas, contra `mail`.
3. Si `mail` viene vacío, contra `userPrincipalName`.

Si hay ficha en ICU, se guarda `graph_user_id`, `graph_upn`, `graph_cuenta_activa` y `graph_sincronizado_at`. No se toca nombre, correo, carnet, área, cargo, contraseña, roles ni acceso al panel.

Si el `graph_user_id` que llega no coincide con el que ya tiene esa ficha, no se reasigna: queda una incidencia `conflicto_graph_id` y ese usuario se omite.

Si no hay ficha, no se crea el usuario. Queda una incidencia `usuario_sin_ficha` con nombre, correo y la lista de SKU, para asignarla a mano cuando el alta exista en ICU.

### Asignaciones

Por cada usuario leído bien:

- cada `assignedLicenses[].skuId` busca la licencia por `graph_sku_id`;
- si la licencia no está en el catálogo, incidencia `asignacion_omitida` y se sigue con la siguiente;
- si la fila `(usuario, licencia)` no existe, se crea con `origen = graph`, `estado = true` y `fecha` de hoy;
- si existe y es `graph`, se deja `estado = true`, se actualizan los planes deshabilitados y `last_seen_at`;
- si existe y es `manual`, no se cambia `estado` ni `origen`. Si Graph también la trae, solo se anota `last_seen_at`.

Al terminar un usuario leído por completo, sus filas de origen `graph` que no vinieron en esta corrida pasan a `estado = false`.

No se hace eso con un usuario cuya página falló, ni con asignaciones `manual`, ni con licencias de otra categoría (Adobe, antivirus, VPN, otro).

La sincronización no pasa por la validación de cupo del formulario. Graph es la fuente de las filas `graph`. Si `consumidas` supera a `total_licencias`, se guarda igual y se deja un aviso `cupo`. El alta manual de después sigue respetando el cupo.

## 7. La sincronización no bloquea un alta manual

Puede asignarse una licencia a un usuario mientras la corrida está en curso.

La corrida no envuelve todo en una transacción ni bloquea `licencias` o `licencias_usuarios`. Primero termina la lectura a Graph. Después escribe en lotes cortos, fila por fila. Un alta del panel espera, como mucho, el tiempo de una fila.

El candado de la corrida solo impide que dos sincronizaciones corran juntas. No impide guardar en el panel.

Cruces posibles, y cómo se resuelven:

| Mientras sincroniza, alguien… | Qué pasa |
|---|---|
| Asigna la misma licencia que Graph está por escribir | El índice único ya existe. La corrida actualiza esa fila y no duplica. Si el alta fue manual, se respeta `origen = manual`. |
| Asigna otra licencia, de Microsoft o no | No la ve el lote de esa fila. Sigue guardada. |
| Asigna una licencia Microsoft que Graph no trae para ese usuario | Queda `origen = manual`. La corrida no la apaga. |
| Edita el nombre de la licencia | `nombre_editado` evita que el lote lo pise. |
| Edita el total de una licencia `manual` | Graph no actualiza esa fila. |
| Edita el total de una licencia `graph` en el mismo instante | Gana la última escritura de esas columnas numéricas. No queda la pantalla colgada. Conviene tratar el total de una licencia `graph` como dato de Microsoft y no como un campo que el formulario ofrezca cambiar. |
| Da de baja una asignación `graph` | La próxima corrida correcta puede reactivarla si Microsoft todavía la tiene. Es el comportamiento esperado: Graph manda en lo que es de Graph. |

El modelo de `Licencia` hoy detiene el guardado si se baja `total_licencias` por debajo de las asignadas. Esa regla es del formulario. La corrida actualiza las cantidades sin dispararla. Si no se hace así, un cupo más bajo en Microsoft abortaría el lote.

## 8. Corrida

Dos acciones, que también pueden lanzarse juntas:

1. **Catálogo.** `GET /v1.0/subscribedSkus`. Upsert de `licencias`.
2. **Asignaciones.** `GET /v1.0/users` con `$select=id,displayName,mail,userPrincipalName,userType,accountEnabled,assignedLicenses`, siguiendo `@odata.nextLink` hasta la última página. Empareja y escribe `licencias_usuarios`.

La de asignaciones no arranca si el catálogo de esa misma corrida completa falló. Si se lanza sola, exige que ya exista al menos una licencia con `graph_sku_id`.

```text
1. Si la integración está inactiva o ya hay una corrida en curso, no empezar.
2. Crear graph_sync_run en estado en_curso.
3. Pedir token de aplicación. Si falla: corrida fallida y fin.
4. Leer el catálogo.
5. Por cada SKU: upsert. Si uno falla, incidencia y seguir.
6. Si el catálogo se leyó entero, desactivar las licencias graph que no vinieron.
7. Si el catálogo no se leyó entero, no desactivar ninguna y marcar la corrida parcial.
8. Leer usuarios, página por página.
9. Por cada usuario válido: emparejar y escribir sus asignaciones.
10. Solo entonces apagar las asignaciones graph de ese usuario que ya no vinieron.
11. Si una página falla tras los reintentos: incidencia, no tocar a esos usuarios, seguir con la página siguiente.
12. Cerrar la corrida: correcta, parcial o fallida.
```

Ejecutar dos veces contra el mismo Microsoft deja el mismo ICU. No hay duplicados.

Contadores que se muestran al cerrar:

- licencias leídas, creadas, actualizadas, desactivadas, con aviso;
- usuarios leídos, emparejados, sin ficha, omitidos por error;
- asignaciones creadas, reactivadas, desactivadas, sin cambio, omitidas.

Estado final:

- **correcta:** catálogo completo, todas las páginas de usuarios leídas, cero incidencias de gravedad `error`;
- **parcial:** se guardó una parte y hubo errores, páginas saltadas o un catálogo incompleto;
- **fallida:** no se pudo obtener token, Microsoft respondió 403, o no se escribió nada porque falló el primer paso.

### Reintentos

- `429`, `503` y `504`: reintentar con espera, respetando `Retry-After`, con un tope. Si se agota, esa página queda en incidencia y se sigue.
- `401`: renovar el token una vez. Si se repite, corrida fallida.
- `403`: corrida fallida. El mensaje dice que falta el permiso o el consentimiento. No tiene sentido seguir.
- Tiempo máximo por solicitud y por corrida. Al pasarlo, se cierra como parcial con lo ya guardado.

La acción del panel encola un trabajo. La petición HTTP no espera a Graph. El programador, más adelante, llama al mismo trabajo una vez al día fuera de horario, con el mismo candado de una sola corrida.

## 9. Pantallas

Se diseñan como páginas del cluster y vistas propias, no como un listado genérico. Si un bloque no sale bien con los componentes de Filament, se crea el componente (tarjeta de estado, tabla de incidencias, resumen de contadores).

### 9.1 Configuración → Microsoft 365

Para quien administra la conexión.

- Encabezado con el estado: activa, desactivada, o última prueba fallida.
- Formulario en dos bloques: aplicación (tenant, client id, dominio) y credencial (modo, carga de certificado o secreto).
- La credencial guardada se muestra enmascarada: «Certificado cargado · huella ABCD…1234» o «Secreto guardado». Nunca el valor.
- Acciones: Guardar, Probar conexión, Quitar certificado.
- Texto de ayuda con los permisos que el administrador de Microsoft tiene que haber concedido.

### 9.2 Configuración → Sincronización de licencias

Para quien opera la corrida. Puede ser la misma página, debajo de la conexión, si el permiso es el mismo; si se separan los permisos, son dos páginas.

Arriba, cuatro datos visibles sin abrir una tabla: última corrida correcta, estado de la última, duración y si hay una en curso.

Acciones: **Sincronizar catálogo**, **Sincronizar asignaciones**, **Sincronizar todo**. Con una corrida en curso los botones se desactivan y se ve «Sincronización en curso».

Al terminar, un resumen en tres grupos (licencias, usuarios, asignaciones) con los contadores de la sección 8. El color distingue correcta, parcial y fallida. Un resultado parcial no se presenta como fallo total: se dice qué se guardó y qué no.

Debajo, pestañas de esa corrida:

- **Incidencias:** gravedad, tipo, identificador, mensaje, y si la corrida continuó.
- **Sin ficha en ICU:** nombre de Microsoft, correo, licencias que tiene allá. Sirve para dar el alta y volver a sincronizar.
- **Licencias nuevas:** SKU cuyo nombre sigue siendo el código técnico, para ponerles nombre.
- **Historial:** corridas anteriores, con el mismo resumen al abrir una.

La ficha de cada licencia, que ya existe, gana columnas y filtro: origen, código técnico, consumidas / total, estado de Graph y última vez vista. El total de una licencia de origen `graph` se muestra y no se edita. El nombre sí.

La ficha del usuario no cambia de estructura. Las filas de `licencias_usuarios` aparecen donde ya aparecen, con una marca Microsoft o Manual.

## 10. Validaciones

### Conexión

- Tenant y client id son UUID.
- El dominio no lleva `@`, no lleva espacios y se guarda en minúsculas.
- Con la integración activa, el modo certificado exige archivo vigente; el modo secreto exige secreto guardado.
- El archivo es `.pem` o `.pfx`, tiene un tamaño máximo y contiene una clave que el token puede usar. Si no, no se guarda.
- La huella que muestra la pantalla es la que ICU calculó del archivo.
- Probar conexión no escribe catálogo ni asignaciones.
- Un usuario sin permiso no abre la página ni dispara la corrida. Filament Shield, igual que Correo.

### Lectura

- Se siguen todas las páginas. No se asume una sola respuesta.
- El filtro de dominio y de `Member` se aplica en ICU aunque la consulta a Graph ya venga filtrada.
- No entra ningún UPN con `#EXT#`.
- `mail` vacío no impide emparejar: se usa el UPN.
- No se crea un usuario.
- No se cambia el correo de una ficha ya existente para “hacerla coincidir”.
- Un SKU nuevo se crea y la corrida sigue.
- No se relaciona por nombre ni por `sku_part_number` si ya hay `graph_sku_id`.
- Segunda corrida con los mismos datos: cero altas nuevas.

### Escritura

- Unicidad de `graph_sku_id` y de `(usuario_id, licencia_id)`.
- No se hace soft delete desde la corrida.
- No se desactivan licencias si el catálogo llegó incompleto.
- No se desactivan asignaciones de un usuario cuya página falló.
- No se desactivan filas `origen = manual`.
- No se modifican licencias que no sean de Microsoft.
- El nombre editado en ICU se conserva.
- La corrida no dispara la regla de cupo del formulario.
- Un alta manual durante la corrida se guarda, con las reglas de la sección 7.
- Dos corridas a la vez: la segunda no arranca.

### Errores

- Un SKU o un usuario con error no detiene al resto.
- `403` y fallo de token sí detienen, y el mensaje lo dice.
- Los reintentos tienen tope.
- El historial y las incidencias quedan aunque la corrida termine parcial o fallida.
- Ningún log, ninguna incidencia y ninguna auditoría contienen token, secreto, contraseña del certificado o cabecera `Authorization`.

### Antes de darla por buena

1. Una muestra de usuarios coincide con el centro de administración de Microsoft 365.
2. Se ve un usuario sin licencias y otro con varias.
3. Un invitado `#EXT#` no entra.
4. Un SKU que ICU no conocía no detiene la corrida y queda para nombrarlo.
5. Una licencia quitada en Microsoft queda en `estado = false`, no borrada.
6. Una licencia cargada a mano sigue igual después de sincronizar.
7. Asignar una licencia en el panel durante la corrida termina y no queda bloqueado.
8. Una página simulada con error deja la corrida en parcial y conserva lo ya escrito.
9. `429`, `401` y `403` se comportan como la sección 8.
10. En el código de la corrida no hay escrituras a Graph.

## 11. Seguridad

- Solo lectura y mínimo permiso en Entra.
- App Registration distinta para desarrollo y producción. No reutilizar el client id de Graph PowerShell.
- Certificado en disco privado. Secreto y contraseña cifrados con `APP_KEY`, igual que la contraseña SMTP.
- Rotar el certificado desde la misma pantalla: subir el nuevo, probar, guardar. El anterior se reemplaza, no se deja en `public`.
- Quién edita la conexión y quién lanza la sincronización se controla con permisos del panel.
- La auditoría de configuración registra que cambió el tenant, el dominio o el modo, no el valor del secreto.
- TLS hacia Graph.
- Desactivar la integración corta token y trabajos.
- Revocación en Microsoft: deshabilitar la aplicación, retirar los permisos y revocar el certificado o el secreto.

## 12. Código

Separado para poder probarlo sin llamar a Graph:

```text
GraphTokenProvider          token de aplicación con el certificado o el secreto
GraphClient                 GET, paginación, reintentos
SincronizarCatalogoLicencias
SincronizarAsignacionesLicencias
EmparejarUsuarioGraph       correo / UPN / graph_user_id
MapaNombresLicencia         skuPartNumber → nombre inicial
```

Los nombres de SKU del mapa viven en un solo archivo de datos, no repartidos por el código. Las pruebas usan respuestas grabadas, sin token: alta, actualización de la misma licencia, nombre editado que se conserva, usuario sin ficha, invitado excluido, asignación manual intacta, página fallida que no apaga licencias, y segunda corrida sin duplicar.

## 13. Entrega

### Fase 1. Conexión

- Migración de `graph_settings`.
- Página Microsoft 365 en Configuración.
- Prueba de conexión.
- Permiso y auditoría, sin secretos en el registro.

### Fase 2. Catálogo

- Columnas nuevas en `licencias`.
- Sincronizar catálogo, upsert por `graph_sku_id`, sin duplicar.
- La pantalla de licencias muestra origen, cupo de Graph y última vista.
- El nombre se puede corregir y no se pierde.

### Fase 3. Asignaciones

- Columnas nuevas en `licencias_usuarios` y `users`.
- Emparejar por correo y escribir asignaciones.
- Respetar lo manual.
- No crear usuarios.

### Fase 4. Resultado para el administrador

- Corridas e incidencias.
- Resumen de contadores, pestañas de sin ficha, licencias nuevas e historial.
- Corrida parcial visible, con lo guardado y lo que falló.
- Botones deshabilitados mientras hay una corrida en curso.

### Fase 5. Operación diaria

- Programación diaria, fuera de horario, reutilizando el mismo trabajo.
- Alerta si hay dos corridas fallidas seguidas o si pasan 48 horas sin una correcta.

La fase 5 no bloquea el uso. Con la fase 4 el administrador ya puede sincronizar a mano y ver el resultado.
