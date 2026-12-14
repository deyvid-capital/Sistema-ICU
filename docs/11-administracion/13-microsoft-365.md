---
titulo: Microsoft 365
permiso: View:Microsoft365
resumen: Conectar el sistema con Microsoft 365 para leer licencias, en solo lectura.
---

En **Microsoft 365** se conecta el sistema con la cuenta de Microsoft de la empresa para leer qué licencias tiene cada persona.

![Pantalla Conexión con Microsoft 365](img/microsoft-365-01.webp)

> [!REGLA]
> La conexión es de solo lectura: el sistema nunca asigna, quita ni cambia licencias en Microsoft.

## Configurar la conexión

1. Activa **Activar la integración con Microsoft 365**.
2. En **Aplicación** completa el **Id del tenant**, el **Id de la aplicación** y el **Dominio de los usuarios** (sin @).
3. En **Credencial** elige el **Modo**: certificado (recomendado) o client secret, y sube o escribe la credencial.
4. Pulsa **Guardar cambios**.
5. Pulsa **Probar conexión**. Debe salir «Conexión correcta».

> [!NOTA]
> **Permisos en Entra ID** lista los permisos de solo lectura que la aplicación necesita en Microsoft. No concedas permisos de escritura.
