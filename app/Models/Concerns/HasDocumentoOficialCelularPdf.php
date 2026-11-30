<?php

namespace App\Models\Concerns;

use App\Enums\CelularFormularioPdfTipo;
use App\Models\PdfCelular;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasDocumentoOficialCelularPdf
{
    abstract public static function formularioPdfTipo(): CelularFormularioPdfTipo;

    abstract public function pdfs(): MorphMany;

    abstract public function firmantes(): MorphMany;

    protected static function bootHasDocumentoOficialCelularPdf(): void
    {
        // Los documentos de celulares no tienen papelera: al eliminarlos se van
        // también sus PDF y sus firmantes (definitivamente).
        static::deleting(function (Model $model): void {
            $model->pdfs()
                ->get()
                ->each
                ->delete();

            $model->firmantes()
                ->withTrashed()
                ->get()
                ->each
                ->forceDelete();
        });
    }

    public function documentoOficial(): ?PdfCelular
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
