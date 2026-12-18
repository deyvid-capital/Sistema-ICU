<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Lee `filament-shield.custom_permissions` y lo devuelve como una lista de grupos.
 *
 * Formatos admitidos (se pueden mezclar en el mismo arreglo):
 *
 * ```php
 * 'custom_permissions' => [
 *     // 1. Plano, como en el Shield original: van al grupo «Otros permisos».
 *     'Export:Report' => 'Exportar informes',
 *     'Approve:Order',
 *
 *     // 2. Grupo corto: nombre del grupo => permisos.
 *     'Firmantes' => [
 *         'ViewAny:Firmante' => 'Ver firmantes',
 *     ],
 *
 *     // 3. Grupo completo: descripción y entidad a la que pertenece. Con `entity`
 *     //    el grupo se muestra en la misma ubicación (menú, cluster…) que esa
 *     //    entidad, justo debajo de ella.
 *     'Cargadores de celular' => [
 *         'description' => 'Se gestionan desde la pestaña Cargadores del celular.',
 *         'entity' => CelularResource::class,
 *         'permissions' => [
 *             'Create:CargadorCel' => 'Registrar cargadores',
 *         ],
 *     ],
 * ]
 * ```
 *
 * El nombre del permiso que se guarda no cambia por estar dentro de un grupo:
 * agrupar es solo una forma de mostrarlos.
 */
final class CustomPermissionGroups
{
    public const string UNGROUPED = '__sin_grupo__';

    /**
     * @param  array<int|string, mixed>  $config
     * @return list<array{key: string, label: ?string, description: ?string, entity: ?string, permissions: array<string, ?string>}>
     */
    public static function fromConfig(array $config): array
    {
        $groups = [];
        $ungrouped = [];

        foreach ($config as $key => $value) {
            if (is_string($value)) {
                // Plano: `'Clave' => 'Etiqueta'` o `'Clave'` en una lista.
                if (is_int($key)) {
                    $ungrouped[$value] = null;
                } else {
                    $ungrouped[$key] = $value;
                }

                continue;
            }

            if (! is_array($value) || is_int($key)) {
                throw new InvalidArgumentException(sprintf(
                    'filament-shield.custom_permissions: la entrada «%s» debe ser un texto o un grupo con nombre.',
                    (string) $key,
                ));
            }

            $groups[] = self::group((string) $key, $value);
        }

        if ($ungrouped !== []) {
            $groups[] = [
                'key' => self::UNGROUPED,
                'label' => null,
                'description' => null,
                'entity' => null,
                'permissions' => $ungrouped,
            ];
        }

        return $groups;
    }

    /**
     * Todos los permisos de todos los grupos, en el orden en que se declararon.
     *
     * @param  array<int|string, mixed>  $config
     * @return array<string, ?string>
     */
    public static function flatten(array $config): array
    {
        $permissions = [];

        foreach (self::fromConfig($config) as $group) {
            $permissions += $group['permissions'];
        }

        return $permissions;
    }

    /**
     * @param  array<int|string, mixed>  $definition
     * @return array{key: string, label: string, description: ?string, entity: ?string, permissions: array<string, ?string>}
     */
    private static function group(string $label, array $definition): array
    {
        $isFull = array_key_exists('permissions', $definition);
        $permissions = $isFull ? $definition['permissions'] : $definition;

        if (! is_array($permissions)) {
            throw new InvalidArgumentException(sprintf(
                'filament-shield.custom_permissions: «permissions» del grupo «%s» debe ser un arreglo.',
                $label,
            ));
        }

        $entity = $isFull ? ($definition['entity'] ?? null) : null;

        if ($entity !== null && (! is_string($entity) || ! class_exists($entity))) {
            throw new InvalidArgumentException(sprintf(
                'filament-shield.custom_permissions: «entity» del grupo «%s» debe ser una clase existente.',
                $label,
            ));
        }

        $normalized = [];

        foreach ($permissions as $key => $value) {
            if (is_int($key) && is_string($value)) {
                $normalized[$value] = null;

                continue;
            }

            if (! is_string($key) || ! (is_string($value) || $value === null)) {
                throw new InvalidArgumentException(sprintf(
                    'filament-shield.custom_permissions: el grupo «%s» solo admite «Clave» o «Clave => Etiqueta».',
                    $label,
                ));
            }

            $normalized[$key] = $value;
        }

        $description = $isFull ? ($definition['description'] ?? null) : null;

        return [
            'key' => 'custom-' . Str::slug($label),
            'label' => $label,
            'description' => is_string($description) ? $description : null,
            'entity' => $entity,
            'permissions' => $normalized,
        ];
    }
}
