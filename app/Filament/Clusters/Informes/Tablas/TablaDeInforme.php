<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Support\Auditoria\AuditorInformes;
use App\Support\Informes\ColumnaDeInforme;
use App\Support\Informes\ExportadorInformeCsv;
use App\Support\Informes\ExportadorInformePdf;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tabla de solo lectura de un informe (o de una pestaña del informe).
 *
 * - Sin acciones de escritura: ni editar, ni borrar, ni selección en bloque.
 * - Las columnas se declaran una vez como ColumnaDeInforme y alimentan a la vez
 *   la tabla y el CSV.
 * - «Descargar CSV» y «Descargar PDF» exportan exactamente lo filtrado en
 *   pantalla, piden confirmación con el número de filas, solo aparecen con el
 *   permiso `Export:<Página>` y quedan en el registro de actividad.
 *
 * No se descubre como widget suelto: la monta su página (EsPaginaDeInforme) y
 * hereda su permiso. Como Livewire permite llamar al componente sin pasar por
 * la página, el permiso se comprueba también en cada petición.
 */
abstract class TablaDeInforme extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * Página del Centro de Informes que la muestra y de la que hereda permisos.
     *
     * @var class-string<Page>
     */
    protected static string $pagina;

    /**
     * Informes agregados: las filas salen de registros() y no de una consulta Eloquent.
     */
    protected static bool $conRegistrosPropios = false;

    /**
     * Atajo que abre el botón «Ver casos» del panel de control.
     */
    #[Locked]
    public ?string $casos = null;

    abstract public static function getEtiqueta(): string;

    /**
     * Parte variable del nombre del archivo: `informe-<nombre>-<fecha>.csv|pdf`.
     */
    abstract protected function nombreDeArchivo(): string;

    /**
     * @return list<ColumnaDeInforme>
     */
    abstract public function columnas(): array;

    public static function getIcono(): ?Heroicon
    {
        return null;
    }

    /**
     * @return Builder<Model>
     */
    protected function consulta(): Builder
    {
        throw new \LogicException(static::class.' debe definir consulta() o registros().');
    }

    /**
     * Filas calculadas a mano (solo con $conRegistrosPropios), ya filtradas.
     *
     * @param  array<string, mixed>|null  $filtros
     * @return list<array<string, mixed>>
     */
    protected function registros(?array $filtros, ?string $busqueda): array
    {
        return [];
    }

    /**
     * @return list<BaseFilter>
     */
    protected function filtros(): array
    {
        return [];
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table;
    }

    /**
     * Filtro «desde / hasta» con su etiqueta visible sobre la tabla.
     *
     * @param  Closure(Builder, ?string, ?string): Builder  $aplicar  Recibe las fechas en `Y-m-d`.
     */
    protected static function filtroRangoDeFechas(string $nombre, string $etiqueta, Closure $aplicar, ?string $desde = null, ?string $hasta = null): Filter
    {
        return Filter::make($nombre)
            ->label($etiqueta)
            ->schema([
                DatePicker::make('desde')->label("{$etiqueta}: desde")->displayFormat('d/m/Y')->default($desde),
                DatePicker::make('hasta')->label("{$etiqueta}: hasta")->displayFormat('d/m/Y')->default($hasta),
            ])
            ->columns(2)
            ->columnSpan(2)
            ->query(fn (Builder $query, array $data): Builder => blank($data['desde'] ?? null) && blank($data['hasta'] ?? null)
                ? $query
                : $aplicar($query, $data['desde'] ?? null, $data['hasta'] ?? null))
            ->indicateUsing(function (array $data) use ($etiqueta): array {
                $indicadores = [];

                foreach (['desde', 'hasta'] as $extremo) {
                    if (filled($data[$extremo] ?? null)) {
                        $indicadores[] = Indicator::make("{$etiqueta} {$extremo} ".CarbonImmutable::parse($data[$extremo])->format('d/m/Y'))
                            ->removeField($extremo);
                    }
                }

                return $indicadores;
            });
    }

    /**
     * Estado de los filtros que deja aplicado un «Ver casos»; null si la clave
     * no corresponde a esta tabla. La clave llega de la URL: solo se aceptan las
     * conocidas.
     *
     * @return array<string, mixed>|null
     */
    protected static function filtrosDeCasos(string $casos): ?array
    {
        return null;
    }

    /**
     * Cuántos casos hay en esta tabla para el atajo dado (insignia de la pestaña).
     */
    public static function contarCasos(string $casos): ?int
    {
        return null;
    }

    protected function textoSinDatos(): string
    {
        return 'No hay datos con estos filtros';
    }

    public static function canView(): bool
    {
        return static::$pagina::canAccess();
    }

    public static function permisoDeDescarga(): string
    {
        return 'Export:'.class_basename(static::$pagina);
    }

    public static function puedeDescargar(): bool
    {
        return (bool) auth()->user()?->can(static::permisoDeDescarga());
    }

    public function boot(): void
    {
        abort_unless(static::canView(), 403);
    }

    public function mount(?string $casos = null): void
    {
        $this->casos = $casos;

        $filtros = filled($casos) ? static::filtrosDeCasos($casos) : null;

        if ($filtros !== null) {
            $this->tableFilters = $filtros;
        }
    }

    public function table(Table $table): Table
    {
        $table = static::$conRegistrosPropios
            ? $table
                ->records(fn (?array $filters, ?string $search): array => $this->registros($filters, $search))
                ->paginated(false)
            : $table
                ->query(fn (): Builder => $this->consulta())
                ->paginated([25, 50, 100])
                ->defaultPaginationPageOption(25)
                ->paginationMode(PaginationMode::Default);

        return $this->configurarTabla($table
            ->heading(static::getEtiqueta())
            ->columns(array_map(fn (ColumnaDeInforme $columna) => $columna->columnaDeTabla(), $this->columnas()))
            ->filters($this->filtros())
            ->filtersFormColumns(2)
            ->persistFiltersInSession()
            ->striped()
            ->recordActions([])
            ->toolbarActions([])
            ->headerActions($this->accionesDeDescarga())
            ->emptyStateHeading($this->textoSinDatos())
            ->emptyStateDescription('Cambie o quite algún filtro para ver más resultados.')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle));
    }

    /**
     * @return list<Action>
     */
    protected function accionesDeDescarga(): array
    {
        return [$this->descargarCsvAction(), $this->descargarPdfAction()];
    }

    protected function descargarCsvAction(): Action
    {
        return Action::make('descargarCsv')
            ->label('Descargar CSV')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (): bool => static::puedeDescargar())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowDownTray)
            ->modalIconColor('primary')
            ->modalHeading('Descargar CSV')
            ->modalDescription(fn (): string => $this->descripcionDeDescarga())
            ->modalSubmitActionLabel('Descargar')
            ->action(fn (): ?StreamedResponse => $this->descargarCsv());
    }

    protected function descargarCsv(): ?StreamedResponse
    {
        abort_unless(static::puedeDescargar(), 403);

        $filas = $this->contarFilasParaDescargar();

        if ($filas === 0) {
            $this->avisarSinDatos();

            return null;
        }

        $this->auditarDescarga('CSV', $filas);

        return app(ExportadorInformeCsv::class)->descargar(
            $this->nombreDeArchivo(),
            $this->columnas(),
            $this->filasParaDescargar(),
        );
    }

    protected function descargarPdfAction(): Action
    {
        return Action::make('descargarPdf')
            ->label('Descargar PDF')
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->color('gray')
            ->visible(fn (): bool => static::puedeDescargar())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedDocumentArrowDown)
            ->modalIconColor('primary')
            ->modalHeading('Descargar PDF')
            ->modalDescription(fn (): string => $this->descripcionDeDescargaPdf())
            ->modalSubmitActionLabel('Descargar')
            ->action(fn (): ?StreamedResponse => $this->descargarPdf());
    }

    protected function descargarPdf(): ?StreamedResponse
    {
        abort_unless(static::puedeDescargar(), 403);

        $filas = $this->contarFilasParaDescargar();

        if ($filas === 0) {
            $this->avisarSinDatos();

            return null;
        }

        if ($filas > ExportadorInformePdf::MAXIMO_DE_FILAS) {
            Notification::make()
                ->warning()
                ->title('Demasiadas filas para un PDF')
                ->body($this->textoDeDemasiadasFilas($filas))
                ->send();

            return null;
        }

        $this->auditarDescarga('PDF', $filas);

        /** @var class-string<EsPaginaDeInforme> $pagina */
        $pagina = static::$pagina;

        return app(ExportadorInformePdf::class)->descargar(
            $this->nombreDeArchivo(),
            [
                'titulo' => $pagina::nombreDelInforme(),
                'subtitulo' => static::getEtiqueta(),
                'filtros' => $this->filtrosAplicados(),
            ],
            $this->columnas(),
            $this->filasParaDescargar(),
        );
    }

    protected function descripcionDeDescargaPdf(): string
    {
        $filas = $this->contarFilasParaDescargar();

        if ($filas > ExportadorInformePdf::MAXIMO_DE_FILAS) {
            return $this->textoDeDemasiadasFilas($filas);
        }

        return $this->descripcionDeDescarga().' El tamaño de hoja y la letra se ajustan solos para que entren todas las columnas.';
    }

    protected function textoDeDemasiadasFilas(int $filas): string
    {
        $cantidad = number_format($filas, 0, ',', '.');
        $maximo = number_format(ExportadorInformePdf::MAXIMO_DE_FILAS, 0, ',', '.');

        return "Hay {$cantidad} filas y el PDF admite hasta {$maximo}. Aplique algún filtro o descargue el CSV.";
    }

    protected function avisarSinDatos(): void
    {
        Notification::make()
            ->warning()
            ->title('No hay datos con estos filtros')
            ->body('Cambie o quite algún filtro e inténtelo de nuevo.')
            ->send();
    }

    protected function auditarDescarga(string $formato, int $filas): void
    {
        app(AuditorInformes::class)->descargado($this->nombreParaAuditoria(), $formato, $this->filtrosAplicados(), $filas);
    }

    /**
     * Misma consulta de la tabla (filtros, búsqueda y orden), sin paginar. El
     * desempate por la clave evita filas repetidas u omitidas entre lotes.
     *
     * @return iterable<Model|array<string, mixed>>
     */
    protected function filasParaDescargar(): iterable
    {
        if (static::$conRegistrosPropios) {
            return $this->registros($this->tableFilters, $this->getTableSearch());
        }

        $consulta = $this->getFilteredSortedTableQuery();

        return $consulta
            ->orderBy($consulta->getModel()->getQualifiedKeyName())
            ->lazy(500);
    }

    protected function contarFilasParaDescargar(): int
    {
        if (static::$conRegistrosPropios) {
            return count($this->registros($this->tableFilters, $this->getTableSearch()));
        }

        return $this->getFilteredTableQuery()->count();
    }

    /**
     * Etiquetas de los filtros y la búsqueda aplicados, como se ven sobre la tabla.
     *
     * @return list<string>
     */
    protected function filtrosAplicados(): array
    {
        return array_values(array_map(
            fn (Indicator $indicador): string => trim(strip_tags((string) $indicador->getLabel())),
            $this->getTable()->getFilterIndicators(),
        ));
    }

    protected function descripcionDeDescarga(): string
    {
        $filas = $this->contarFilasParaDescargar();

        if ($filas === 0) {
            return 'No hay datos con estos filtros. Cambie o quite algún filtro e inténtelo de nuevo.';
        }

        $cantidad = number_format($filas, 0, ',', '.').($filas === 1 ? ' fila' : ' filas');
        $filtros = $this->filtrosAplicados();

        return $filtros === []
            ? "Se descargarán {$cantidad}, sin filtros (todo el informe)."
            : "Se descargarán {$cantidad} con estos filtros: ".implode(' · ', $filtros).'.';
    }

    protected function nombreParaAuditoria(): string
    {
        /** @var class-string<EsPaginaDeInforme> $pagina */
        $pagina = static::$pagina;
        $nombre = $pagina::nombreDelInforme();

        return count($pagina::tablas()) > 1 ? "{$nombre} · ".static::getEtiqueta() : $nombre;
    }
}
