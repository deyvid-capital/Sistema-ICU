# Skill: agregar o cambiar una opción del plugin

1. Opciones nuevas en un trait de `src/Concerns/Plugin/` (no en `FilamentShieldPlugin`
   directamente), con setter fluido en inglés y getter `get…()`/`has…()`.
2. Valor por defecto **igual al original** en `make()`. El comportamiento de Capital
   SAFI va en el preset `FilamentShieldPlugin::capitalSafi()`.
3. PHPDoc en español con un ejemplo de uso.
4. Test que pruebe el valor por defecto y el cambiado.
5. Documentar en `../ESPECIFICACION.md` (sección API) y `README.md`.
