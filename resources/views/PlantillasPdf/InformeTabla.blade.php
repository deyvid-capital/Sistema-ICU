{{--
    PDF de un informe del Centro de Informes (ExportadorInformePdf).
    Papel, orientación, letra y anchos llegan en $diseno (DisenoInformePdf);
    los márgenes de la hoja los pone Browsershot. La cabecera de la tabla se
    repite sola en cada página.
--}}
@php
    /** @var \App\Support\Informes\DisenoInformePdf $diseno */
    $letra = $diseno->tamanoDeLetra;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe: {{ $titulo }}</title>
    <style>
        :root {
            --azul: #003366;
            --azul-claro: #e8eef5;
            --borde: #d0d7e2;
            --texto: #1f2937;
            --texto-suave: #6b7280;
            --cebra: #f6f8fb;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            font-family: "Gisha", Arial, Helvetica, sans-serif;
            font-size: {{ $letra }}pt;
            line-height: 1.3;
            color: var(--texto);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .encabezado {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6mm;
            padding-bottom: 3mm;
            border-bottom: 1.5pt solid var(--azul);
        }

        .encabezado img { height: 11mm; width: auto; }

        .encabezado .textos { text-align: right; }

        .encabezado .modulo {
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--texto-suave);
        }

        .encabezado h1 {
            margin: 1mm 0 0;
            font-size: 15pt;
            line-height: 1.15;
            color: var(--azul);
        }

        .encabezado h2 {
            margin: 0.5mm 0 0;
            font-size: 10pt;
            font-weight: normal;
            color: var(--texto);
        }

        .resumen {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5mm 6mm;
            margin: 3mm 0 4mm;
            padding: 2.5mm 3.5mm;
            background: var(--azul-claro);
            border-left: 2pt solid var(--azul);
            font-size: 8pt;
        }

        .resumen dt {
            display: inline;
            font-weight: bold;
            color: var(--azul);
        }

        .resumen dd { display: inline; margin: 0; }

        .resumen .filtros { flex-basis: 100%; }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead { display: table-header-group; }

        th {
            padding: 1.6mm 1.6mm;
            background: var(--azul);
            color: #fff;
            font-weight: bold;
            text-align: left;
            vertical-align: bottom;
            border: 0.5pt solid var(--azul);
        }

        td {
            padding: 1.2mm 1.6mm;
            vertical-align: top;
            border: 0.5pt solid var(--borde);
            overflow-wrap: anywhere;
        }

        tr { break-inside: avoid; page-break-inside: avoid; }

        tbody tr:nth-child(even) td { background: var(--cebra); }

        .vacio { color: var(--texto-suave); }

        .a-left { text-align: left; }
        .a-center { text-align: center; }
        .a-right { text-align: right; font-variant-numeric: tabular-nums; }
    </style>
</head>
<body>
    <header class="encabezado">
        <img src="{{ asset('images/Capital-Safi-SA-logo-.png') }}" alt="Capital SAFI">
        <div class="textos">
            <div class="modulo">Centro de Informes</div>
            <h1>{{ $titulo }}</h1>
            @if (filled($subtitulo))
                <h2>{{ $subtitulo }}</h2>
            @endif
        </div>
    </header>

    <dl class="resumen">
        <div><dt>Generado:</dt> <dd>{{ $generado }}</dd></div>
        @if (filled($generadoPor))
            <div><dt>Por:</dt> <dd>{{ $generadoPor }}</dd></div>
        @endif
        <div><dt>Filas:</dt> <dd>{{ number_format(count($filas), 0, ',', '.') }}</dd></div>
        <div class="filtros"><dt>Filtros:</dt> <dd>{{ $filtros === [] ? 'Sin filtros (todo el informe)' : implode(' · ', $filtros) }}</dd></div>
    </dl>

    <table>
        <colgroup>
            @foreach ($diseno->anchos as $ancho)
                <col style="width: {{ $ancho }}%">
            @endforeach
        </colgroup>
        <thead>
            <tr>
                @foreach ($cabeceras as $indice => $cabecera)
                    <th class="a-{{ $diseno->alineaciones[$indice] }}">{{ $cabecera }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $fila)
                <tr>
                    @foreach ($fila as $indice => $celda)
                        <td class="a-{{ $diseno->alineaciones[$indice] }}">
                            @if ($celda === '')
                                <span class="vacio">—</span>
                            @else
                                {!! nl2br(e($celda)) !!}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
