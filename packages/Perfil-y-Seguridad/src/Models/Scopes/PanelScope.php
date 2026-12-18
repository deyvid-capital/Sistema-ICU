<?php

namespace CapitalSafi\Breezy\Models\Scopes;

use CapitalSafi\Breezy\BreezyPlugin;
use Filament\Exceptions\NoDefaultPanelSetException;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limita los secretos 2FA al panel actual.
 *
 * - Panel con Breezy y `scopeToPanel` activo: ese panel.
 * - Panel con Breezy y `scopeToPanel: false`: sin límite.
 * - Panel sin Breezy (p. ej. la guía de usuario): el panel por defecto, que es donde el usuario
 *   configura su 2FA.
 */
class PanelScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     *
     * @throws NoDefaultPanelSetException
     */
    public function apply(Builder $builder, Model $model)
    {
        $plugin = BreezyPlugin::current();

        if ($plugin !== null && ! $plugin->scopeTwoFactorAuthenticationToPanel()) {
            return;
        }

        $panelId = $plugin !== null
            ? Filament::getCurrentOrDefaultPanel()->getId()
            : Filament::getDefaultPanel()->getId();

        $builder->where($model->qualifyColumn('panel_id'), $panelId);
    }
}
