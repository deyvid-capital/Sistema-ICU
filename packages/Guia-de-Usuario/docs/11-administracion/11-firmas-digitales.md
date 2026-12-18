---
titulo: Firmas digitales
permiso: ViewAny:CertificadoFirma
resumen: Asignar, renovar y quitar la firma digital (.p12) de cada persona.
---

En **Firmas digitales** se ven las firmas asignadas a cada persona: titular, CI, cargo en el sello, emisor, vencimiento y estado.

![Listado de firmas digitales](img/firmas-digitales-01.webp)

## Asignar una firma

1. Pulsa **Asignar firma**.
2. Elige el **Usuario**, sube su archivo **.p12 / .pfx** y escribe la **Contraseña del .p12**.
3. Confirma. La firma queda activa y la persona firma con su contraseña del sistema, sin hacer nada más.

## Otras acciones de cada fila

- **Renovar (nuevo .p12)**: el archivo nuevo reemplaza a la firma actual. En una firma pendiente se llama **Reemplazar archivo .p12**.
- **Activar firma** o **Reactivar firma**: para firmas pendientes o en pausa, escribe la contraseña del .p12.
- **Editar sello**: corrige el nombre o el cargo que aparecen en el recuadro de firma (tildes, mayúsculas).
- **Reenviar aviso**: vuelve a avisar a la persona que su firma está lista.
- **Eliminar asignación**: borra el .p12 del servidor; la persona ya no puede firmar con él.

> [!CONSEJO]
> Usa el filtro **Vencen en los próximos 30 días** para renovar las firmas a tiempo.

> [!NOTA]
> Al eliminar una asignación, el registro queda como «revocado» para la auditoría.
