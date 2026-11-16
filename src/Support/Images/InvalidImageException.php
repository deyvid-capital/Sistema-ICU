<?php

namespace CapitalSafi\Apariencia\Support\Images;

use Exception;

class InvalidImageException extends Exception
{
    public static function tooLarge(int $maxKb): self
    {
        return new self(__('The image is too large. Maximum size: :size KB.', ['size' => $maxKb]));
    }

    public static function invalidType(): self
    {
        return new self(__('The file is not a valid PNG, JPEG or WebP image.'));
    }

    public static function damaged(): self
    {
        return new self(__('The image is damaged or could not be read.'));
    }

    public static function dimensions(int $minW, int $minH, int $maxW, int $maxH): self
    {
        return new self(__('Image dimensions are outside the allowed range (:minW×:minH to :maxW×:maxH).', [
            'minW' => $minW,
            'minH' => $minH,
            'maxW' => $maxW,
            'maxH' => $maxH,
        ]));
    }

    public static function megapixels(): self
    {
        return new self(__('The image has too many megapixels and was rejected for safety.'));
    }

    public static function notSquare(): self
    {
        return new self(__('The favicon must be square (sides within 5%).'));
    }
}
