<?php

namespace App\Models\Concerns;

use App\Enums\EquipoFormularioPdfTipo;
use App\Models\PdfEquipo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

trait HasDocumentoOficialPdf
{
    abstract public static function formularioPdfTipo(): EquipoFormularioPdfTipo;

    abstract public function pdfs(): MorphMany;

    protected static function bootHasDocumentoOficialPdf(): void
    {
        // Con papelera los PDF se borran al eliminar definitivamente; sin papelera
        // (entregas y recepciones) se van al eliminar, junto con sus firmantes.
        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::forceDeleting(function (Model $model): void {
                $model->pdfs()
                    ->withTrashed()
                    ->get()
                    ->each
                    ->forceDelete();
            });

            return;
        }

        static::deleting(function (Model $model): void {
            $model->pdfs()
                ->withTrashed()
                ->get()
                ->each
                ->forceDelete();

            if (method_exists($model, 'firmantes')) {
                $model->firmantes()
                    ->withTrashed()
                    ->get()
                    ->each
                    ->forceDelete();
            }
        });
    }

    public function documentoOficial(): ?PdfEquipo
    {
        return $this->pdfs()
            ->where('nombre', static::formularioPdfTipo()->nombreOficial())
            ->latest('id')
            ->first();
    }

    public function hasDocumentoOficial(): bool
    {
        $documento = $this->documentoOficial();

        return $documento !== null && $documento->hasStoredDocument();
    }
}
