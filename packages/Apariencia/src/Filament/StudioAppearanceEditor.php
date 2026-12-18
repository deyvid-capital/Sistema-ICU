<?php

namespace CapitalSafi\Apariencia\Filament;

use CapitalSafi\Apariencia\Enums\LogoPlate;
use CapitalSafi\Apariencia\Rules\ValidStudioImage;
use CapitalSafi\Apariencia\Support\Images\ImageProfile;
use CapitalSafi\Apariencia\Support\Images\InvalidImageException;
use CapitalSafi\Apariencia\Support\Images\StudioImageProcessor;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use CapitalSafi\Apariencia\Support\StudioTheme;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Editor compartido: apariencia global y «Mi apariencia».
 * Pestañas (Tema, Colores, Texto, Marca, Perfiles) + vista previa fija.
 * Los campos ocultos siguen guardándose (dehydratedWhenHidden).
 */
class StudioAppearanceEditor
{
    public const SOLID_SKINS = ['classic', 'soft'];

    /**
     * @return array<Component>
     */
    public static function components(bool $forUser = false): array
    {
        return [
            Actions::make([
                static::resetAppearanceAction($forUser),
                static::saveAppearanceAction(),
            ])
                ->sticky()
                ->alignment(Alignment::Start)
                ->extraAttributes(['class' => 'fi-studio-save-bar'])
                ->columnSpanFull(),

            View::make('apariencia::live-preview')->columnSpanFull(),

            Grid::make(['default' => 1, 'lg' => 5])
                ->extraAttributes(['class' => 'fi-studio-editor-grid'])
                ->schema([
                    Tabs::make('studioTabs')
                        ->persistTabInQueryString('studio-tab')
                        ->extraAttributes(['class' => 'fi-studio-editor-tabs fi-studio-editor-controls'])
                        ->columnSpan(['lg' => 3])
                        ->tabs(array_values(array_filter([
                            static::themeTab($forUser),
                            static::colorsTab($forUser),
                            static::layoutTab($forUser),
                            $forUser ? null : static::brandTab(),
                            $forUser ? null : static::profilesTab(),
                        ]))),

                    View::make('apariencia::components.preview')
                        ->viewData(['forUser' => $forUser])
                        ->columnSpan(['lg' => 2]),
                ]),
        ];
    }

    protected static function themeTab(bool $forUser): Tab
    {
        return Tab::make(__('Theme'))
            ->id('tema')
            ->icon(Heroicon::Swatch)
            ->schema([
                Hidden::make('theme')->dehydratedWhenHidden(),

                View::make('apariencia::components.theme-cards')
                    ->viewData(['forUser' => $forUser])
                    ->visible(fn (): bool => ! $forUser)
                    ->columnSpanFull(),

                Section::make(__('Theme mode'))
                    ->description(__('How the panel chooses light or dark.'))
                    ->schema(array_values(array_filter([
                        $forUser ? null : Select::make('dark_mode')
                            ->label(__('Dark Mode'))
                            ->helperText(__('"Light only" and "Dark only" hide the light/dark switch from the user menu.'))
                            ->options(static::translatedOptions('dark_modes'))
                            ->in(array_keys(config('apariencia.dark_modes', [])))
                            ->live()
                            ->dehydratedWhenHidden()
                            ->required(),
                        $forUser ? null : Select::make('default_theme_mode')
                            ->label(__('Default Mode'))
                            ->helperText(__('Used until a user picks a mode themselves.'))
                            ->options(static::translatedOptions('default_theme_modes'))
                            ->in(array_keys(config('apariencia.default_theme_modes', [])))
                            ->dehydratedWhenHidden()
                            ->required(),
                        ...($forUser ? [
                            ...static::themePair('skin', fn (string $key) => ToggleButtons::make($key)
                                ->label(__('Skin'))
                                ->options(fn () => static::skinOptions($forUser, $key))
                                ->icons([
                                    'classic' => 'heroicon-o-squares-2x2',
                                    'soft' => 'heroicon-o-cloud',
                                ])
                                ->in(fn () => array_keys(static::skinOptions($forUser, $key)))
                                ->extraAttributes(['class' => 'fi-studio-skin-options'])
                                ->inline()
                                ->live()
                                ->dehydratedWhenHidden()
                                ->required()),
                        ] : []),
                    ]))),
            ]);
    }

    protected static function colorsTab(bool $forUser): Tab
    {
        return Tab::make(__('Colors'))
            ->id('colores')
            ->icon(Heroicon::PaintBrush)
            ->schema([
                ToggleButtons::make('edit_mode')
                    ->label(__('Mode to edit'))
                    ->helperText(__('Colors are saved separately for each mode.'))
                    ->options(['light' => __('Light theme'), 'dark' => __('Dark theme')])
                    ->icons(['light' => 'heroicon-o-sun', 'dark' => 'heroicon-o-moon'])
                    ->grouped()
                    ->inline()
                    ->live()
                    ->dehydrated(false)
                    // required → radios+label (no <button>); evita el relleno primario OBS-001.
                    ->required()
                    ->columnSpanFull(),

                Actions::make([
                    Action::make('copyStudioTheme')
                        ->label(fn (Get $get): string => ($get('edit_mode') ?? 'light') === 'dark'
                            ? __('Copy to light theme')
                            : __('Copy to dark theme'))
                        ->icon('heroicon-m-document-duplicate')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription(__('Copy this mode’s style, text colors and effects to the other mode? Background, card, input and border colors stay separate. Save to keep the result.'))
                        ->action(function (Get $get, Set $set): void {
                            $from = ($get('edit_mode') ?? 'light') === 'dark' ? 'dark' : 'light';
                            $to = $from === 'light' ? 'dark' : 'light';

                            foreach (config("apariencia.theme_keys.{$from}") as $key) {
                                if (! str_ends_with($key, 'background') && ! str_ends_with($key, 'surface') && ! str_ends_with($key, 'input') && ! str_ends_with($key, 'border')) {
                                    $base = str_starts_with($key, 'dark_') ? substr($key, 5) : $key;
                                    $set($to === 'dark' ? "dark_{$base}" : $base, $get($key));
                                }
                            }

                            $set('edit_mode', $to);
                        }),
                ])->alignment(Alignment::Start),

                Section::make(__('Main and status'))
                    ->collapsible()
                    ->schema([
                        Grid::make(['default' => 2, 'xl' => 3])
                            ->schema([
                                ...($forUser
                                    ? static::themePair('primary', fn (string $key) => static::colorRow($key, __('Main color'))
                                        ->afterStateUpdated(fn (Set $set) => $set('theme', null)))
                                    : [
                                        ...static::themePair('primary', fn (string $key) => static::colorRow($key, __('Main color'))
                                            ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                        ...static::themePair('success', fn (string $key) => static::colorRow($key, __('Success Color'))
                                            ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                        ...static::themePair('warning', fn (string $key) => static::colorRow($key, __('Warning Color'))
                                            ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                        ...static::themePair('danger', fn (string $key) => static::colorRow($key, __('Danger Color'))
                                            ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                        ...static::themePair('info', fn (string $key) => static::colorRow($key, __('Info Color'))
                                            ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                    ]),
                            ]),
                    ]),

                Section::make(__('Background, cards, fields and borders'))
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        ...static::themePair('backdrop', fn (string $key) => ToggleButtons::make($key)
                            ->label(__('Backdrop'))
                            ->options(fn () => static::backdropOptions($forUser, $key))
                            ->extraAttributes(['class' => 'fi-studio-backdrop-options'])
                            ->in(fn () => array_keys(static::backdropOptions($forUser, $key)))
                            ->inline()
                            ->live()
                            ->dehydratedWhenHidden()
                            ->required()
                            ->columnSpanFull()),
                        Grid::make(['default' => 2, 'xl' => 3])
                            ->schema([
                                ...static::themePair('background', fn (string $key) => static::colorRow($key, __('Base background color'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                ...static::themePair('surface', fn (string $key) => static::colorRow($key, __('Cards'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                ...static::themePair('input', fn (string $key) => static::colorRow($key, __('Input Background'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                ...static::themePair('border', fn (string $key) => static::colorRow($key, __('Border Color'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                            ]),
                        ...($forUser ? [] : [
                            ...static::themePair('backdrop_image', fn (string $key) => static::secureUpload($key, ImageProfile::Backdrop)
                                ->label(__('Backdrop Image'))
                                ->helperText(__('Shown after saving. Large, soft images work best. Re-encoded to WebP.'))
                                ->required(fn (Get $get): bool => $get($key === 'dark_backdrop_image' ? 'dark_backdrop' : 'backdrop') === 'image')
                                ->columnSpanFull(), fn (Get $get): bool => static::editingValue($get, 'backdrop') === 'image'),
                        ]),
                    ]),

                Section::make(__('Text'))
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Grid::make(['default' => 2, 'xl' => 3])
                            ->schema([
                                ...static::themePair('text_color', fn (string $key) => static::colorRow($key, __('Text color'))
                                    ->helperText(__('Headings, content and all sidebar item labels.'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                ...static::themePair('muted_text_color', fn (string $key) => static::colorRow($key, __('Secondary text color'))
                                    ->helperText(__('Descriptions, hints and sidebar group headings.'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                            ]),
                    ]),

                Section::make(__('Sidebar accents'))
                    ->description(__('Icons and the active item. The sidebar background matches the page.'))
                    ->collapsible()
                    ->collapsed()
                    ->visible(fn (): bool => ! $forUser)
                    ->schema([
                        Grid::make(['default' => 2, 'xl' => 3])
                            ->schema([
                                ...static::themePair('sidebar_icon_color', fn (string $key) => static::optionalColorRow($key, __('Sidebar icons'))
                                    ->helperText(__('Icons of the menu items. Empty = automatic (theme gray).'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                                ...static::themePair('sidebar_active_color', fn (string $key) => static::optionalColorRow($key, __('Active item highlight'))
                                    ->helperText(__('Background, icon and label of the selected item. Empty = main color.'))
                                    ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                            ]),
                    ]),

                Section::make(__('Gray scale'))
                    ->description(__('Neutral gray palette (50–950) for text, shadows and subtle backgrounds.'))
                    ->collapsible()
                    ->collapsed()
                    ->visible(fn (): bool => ! $forUser)
                    ->schema([
                        Grid::make(4)->dehydratedWhenHidden()->schema(collect(StudioTheme::GRAY_SHADES)->flatMap(
                            fn (int $shade) => static::themePair("gray_palette.{$shade}", fn (string $key) => static::colorRow($key, (string) $shade)
                                ->afterStateUpdated(fn (Set $set) => $set('theme', null))),
                        )->all()),
                    ]),
            ]);
    }

    protected static function layoutTab(bool $forUser): Tab
    {
        return Tab::make(__('Text and layout'))
            ->id('texto')
            ->icon(Heroicon::Language)
            ->schema([
                Section::make(__('Reading and layout'))
                    ->schema([
                        ToggleButtons::make('font_size')
                            ->label(__('Text size'))
                            ->options(['sm' => __('Small'), 'md' => __('Standard'), 'lg' => __('Large'), 'xl' => __('Extra large')])
                            ->in(array_keys(config('apariencia.font_sizes', [])))
                            ->inline()
                            ->dehydratedWhenHidden()
                            ->required(),
                        ...($forUser ? [] : [
                            Select::make('font_latin')
                                ->label(__('Font'))
                                ->helperText(__('Lato is included and works offline; the other fonts are loaded from Google Fonts (internet required).'))
                                ->options(config('apariencia.fonts.latin', []))
                                ->in(array_keys(config('apariencia.fonts.latin', [])))
                                ->searchable()
                                ->dehydratedWhenHidden()
                                ->required(),
                            Select::make('density')
                                ->label(__('Density'))
                                ->options(static::translatedOptions('densities'))
                                ->in(array_keys(config('apariencia.densities', [])))
                                ->dehydratedWhenHidden()
                                ->required(),
                            Select::make('radius')
                                ->label(__('Corner Radius'))
                                ->options(static::translatedOptions('radii'))
                                ->in(array_keys(config('apariencia.radii', [])))
                                ->dehydratedWhenHidden()
                                ->required(),
                            ...static::themePair('skin', fn (string $key) => ToggleButtons::make($key)
                                ->label(__('Skin'))
                                ->options(fn () => static::skinOptions($forUser, $key))
                                ->icons([
                                    'classic' => 'heroicon-o-squares-2x2',
                                    'soft' => 'heroicon-o-cloud',
                                ])
                                ->in(fn () => array_keys(static::skinOptions($forUser, $key)))
                                ->extraAttributes(['class' => 'fi-studio-skin-options'])
                                ->inline()
                                ->live()
                                ->dehydratedWhenHidden()
                                ->required()),
                            ToggleButtons::make('sidebar_style')
                                ->label(__('Sidebar Style'))
                                ->helperText(__('"Collapsible to icons" takes effect after saving.'))
                                ->options(static::translatedOptions('sidebar_styles'))
                                ->in(array_keys(config('apariencia.sidebar_styles', [])))
                                ->inline()
                                ->dehydratedWhenHidden()
                                ->required()
                                ->columnSpanFull(),
                        ]),
                    ]),
            ]);
    }

    protected static function brandTab(): Tab
    {
        $logo = config('apariencia.images.profiles.logo', []);
        $favicon = config('apariencia.images.profiles.favicon', []);

        return Tab::make(__('Brand'))
            ->id('marca')
            ->icon(Heroicon::BuildingOffice)
            ->schema([
                Section::make(__('Logo'))
                    ->description(__('Light and dark logos for the whole system. Files are re-encoded on upload.'))
                    ->columns(2)
                    ->schema([
                        static::secureUpload('logo_light', ImageProfile::Logo)
                            ->label(__('Light logo'))
                            ->helperText(__('Shown on the light sidebar and login. PNG, JPEG or WebP, up to :size KB.', ['size' => $logo['max_kb'] ?? 2048]))
                            ->extraAttributes(['class' => 'fi-studio-logo-upload fi-studio-logo-upload--light']),
                        static::secureUpload('logo_dark', ImageProfile::Logo)
                            ->label(__('Dark logo'))
                            ->helperText(__('Optional. If empty, the light logo is used in dark mode.'))
                            ->extraAttributes(['class' => 'fi-studio-logo-upload fi-studio-logo-upload--dark']),
                        TextInput::make('logo_height')
                            ->label(__('Logo height'))
                            ->helperText(__('CSS size between 1rem and 6rem, or 16px and 96px (for example 2.5rem).'))
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (! StudioTheme::isValidLogoHeight($value)) {
                                    $fail(__('Logo height must be between 1rem and 6rem (or 16px and 96px).'));
                                }
                            })
                            ->dehydratedWhenHidden()
                            ->required(),
                        ToggleButtons::make('logo_plate')
                            ->label(__('Light plate behind logo'))
                            ->helperText(__('Automatic: only in dark mode when there is no dark logo. Applied after saving.'))
                            ->options(LogoPlate::class)
                            ->inline()
                            ->dehydratedWhenHidden()
                            ->required()
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Favicon'))
                    ->schema([
                        // El icono táctil (180×180) no es un campo: se deduce del favicon al guardar.
                        static::secureUpload('favicon', ImageProfile::Favicon)
                            ->label(__('Favicon'))
                            ->helperText(__('Square PNG or WebP, at least 180×180. The plugin generates 32×32 and 180×180. Up to :size KB.', ['size' => $favicon['max_kb'] ?? 1024]))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Top bar'))
                    ->schema([
                        Toggle::make('topbar')
                            ->label(__('Show top bar'))
                            ->helperText(__('With the top bar, the user menu (and the light/dark mode switch) moves up there; without it, it stays at the bottom of the sidebar. Applied after saving.'))
                            ->dehydratedWhenHidden()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected static function secureUpload(string $name, ImageProfile $profile): FileUpload
    {
        $config = $profile->config();

        return FileUpload::make($name)
            ->image()
            ->acceptedFileTypes($config['mime_types'] ?? [])
            ->maxSize($config['max_kb'] ?? 1024)
            ->disk($profile->disk())
            ->directory($profile->directory())
            ->visibility('public')
            ->rules([new ValidStudioImage($profile)])
            ->saveUploadedFileUsing(function (FileUpload $component, TemporaryUploadedFile $file) use ($profile): string {
                $temp = sys_get_temp_dir().'/apariencia-'.Str::random(16);
                copy($file->getRealPath(), $temp);

                try {
                    $result = (new StudioImageProcessor)->process($temp, $profile);
                } catch (InvalidImageException $exception) {
                    throw ValidationException::withMessages([$component->getStatePath() => $exception->getMessage()]);
                } finally {
                    @unlink($temp);
                }

                return is_array($result) ? $result['favicon'] : $result;
            })
            ->dehydratedWhenHidden();
    }

    protected static function profilesTab(): Tab
    {
        return Tab::make(__('Profiles'))
            ->id('perfiles')
            ->icon(Heroicon::Bookmark)
            ->schema([
                Section::make(__('Profiles'))
                    ->description(__('Your saved looks, including both light and dark modes. Apply one, then save when ready.'))
                    ->extraAttributes(['class' => 'fi-studio-profile-section'])
                    ->headerActions([static::saveProfileAction()])
                    ->schema([
                        View::make('apariencia::profiles')
                            ->viewData(fn ($livewire) => [
                                'profiles' => $livewire->getStudioProfiles(),
                                'canDelete' => fn ($profile) => $livewire->canDeleteStudioProfile($profile),
                            ]),
                        Toggle::make('allow_personal')
                            ->label(__('Allow My appearance'))
                            ->helperText(__('Lets each user open "My appearance" and override colors and style for themselves.'))
                            ->dehydratedWhenHidden()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected static function skinOptions(bool $forUser, string $key = 'skin'): array
    {
        $options = static::translatedOptions('skins');

        if (! $forUser) {
            return $options;
        }

        $global = StudioPreferences::make()->globalValue($key) ?? StudioTheme::default($key);

        return array_intersect_key($options, array_flip([...StudioPreferences::allowedSkins(), $global]));
    }

    protected static function resetAppearanceAction(bool $forUser): Action
    {
        return Action::make('resetAppearance')
            ->label(__('Reset to default'))
            ->icon('heroicon-m-arrow-uturn-left')
            ->color('gray')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-arrow-uturn-left')
            ->modalHeading(__('Reset to default'))
            ->modalDescription($forUser
                ? __('Your saved profiles are kept. Nothing changes until you save.')
                : __('Your saved profiles are kept. Nothing changes until you save. When you save, the favicon and background images that no profile uses are deleted.'))
            ->modalSubmitActionLabel(__('Reset to default'))
            ->action(fn ($livewire) => $livewire->resetStudioAppearance());
    }

    protected static function saveAppearanceAction(): Action
    {
        return Action::make('saveAppearance')
            ->label(__('Save changes'))
            ->icon('heroicon-m-check')
            ->color('primary')
            ->action(fn ($livewire) => $livewire->save());
    }

    protected static function saveProfileAction(): Action
    {
        return Action::make('saveStudioProfile')
            ->label(__('Save as profile'))
            ->icon('heroicon-m-bookmark')
            ->color('gray')
            ->schema([
                TextInput::make('name')
                    ->label(__('Profile name'))
                    ->placeholder(__('Night shift'))
                    ->maxLength(config('apariencia.profiles.name_max_length', 40))
                    ->required(),
            ])
            ->modalSubmitActionLabel(__('Save profile'))
            ->action(fn (array $data, $livewire) => $livewire->saveStudioProfile($data['name']));
    }

    public static function editingValue(Get $get, string $key): mixed
    {
        return $get(($get('edit_mode') === 'dark' ? 'dark_' : '').$key);
    }

    protected static function backdropOptions(bool $forUser, string $key): array
    {
        $options = static::translatedOptions('backdrops');
        if ($forUser && StudioPreferences::make()->globalValue($key) !== 'image') {
            unset($options['image']);
        }

        return $options;
    }

    /**
     * @return array<Component>
     */
    protected static function themePair(string $key, \Closure $make, ?\Closure $when = null): array
    {
        return collect([$key, "dark_{$key}"])
            ->map(fn (string $themeKey) => $make($themeKey)->visible(
                fn (Get $get): bool => static::isEditing($get, $themeKey) && (! $when || $when($get)),
            ))
            ->all();
    }

    public static function isEditing(Get $get, string $key): bool
    {
        $mode = ($get('edit_mode') ?? 'light') === 'dark' ? 'dark' : 'light';

        return str_starts_with($key, 'dark_') === ($mode === 'dark');
    }

    protected static function colorRow(string $name, string $label): ColorPicker
    {
        return ColorPicker::make($name)
            ->label($label)
            ->extraInputAttributes(['dir' => 'ltr'])
            ->extraFieldWrapperAttributes(['class' => 'fi-studio-color-row'])
            ->regex(StudioTheme::HEX_PATTERN)
            ->dehydratedWhenHidden()
            ->required();
    }

    protected static function optionalColorRow(string $name, string $label): ColorPicker
    {
        return ColorPicker::make($name)
            ->label($label)
            ->extraInputAttributes(['dir' => 'ltr'])
            ->extraFieldWrapperAttributes(['class' => 'fi-studio-color-row'])
            ->regex(StudioTheme::HEX_PATTERN)
            ->nullable()
            ->dehydratedWhenHidden();
    }

    /**
     * @return array<string, string>
     */
    public static function translatedOptions(string $configList): array
    {
        return collect(config("apariencia.{$configList}", []))
            ->map(fn (array|string $item) => __(is_array($item) ? $item['label'] : $item))
            ->all();
    }

    /**
     * @param  array<int, string>  $shades
     */
    public static function setGrayPalette(Set $set, array $shades, string $prefix = ''): void
    {
        $set($prefix.'gray_palette', $shades);

        foreach ($shades as $shade => $hex) {
            $set("{$prefix}gray_palette.{$shade}", $hex);
        }
    }
}
