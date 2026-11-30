<?php

namespace App\Filament\Resources\Software\Schemas;

use App\Filament\Forms\Components\CrudSelect;
use App\Models\CategoriaSoftware;
use App\Rules\NombreUnicoSinMayusculas;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SoftwareForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del software')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('nombre_software')
                                    ->label('Nombre del software')
                                    ->required()
                                    ->maxLength(150)
                                    ->unique(ignoreRecord: true),
                                static::selectorDeCategoria()
                                    ->required(),
                                Toggle::make('estado')
                                    ->label('Activo')
                                    ->helperText('Si el software no está activo, se desactivarán todas las licencias de usuario que tengan asignado este software')
                                    ->default(true)
                                    ->required(),
                                DatePicker::make('fecha_autorizacion')
                                    ->label('Fecha de autorización'),
                            ]),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->rows(4)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Categoría: se crea, edita y elimina desde el desplegable (reemplaza al
     * resource de categorías). El código, que enlaza con el enum CategoriasSoftware,
     * se genera del nombre al crear y nunca cambia. Las categorías del enum y las
     * que tienen software no se pueden eliminar.
     */
    protected static function selectorDeCategoria(): CrudSelect
    {
        $formulario = [
            TextInput::make('nombre')
                ->label('Nombre')
                ->placeholder('Ej. Diseño gráfico')
                ->prefixIcon(Heroicon::OutlinedTag)
                ->required()
                ->maxLength(100)
                ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(
                    CategoriaSoftware::class,
                    'nombre',
                    'Ya existe una categoría con este nombre.',
                    $record?->getKey(),
                ))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
            Textarea::make('descripcion')
                ->label('Descripción')
                ->rows(3)
                ->maxLength(1000),
        ];

        return CrudSelect::make('categoria_id')
            ->label('Categoría')
            ->optionsFromModel(
                CategoriaSoftware::class,
                'nombre',
                fn (Builder $query): Builder => $query->withCount('software'),
            )
            ->optionIcon(Heroicon::OutlinedTag)
            ->placeholder('Elige una categoría')
            ->noOptionsMessage('Aún no hay categorías. Usa «+ Crear» para agregar la primera.')
            ->createOptionForm($formulario)
            ->editOptionForm($formulario)
            ->createOptionUsing(fn (array $data): string => (string) CategoriaSoftware::query()->create([
                ...$data,
                'codigo' => static::codigoDisponible($data['nombre']),
            ])->getKey())
            ->createOptionModalHeading('Nueva categoría')
            ->editOptionModalHeading('Editar categoría')
            ->canDeleteOption(fn (?Model $record): bool => $record instanceof CategoriaSoftware
                && $record->enum() === null
                && (int) $record->getAttribute('software_count') === 0
                && Gate::allows('delete', $record));
    }

    /**
     * Código interno a partir del nombre («Diseño gráfico» → diseno_grafico),
     * con sufijo si ya existe.
     */
    protected static function codigoDisponible(string $nombre): string
    {
        $base = Str::limit(Str::slug($nombre, '_'), 45, '') ?: 'categoria';
        $codigo = $base;
        $sufijo = 2;

        while (CategoriaSoftware::query()->where('codigo', $codigo)->exists()) {
            $codigo = "{$base}_{$sufijo}";
            $sufijo++;
        }

        return $codigo;
    }
}
