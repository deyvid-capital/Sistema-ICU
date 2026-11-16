<?php

namespace CapitalSafi\Apariencia\Support\Images;

enum ImageProfile: string
{
    case Logo = 'logo';
    case Favicon = 'favicon';
    case Backdrop = 'backdrop';

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return config('apariencia.images.profiles.'.$this->value, []);
    }

    public function disk(): string
    {
        return match ($this) {
            self::Backdrop => (string) config('apariencia.backdrop_disk', 'public'),
            default => (string) config('apariencia.brand_disk', 'public'),
        };
    }

    public function directory(): string
    {
        return match ($this) {
            self::Backdrop => trim((string) config('apariencia.backdrop_directory', 'apariencia/fondos'), '/'),
            default => trim((string) config('apariencia.brand_directory', 'apariencia/marca'), '/'),
        };
    }

    /**
     * @return array<int, string>
     */
    public function allowedMimes(): array
    {
        return $this->config()['mime_types'] ?? [];
    }

    public function maxBytes(): int
    {
        return (int) (($this->config()['max_kb'] ?? 1024) * 1024);
    }

    public function maxWidth(): int
    {
        return (int) ($this->config()['max_width'] ?? 4096);
    }

    public function maxHeight(): int
    {
        return (int) ($this->config()['max_height'] ?? 4096);
    }

    public function minWidth(): int
    {
        return (int) ($this->config()['min_width'] ?? 1);
    }

    public function minHeight(): int
    {
        return (int) ($this->config()['min_height'] ?? 1);
    }

    /**
     * Límite de píxeles antes de decodificar. GD necesita unos 4 bytes por
     * píxel: 24 MP ≈ 100 MB, dentro de un `memory_limit` de 256 MB.
     */
    public function maxMegapixels(): int
    {
        return (int) ($this->config()['max_megapixels'] ?? 16);
    }

    public function maxEdge(): ?int
    {
        $edge = $this->config()['max_edge'] ?? null;

        return $edge === null ? null : (int) $edge;
    }

    public function quality(): int
    {
        return (int) ($this->config()['quality'] ?? 90);
    }

    public function outputFormat(): string
    {
        return (string) ($this->config()['output'] ?? 'webp');
    }

    public function requiresSquare(): bool
    {
        return (bool) ($this->config()['square'] ?? false);
    }

    public function squareTolerance(): float
    {
        return (float) ($this->config()['square_tolerance'] ?? 0.05);
    }
}
