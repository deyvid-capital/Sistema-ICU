<?php

namespace CapitalSafi\Breezy\Tests\Fixtures;

use CapitalSafi\Breezy\Filament\Actions\ResetTwoFactorAction;
use CapitalSafi\Breezy\Filament\Actions\TerminateSessionsAction;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Livewire\Component;

/**
 * Página mínima de «seguridad de un usuario» para probar las acciones de administración.
 */
class UserSecurityComponent extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public int $targetId;

    public static ?Closure $authorizeUsing = null;

    protected function target(): TestUser
    {
        return TestUser::query()->findOrFail($this->targetId);
    }

    public function resetTwoFactorAction(): Action
    {
        return $this->authorizeIfNeeded(ResetTwoFactorAction::make()->record($this->target()));
    }

    public function terminateSessionsAction(): Action
    {
        return $this->authorizeIfNeeded(TerminateSessionsAction::make()->record($this->target()));
    }

    protected function authorizeIfNeeded(Action $action): Action
    {
        return static::$authorizeUsing ? $action->authorize(static::$authorizeUsing) : $action;
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                {{ $this->resetTwoFactorAction }}
                {{ $this->terminateSessionsAction }}
                <x-filament-actions::modals />
            </div>
        BLADE;
    }
}
