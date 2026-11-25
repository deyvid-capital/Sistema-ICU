---
titulo: Azure AD
permiso: ViewAny:AzureAd
resumen: Registrar la cuenta Azure Active Directory de un colaborador.
---

Cada colaborador puede tener una cuenta Azure AD con sus iniciales, tipo de sincronización y MFA.

## Paso a paso

1. En el menú, entra a **Accesos › Azure AD**.

   ![Listado de cuentas Azure AD](img/azure-ad-01.webp)

2. Pulsa **Nueva cuenta Azure AD**.

   ![Botón Nueva cuenta Azure AD](img/azure-ad-02.webp)

3. Elige el **Usuario**.
4. Completa las **Iniciales** (por ejemplo, LFR).
5. Elige la **Sincronización**: **Nube**, **Local / Nube** o **Local / No sincronizado**.
6. Activa **MFA habilitado** si corresponde.
7. Deja **Activo** encendido si la cuenta está en uso.
8. Pulsa **Crear**.

   ![Formulario de nueva cuenta Azure AD](img/azure-ad-03.webp)

> [!REGLA]
> Un usuario solo puede tener una cuenta Azure AD. Si ya tiene una, el sistema muestra: "Este usuario ya tiene una cuenta Azure AD registrada."

> [!REGLA]
> Las **Iniciales** no se pueden repetir. Si ya existen, el sistema muestra: "Estas iniciales ya están en uso."
