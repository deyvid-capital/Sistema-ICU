{{--
  Presentación de una fila de color: etiqueta, valor hex y aviso de contraste AA.
  Los selectores de color del editor usan la clase fi-studio-color-row en el ColorPicker
  de Filament; este partial documenta el patrón visual y puede reutilizarse en vistas.
--}}
@props([
    'label',
    'hex' => null,
    'contrastRatio' => null,
    'contrastAgainst' => null,
    'minimum' => 4.5,
])

@php
    $fails = is_numeric($contrastRatio) && $contrastRatio < $minimum;
@endphp

<div {{ $attributes->class(['fi-studio-color-row', 'fi-studio-color-row--warn' => $fails]) }}>
    <div class="fi-studio-color-row__main">
        <span class="fi-studio-color-row__label">{{ $label }}</span>
        @if (filled($hex))
            <span class="fi-studio-color-row__hex" dir="ltr">{{ $hex }}</span>
        @endif
        {{ $slot }}
    </div>

    @if ($fails)
        <p class="fi-studio-color-row__warning" role="status">
            {{ __('Contrast :ratio:1 is below :min:1', [
                'ratio' => number_format((float) $contrastRatio, 1),
                'min' => number_format((float) $minimum, 1),
            ]) }}
            @if (filled($contrastAgainst))
                <span class="fi-studio-color-row__against">({{ $contrastAgainst }})</span>
            @endif
        </p>
    @endif
</div>
