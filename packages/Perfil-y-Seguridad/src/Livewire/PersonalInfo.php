<?php

namespace CapitalSafi\Breezy\Livewire;

use CapitalSafi\Breezy\BreezyPlugin;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PersonalInfo extends MyProfileComponent
{
    protected string $view = 'filament-breezy::livewire.personal-info';

    public ?array $data = [];

    public $user;

    public $userClass;

    public bool $hasAvatars;

    public array $only = ['name', 'email'];

    public static $sort = 10;

    public function mount(): void
    {
        $plugin = BreezyPlugin::get();

        $this->user = $plugin->auth()->user();
        $this->userClass = get_class($this->user);
        $this->hasAvatars = $plugin->hasAvatars();

        if ($plugin->hasCustomPersonalInfoFields()) {
            $this->only = $this->getCustomFieldNames();
        } elseif ($this->hasAvatars) {
            $this->only[] = $plugin->getAvatarUploadComponent()->getStatePath(false);
        }

        $this->form->fill($this->user->only($this->only));
    }

    public function getHeading(): string
    {
        return BreezyPlugin::get()->getPersonalInfoHeading();
    }

    public function getDescription(): string
    {
        return BreezyPlugin::get()->getPersonalInfoDescription();
    }

    /**
     * Campos propios del proyecto (`personalInfo(fields:)`), con los de solo lectura deshabilitados
     * y fuera del estado que se guarda.
     *
     * @return array<int, mixed>
     */
    protected function getCustomFieldComponents(): array
    {
        $readOnly = BreezyPlugin::get()->getPersonalInfoReadOnly();

        return collect(BreezyPlugin::get()->getPersonalInfoFields($this->user))
            ->map(function (mixed $component) use ($readOnly): mixed {
                if ($component instanceof Field && in_array($component->getName(), $readOnly, true)) {
                    $component->disabled()->dehydrated(false);
                }

                return $component;
            })
            ->all();
    }

    /**
     * @return list<string>
     */
    protected function getCustomFieldNames(): array
    {
        return collect(BreezyPlugin::get()->getPersonalInfoFields($this->user))
            ->filter(fn (mixed $component): bool => $component instanceof Field)
            ->map(fn (Field $component): string => $component->getName())
            ->values()
            ->all();
    }

    protected function getProfileFormSchema(): array
    {
        if (BreezyPlugin::get()->hasCustomPersonalInfoFields()) {
            return $this->getCustomFieldComponents();
        }

        $groupFields = Group::make($this->getProfileFormComponents())
            ->columnSpan($this->hasAvatars ? 2 : 3);

        return ($this->hasAvatars)
            ? [filament('filament-breezy')->getAvatarUploadComponent(), $groupFields]
            : [$groupFields];
    }

    protected function getProfileFormComponents(): array
    {
        return [
            $this->getNameComponent(),
            $this->getEmailComponent(),
            $this->getCurrentPasswordComponent(),
        ];
    }

    protected function getNameComponent(): TextInput
    {
        return TextInput::make('name')
            ->required()
            ->label(__('filament-breezy::default.fields.name'));
    }

    protected function getEmailComponent(): TextInput
    {
        return TextInput::make('email')
            ->required()
            ->email()
            ->live(onBlur: true)
            ->unique($this->userClass, ignorable: $this->user)
            ->label(__('filament-breezy::default.fields.email'));
    }

    protected function getCurrentPasswordComponent(): TextInput
    {
        return TextInput::make('current_password')
            ->password()
            ->rule('current_password')
            ->required()
            ->autocomplete('current-password')
            ->visible(fn (Get $get): bool => $get('email') !== $this->user->email)
            ->label(__('filament-breezy::default.password_confirm.current_password'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->getProfileFormSchema())
            ->columns(BreezyPlugin::get()->hasCustomPersonalInfoFields() ? BreezyPlugin::get()->getPersonalInfoColumns() : 3)
            ->statePath('data');
    }

    public function submit(): void
    {
        $plugin = BreezyPlugin::get();
        $editable = array_values(array_diff($this->only, $plugin->getPersonalInfoReadOnly()));

        $data = collect($this->form->getState())->only($editable)->all();

        if ($saveUsing = $plugin->getPersonalInfoSaveUsing()) {
            $plugin->evaluate($saveUsing, ['user' => $this->user, 'data' => $data]);
        } else {
            $this->user->update($data);
        }

        $this->user->refresh();
        $this->form->fill($this->user->only($this->only));
        $this->sendNotification();
    }

    protected function sendNotification(): void
    {
        Notification::make()
            ->success()
            ->title(__('filament-breezy::default.profile.personal_info.notify'))
            ->send();
    }
}
