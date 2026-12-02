# 5. Experiencia de usuario

Quien usa el Centro de Informes **no es de TI**. Cada pantalla debe entenderse sin preguntar a nadie.

## Reglas

1. **Cada página empieza con dos frases** (vista `cabecera-informe.blade.php`):
   - **Para qué sirve:** una frase.
   - **Qué hacer:** una frase con la acción concreta.
2. **Palabras del negocio, no del sistema.** "Persona de baja", no "usuario con último movimiento tipo Baja". "Verificación en dos pasos", no "2FA". "Descargar", no "Exportar".
3. **Filtros con valores por defecto útiles.** El informe se abre ya mostrando lo más pedido (ej.: personas activas, mes actual).
4. **Los filtros aplicados se ven siempre** como etiquetas arriba de la tabla, con un clic para quitarlos.
5. **Semáforo consistente** en todo el módulo: verde = en orden, ámbar = revisar, rojo = actuar, gris = informativo.
6. **Estados vacíos positivos.** Si no hay casos: ✅ "Todo en orden: no hay personas de baja con accesos activos."
7. **Un solo botón principal por pantalla:** *Descargar CSV* (o *Descargar Excel*). Nada de menús escondidos.
8. **Ver casos** en cada tarjeta del panel lleva al informe **ya filtrado**; el usuario no tiene que adivinar qué filtro poner.
9. **Fechas** `dd/mm/aaaa`, **números** con separador de miles, **sin decimales** salvo porcentajes.
10. **Columnas mínimas por defecto;** las demás se activan desde el selector de columnas.
11. **Sin lápices, papeleras ni casillas de selección:** nada que sugiera que se puede modificar algo.

## Ejemplo de cabecera

> **Accesos**
> *Para qué sirve:* muestra quién tiene acceso a cada sistema o recurso.
> *Qué hacer:* si ve un acceso **activo** de una persona **de baja**, avise a TI para que lo desactive.

## Textos de las tarjetas del panel (borrador)

| Indicador | Texto |
|---|---|
| Personas de baja con accesos activos | "Personas que ya no trabajan aquí pero aún pueden entrar a algún sistema." |
| Personas de baja con equipo o celular | "Equipos o celulares que deberían haberse devuelto." |
| Licencias de personas de baja | "Licencias pagadas que nadie está usando." |
| Excepciones pendientes | "Pedidos de software fuera de la regla que esperan aprobación." |
| Sin verificación en dos pasos | "Personas que entran solo con contraseña." |
| Permisos de administrador | "Personas que pueden cambiar cualquier cosa del sistema." |
| Ingresos fallidos | "Intentos de entrada con contraseña o código incorrecto." |
| Certificados por vencer | "Firmas digitales que dejarán de funcionar pronto." |
| Garantía vencida | "Equipos en uso que ya no tienen garantía." |
| Personal externo | "Personas de fuera de la empresa con acceso vigente." |

## Revisión

Antes de cerrar cada fase, una persona del área (riesgos o auditoría) usa la pantalla **sin explicación previa**. Si pregunta "¿y esto qué es?" o "¿qué hago aquí?", se corrige el texto.
