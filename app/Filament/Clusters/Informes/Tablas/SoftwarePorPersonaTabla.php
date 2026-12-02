<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Filament\Clusters\Informes\Pages\InformeSoftwareLicencias;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Models\Software;
use App\Models\SoftwareUsuario;
use App\Support\Informes\ColumnaDeInforme;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SoftwarePorPersonaTabla extends TablaDeInforme
{
    use ConDatosDePersona;

    protected static string $pagina = InformeSoftwareLicencias::class;

    public static function getEtiqueta(): string
    {
        return 'Software por persona';
    }

    protected function nombreDeArchivo(): string
    {
        return 'software-por-persona';
    }

    protected function consulta(): Builder
    {
        return SoftwareUsuario::query()->with([...$this->relacionesDePersona(), 'software:id_software,nombre_software']);
    }

    public function columnas(): array
    {
        return [
            $this->columnaPersona(),
            $this->columnaArea(),
            $this->columnaCargo(),
            $this->columnaEstadoPersona(),
            ColumnaDeInforme::make('software.nombre_software', 'Software'),
            ColumnaDeInforme::make('estado', 'Instalado')->booleano(),
            ColumnaDeInforme::make('created_at', 'Registrado el')->fecha(enZonaHoraria: true)->ordenable(),
        ];
    }

    protected function filtros(): array
    {
        return [
            SelectFilter::make('software')
                ->label('Software')
                ->options(fn (): array => Software::query()->orderBy('nombre_software')->pluck('nombre_software', 'id_software')->all())
                ->searchable()
                ->multiple()
                ->query(fn (Builder $query, array $data): Builder => blank($data['values'] ?? null)
                    ? $query
                    : $query->whereIn('id_software', $data['values'])),
            TernaryFilter::make('estado')
                ->label('Instalado')
                ->placeholder('Todos')
                ->trueLabel('Sí')
                ->falseLabel('No'),
            $this->filtroEstadoPersona(),
            $this->filtroArea(),
            $this->filtroCargo(),
        ];
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc');
    }
}
