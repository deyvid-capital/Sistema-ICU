@php
    /** @var list<array{capitulo: \SistemaIcu\Documentacion\Contenido\Capitulo, paginas: list<\SistemaIcu\Documentacion\Contenido\Pagina>}> $partes */
    /** @var bool $soloUnCapitulo */
    /** @var \Illuminate\Support\Carbon $generado */
    /** @var string|null $logo  Logo del sistema como data URI */
    $subtitulo = $soloUnCapitulo ? $partes[0]['capitulo']->titulo : 'Sistema ICU';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Guía de usuario - {{ $subtitulo }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #1f2937;
            margin: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .portada { height: 22cm; display: flex; flex-direction: column; justify-content: center; page-break-after: always; }
        .portada img { max-width: 220px; margin-bottom: 2cm; }
        .portada h1 { font-size: 34pt; color: #003366; margin: 0; }
        .portada .subtitulo { font-size: 18pt; color: #4b5563; margin-top: 8px; }
        .portada .fecha { margin-top: 2cm; color: #6b7280; font-size: 10pt; }
        .indice { page-break-after: always; }
        .indice h2 { color: #003366; font-size: 18pt; border-bottom: 2px solid #003366; padding-bottom: 6px; }
        .indice ol { padding-left: 20px; }
        .indice > ol > li { margin-top: 10px; font-weight: bold; }
        .indice ul { font-weight: normal; list-style: none; padding-left: 14px; margin: 4px 0 0; color: #4b5563; }
        .capitulo { page-break-before: always; }
        .capitulo:first-of-type { page-break-before: auto; }
        .capitulo > h1 { font-size: 22pt; color: #003366; margin: 0 0 4px; border-bottom: 2px solid #003366; padding-bottom: 6px; }
        .capitulo .grupo { text-transform: uppercase; letter-spacing: 1px; font-size: 9pt; color: #6b7280; }
        .capitulo .resumen { color: #4b5563; margin: 8px 0 0; }
        .pagina { margin-top: 26px; }
        .pagina > h2 { font-size: 15pt; color: #111827; margin: 0 0 8px; page-break-after: avoid; }
        .contenido h1, .contenido h2, .contenido h3, .contenido h4 { font-size: 12pt; color: #111827; margin: 16px 0 6px; page-break-after: avoid; }
        .contenido p { margin: 0 0 8px; }
        .contenido ul, .contenido ol { margin: 0 0 8px; padding-left: 22px; }
        .contenido li { margin-bottom: 3px; }
        .contenido img { display: block; max-width: 100%; max-height: 17cm; margin: 10px auto 14px; border: 1px solid #d1d5db; border-radius: 6px; page-break-inside: avoid; }
        .contenido code { font-family: "Courier New", monospace; background: #f3f4f6; padding: 1px 4px; border-radius: 3px; font-size: 10pt; }
        .contenido table { border-collapse: collapse; width: 100%; margin-bottom: 10px; }
        .contenido th, .contenido td { border: 1px solid #d1d5db; padding: 4px 8px; text-align: left; }
        .contenido th { background: #f3f4f6; }
        .contenido blockquote { margin: 0 0 8px; padding: 6px 12px; border-left: 3px solid #9ca3af; color: #4b5563; }
        .contenido a { color: #003366; }
        .guia-bloque { margin: 12px 0; padding: 10px 14px; border-radius: 6px; border: 1px solid #d1d5db; border-left-width: 5px; page-break-inside: avoid; }
        .guia-bloque__etiqueta { font-weight: bold; margin: 0 0 4px; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.04em; }
        .guia-bloque__cuerpo > *:last-child { margin-bottom: 0; }
        .guia-bloque--nota { border-left-color: #2563eb; background: #eff6ff; }
        .guia-bloque--nota .guia-bloque__etiqueta { color: #1d4ed8; }
        .guia-bloque--consejo { border-left-color: #16a34a; background: #f0fdf4; }
        .guia-bloque--consejo .guia-bloque__etiqueta { color: #15803d; }
        .guia-bloque--aviso { border-left-color: #ea580c; background: #fff7ed; }
        .guia-bloque--aviso .guia-bloque__etiqueta { color: #c2410c; }
        .guia-bloque--regla { border-left-color: #d97706; background: #fffbeb; }
        .guia-bloque--regla .guia-bloque__etiqueta { color: #92400e; }
    </style>
</head>
<body>
    <div class="portada">
        @if ($logo)
            <img src="{{ $logo }}" alt="">
        @endif
        <h1>Guía de usuario</h1>
        <div class="subtitulo">{{ $subtitulo }}</div>
        <div class="fecha">Generada el {{ $generado->format('d/m/Y') }}. Incluye los módulos a los que tiene acceso tu perfil.</div>
    </div>

    @if (! $soloUnCapitulo)
        <div class="indice">
            <h2>Contenido</h2>
            <ol>
                @foreach ($partes as $parte)
                    <li>
                        {{ $parte['capitulo']->titulo }}
                        <ul>
                            @foreach ($parte['paginas'] as $pagina)
                                <li>{{ $pagina->titulo }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    @foreach ($partes as $parte)
        <div class="capitulo">
            @if ($parte['capitulo']->grupo)
                <div class="grupo">{{ $parte['capitulo']->grupo }}</div>
            @endif
            <h1>{{ $parte['capitulo']->titulo }}</h1>
            @if ($parte['capitulo']->resumen)
                <p class="resumen">{{ $parte['capitulo']->resumen }}</p>
            @endif

            @foreach ($parte['paginas'] as $pagina)
                <div class="pagina">
                    <h2>{{ $pagina->titulo }}</h2>
                    @if ($pagina->resumen)
                        <p class="resumen">{{ $pagina->resumen }}</p>
                    @endif
                    <div class="contenido">{!! $pagina->html(paraPdf: true) !!}</div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
