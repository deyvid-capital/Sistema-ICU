<?php

namespace CapitalSafi\Breezy\Livewire;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Livewire\Component;

class MyProfileComponent extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    public static $sort = 0;

    /**
     * Prefer the Livewire alias assigned at resolve time so a subclass can keep
     * the myProfileComponents key (e.g. personal_info) without overriding getName().
     *
     * Sin tipo de retorno: las subclases de la app (ICU) aún declaran getName()
     * sin `: string`; añadir el tipo aquí provocaría un error fatal al instalar.
     */
    public function getName()
    {
        if (isset($this->__name) && is_string($this->__name) && $this->__name !== '') {
            return $this->__name;
        }

        return str(static::class)->afterLast('\\')->snake()->toString();
    }

    public function render()
    {
        return view($this->view);
    }

    public static function canView(): bool
    {
        return true;
    }

    public static function getSort(): int
    {
        return static::$sort;
    }

    public static function setSort(int $sort): void
    {
        static::$sort = $sort;
    }
}
