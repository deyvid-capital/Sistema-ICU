<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Filament\Clusters\Informes\Pages\InformeAltasBajas;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Models\Movimiento;
use App\Models\PdfMovimiento;
use App\Support\Informes\ColumnaDeInforme;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AltasBajasTabla extends TablaDeInforme
{
    use ConDatosDePersona;

    protected static string $pagina = InformeAltasBajas::class;

    public static function getEtiqueta(): string
    {
        return 'Movimientos de personal';
    }

    public static function getIcono(): Heroicon
    {
        return Heroicon::OutlinedArrowsRightLeft;
    }

    protected function nombreDeArchivo(): string
    {
        return 'altas-y-bajas';
    }

    protected function consulta(): Builder
    {
        return Movimiento::query()->with(['usuario.area', 'cargo', 'pdfs']);
    }

    public function columnas(): array
    {
        return [
            ColumnaDeInforme::make('fecha', 'Fecha')->fecha()->ordenable(),
            ColumnaDeInforme::make('tipo', 'Tipo')
                ->badge(fn (?string $state): string => $state === 'Alta' ? 'success' : 'danger'),
            $this->columnaPersona(),
            $this->columnaArea(),
            ColumnaDeInforme::make('cargo.cargo', 'Cargo'),
            ColumnaDeInforme::make('pdf_firmado', '¿Tiene PDF firmado?')
                ->valor(fn (Movimiento $movimiento): bool => $movimiento->pdfs->contains(fn (PdfMovimiento $pdf): bool => $pdf->estaFirmado()))
                ->booleano(),
        ];
    }

    protected function filtros(): array
    {
        return [
            SelectFilter::make('tipo')
                ->label('Tipo')
                ->options(['Alta' => 'Alta', 'Baja' => 'Baja']),
            static::filtroRangoDeFechas(
                'periodo',
                'Fecha',
                fn (Builder $query, ?string $desde, ?string $hasta): Builder => $query
                    ->when($desde, fn (Builder $q): Builder => $q->whereDate('fecha', '>=', $desde))
                    ->when($hasta, fn (Builder $q): Builder => $q->whereDate('fecha', '<=', $hasta)),
                desde: today()->startOfMonth()->toDateString(),
                hasta: today()->endOfMonth()->toDateString(),
            ),
            $this->filtroArea(),
            SelectFilter::make('cargo')
                ->label('Cargo')
                ->relationship('cargo', 'cargo')
                ->searchable()
                ->preload()
                ->multiple(),
        ];
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort('fecha', 'desc');
    }
}
