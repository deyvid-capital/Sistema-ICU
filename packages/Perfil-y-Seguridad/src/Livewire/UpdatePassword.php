<?php

namespace CapitalSafi\Breezy\Livewire;

use CapitalSafi\Breezy\BreezyPlugin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UpdatePassword extends MyProfileComponent
{
    protected string $view = 'filament-breezy::livewire.update-password';

    public ?array $data = [];

    public $user;

    public static $sort = 20;

    public function mount(): void
    {
        $this->user = Filament::getCurrentOrDefaultPanel()->auth()->user();
    }

    public function getHeading(): string
    {
        return BreezyPlugin::get()->getPasswordHeading();
    }

    public function getDescription(): string
    {
        return BreezyPlugin::get()->getPasswordDescription();
    }

    public function form(Schema $schema): Schema
    {
        $plugin = BreezyPlugin::get();
        $revealable = $plugin->isPasswordRevealable();

        return $schema
            ->components([
                TextInput::make('current_password')
                    ->label(__('filament-breezy::default.password_confirm.current_password'))
                    ->required()
                    ->password()
                    ->revealable($revealable)
                    ->autocomplete('current-password')
                    ->rule('current_password')
                    ->visible($plugin->getPasswordUpdateRequiresCurrent()),
                TextInput::make('new_password')
                    ->label(__('filament-breezy::default.fields.new_password'))
                    ->password()
                    ->revealable($revealable)
                    ->autocomplete('new-password')
                    ->rules($plugin->getPasswordUpdateRules())
                    ->required(),
                TextInput::make('new_password_confirmation')
                    ->label(__('filament-breezy::default.fields.new_password_confirmation'))
                    ->password()
                    ->revealable($revealable)
                    ->autocomplete('new-password')
                    ->same('new_password')
                    ->required(),
            ])
            ->statePath('data');
    }

    /**
     * Guarda la contraseña nueva. Si el proyecto configuró `password(afterChange:)`, esa closure
     * corre dentro de la misma transacción: si falla, la contraseña no cambia.
     */
    public function submit(): void
    {
        $state = $this->form->getState();
        $newPassword = (string) $state['new_password'];
        $currentPassword = (string) ($state['current_password'] ?? '');
        $newHash = Hash::make($newPassword);
        $plugin = BreezyPlugin::get();
        $afterChange = $plugin->getPasswordAfterChange();

        DB::connection($this->user->getConnectionName())->transaction(function () use ($plugin, $afterChange, $currentPassword, $newPassword, $newHash): void {
            if ($afterChange !== null) {
                $plugin->evaluate($afterChange, [
                    'user' => $this->user,
                    'currentPassword' => $currentPassword,
                    'newPassword' => $newPassword,
                    'newHash' => $newHash,
                ]);
            }

            $this->user->forceFill([
                'password' => $newHash,
                'remember_token' => Str::random(60),
            ])->save();
        });

        session()->forget('password_hash_'.Auth::getDefaultDriver());
        $this->reset(['data']);

        Notification::make()
            ->success()
            ->title(__('filament-breezy::default.profile.password.notify'))
            ->send();
    }
}
