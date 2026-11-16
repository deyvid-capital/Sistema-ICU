<?php

namespace CapitalSafi\Apariencia\Rules;

use CapitalSafi\Apariencia\Support\Images\ImageProfile;
use CapitalSafi\Apariencia\Support\Images\InvalidImageException;
use CapitalSafi\Apariencia\Support\Images\StudioImageProcessor;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidStudioImage implements ValidationRule
{
    public function __construct(public ImageProfile $profile) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = null;

        if ($value instanceof UploadedFile) {
            $path = $value->getRealPath() ?: null;
        } elseif (is_string($value) && is_file($value)) {
            $path = $value;
        }

        if ($path === null) {
            return;
        }

        try {
            (new StudioImageProcessor)->validate($path, $this->profile);
        } catch (InvalidImageException $e) {
            $fail($e->getMessage());
        }
    }
}
