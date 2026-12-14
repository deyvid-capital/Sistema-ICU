---
titulo: Correo
permiso: View:Correo
resumen: Configurar el servidor SMTP que envía los avisos y probarlo.
---

En **Correo** configuras la cuenta con la que el sistema envía avisos: firmas pendientes, recordatorios, alertas de seguridad.

![Pantalla Correo SMTP](img/correo-01.webp)

## Configurar el correo

1. Activa **Usar configuración guardada en la base de datos**. Si la desactivas, el sistema vuelve a usar los valores del servidor.
2. En **Servidor SMTP** completa **Host**, **Puerto**, **Scheme** y **Cifrado**. Para Office 365: `smtp.office365.com`, puerto `587`, scheme `smtp`, cifrado `tls`.
3. En **Credenciales** escribe el **Usuario** y la **Contraseña**. Si la cuenta tiene verificación en dos pasos, usa una contraseña de aplicación.
4. En **Remitente** escribe el **Correo remitente** y el **Nombre remitente** que verán las personas.
5. Pulsa **Guardar cambios**.

> [!NOTA]
> La contraseña se guarda cifrada y no vuelve a mostrarse. Si ya hay una guardada, deja el campo vacío para no cambiarla.

## Probar el envío

1. Pulsa **Enviar correo de prueba**.
2. Escribe el **Destinatario** y confirma.
3. Si sale «Correo de prueba enviado», revisa esa bandeja (y la de spam). Si sale «No se pudo enviar el correo», el aviso explica el motivo.
