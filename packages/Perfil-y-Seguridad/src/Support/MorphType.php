<?php

namespace CapitalSafi\Breezy\Support;

use InvalidArgumentException;

final class MorphType
{
    /**
     * @var list<string>
     */
    public const ALLOWED = ['morphs', 'uuidMorphs', 'ulidMorphs'];

    public static function resolve(?string $value = null): string
    {
        $type = $value ?? (string) config('breezy.morph_type', 'morphs');

        if (! in_array($type, self::ALLOWED, true)) {
            throw new InvalidArgumentException(
                'breezy.morph_type must be one of: '.implode(', ', self::ALLOWED).". Got [{$type}]."
            );
        }

        return $type;
    }
}
