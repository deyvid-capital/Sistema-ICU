<?php

namespace CapitalSafi\Apariencia\Tests\Feature;

use CapitalSafi\Apariencia\Events\AparienciaActualizada;
use CapitalSafi\Apariencia\Filament\Pages\ManageAppearance;
use CapitalSafi\Apariencia\Models\StudioProfile;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\StudioBrand;
use CapitalSafi\Apariencia\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class StudioBrandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        Storage::fake('public');
        StudioBrand::flush();
    }

    public function test_logo_url_uses_light_as_dark_fallback(): void
    {
        Storage::disk('public')->put('apariencia/marca/logo-claro.webp', 'webp');
        $this->setStudio(['logo_light' => 'apariencia/marca/logo-claro.webp', 'logo_dark' => null]);
        StudioBrand::flush();

        $this->assertStringContainsString('logo-claro.webp', (string) StudioBrand::logoUrl(dark: false));
        $this->assertStringContainsString('logo-claro.webp', (string) StudioBrand::logoUrl(dark: true));
    }

    public function test_panel_shows_uploaded_logo_and_keeps_fallback_without_upload(): void
    {
        $this->actingAs($this->manager(), 'studio');

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertSee('/images/logo-de-respaldo.png', false);

        Storage::disk('public')->put('apariencia/marca/logo-claro.webp', 'webp');
        $this->setStudio(['logo_light' => 'apariencia/marca/logo-claro.webp']);
        StudioBrand::flush();

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertSee('apariencia/marca/logo-claro.webp', false)
            ->assertDontSee('/images/logo-de-respaldo.png', false);
    }

    public function test_reset_and_save_clears_brand_files(): void
    {
        $this->actingAs($this->manager(), 'studio');
        foreach (['logo-l.webp', 'logo-d.webp', 'favicon-32.png', 'favicon-180.png'] as $file) {
            Storage::disk('public')->put('apariencia/marca/'.$file, 'x');
        }
        $this->setStudio([
            'logo_light' => 'apariencia/marca/logo-l.webp',
            'logo_dark' => 'apariencia/marca/logo-d.webp',
            'favicon' => 'apariencia/marca/favicon-32.png',
            'favicon_touch' => 'apariencia/marca/favicon-180.png',
        ]);

        Livewire::test(ManageAppearance::class)
            ->call('resetStudioAppearance')
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertNull($settings->logo_light);
        $this->assertNull($settings->logo_dark);
        $this->assertNull($settings->favicon);
        $this->assertNull($settings->favicon_touch);
        Storage::disk('public')->assertMissing('apariencia/marca/logo-l.webp');
        Storage::disk('public')->assertMissing('apariencia/marca/favicon-32.png');
    }

    public function test_logo_plate_auto_without_dark_logo(): void
    {
        $this->setStudio(['logo_plate' => 'auto', 'logo_dark' => null]);
        StudioBrand::flush();
        $this->assertTrue(StudioBrand::logoPlateActive());

        Storage::disk('public')->put('apariencia/marca/logo-d.webp', 'x');
        $this->setStudio(['logo_plate' => 'auto', 'logo_dark' => 'apariencia/marca/logo-d.webp']);
        StudioBrand::flush();
        $this->assertFalse(StudioBrand::logoPlateActive());
    }

    public function test_invalid_logo_height_is_rejected_on_save(): void
    {
        $this->actingAs($this->manager(), 'studio');

        foreach (['99rem', '0.5em', '999px', '10px', '3vh'] as $height) {
            Livewire::test(ManageAppearance::class)
                ->set('data.studio.logo_height', $height)
                ->call('save')
                ->assertHasFormErrors(['studio.logo_height']);
        }

        foreach (['2.5rem', '3em', '48px'] as $height) {
            Livewire::test(ManageAppearance::class)
                ->set('data.studio.logo_height', $height)
                ->call('save')
                ->assertHasNoFormErrors();

            $this->assertSame($height, app(StudioSettings::class)->refresh()->logo_height);
        }
    }

    public function test_profiles_do_not_store_logos(): void
    {
        $this->actingAs($this->manager(), 'studio');
        Storage::disk('public')->put('apariencia/marca/logo-l.webp', 'x');
        $this->setStudio([
            'logo_light' => 'apariencia/marca/logo-l.webp',
            'topbar' => true,
            'primary' => '#003973',
        ]);

        Livewire::test(ManageAppearance::class)->call('saveStudioProfile', 'Sin marca');

        $data = StudioProfile::where('name', 'Sin marca')->first()->data;
        $this->assertArrayNotHasKey('logo_light', $data);
        $this->assertArrayNotHasKey('favicon', $data);
        $this->assertArrayNotHasKey('logo_plate', $data);
    }

    public function test_saving_dispatches_apariencia_actualizada(): void
    {
        Event::fake([AparienciaActualizada::class]);
        $this->actingAs($this->manager(), 'studio');

        Livewire::test(ManageAppearance::class)
            ->set('data.studio.topbar', true)
            ->call('save')
            ->assertHasNoFormErrors();

        Event::assertDispatched(AparienciaActualizada::class, function (AparienciaActualizada $event): bool {
            return $event->alcance === 'global'
                && $event->accion === 'guardado'
                && array_key_exists('topbar', $event->despues);
        });
    }

    public function test_logo_plate_choice_is_saved_from_the_editor(): void
    {
        $this->actingAs($this->manager(), 'studio');

        foreach (['always', 'never', 'auto'] as $plate) {
            Livewire::test(ManageAppearance::class)
                ->set('data.studio.logo_plate', $plate)
                ->call('save')
                ->assertHasNoFormErrors();

            $this->assertSame($plate, app(StudioSettings::class)->refresh()->logo_plate, "Placa «{$plate}» no se guardó");
        }
    }

    public function test_an_invalid_upload_shows_an_error_and_keeps_the_saved_image(): void
    {
        $this->actingAs($this->manager(), 'studio');
        Storage::disk('public')->put('apariencia/marca/favicon-valido.png', 'png');
        $this->setStudio(['favicon' => 'apariencia/marca/favicon-valido.png']);

        Livewire::test(ManageAppearance::class)
            ->set('data.studio.favicon', [UploadedFile::fake()->image('no-cuadrado.png', 300, 200)])
            ->call('save')
            ->assertHasFormErrors(['studio.favicon']);

        $this->assertSame('apariencia/marca/favicon-valido.png', app(StudioSettings::class)->refresh()->favicon);
        Storage::disk('public')->assertExists('apariencia/marca/favicon-valido.png');
    }

    /**
     * Archivos que hay ahora en la carpeta de marca.
     *
     * @return list<string>
     */
    protected function brandFiles(): array
    {
        return Storage::disk('public')->files('apariencia/marca');
    }

    public function test_uploading_a_favicon_saves_both_sizes_and_the_touch_icon_link(): void
    {
        $this->actingAs($this->manager(), 'studio');

        Livewire::test(ManageAppearance::class)
            ->set('data.studio.favicon', [UploadedFile::fake()->image('icono.png', 512, 512)])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();

        $this->assertMatchesRegularExpression('#^apariencia/marca/favicon-[0-9A-Z]{26}\.png$#', (string) $settings->favicon);
        $this->assertSame(str_replace('/favicon-', '/favicon-touch-', $settings->favicon), $settings->favicon_touch);
        $this->assertSame([32, 32], array_slice(getimagesizefromstring(Storage::disk('public')->get($settings->favicon)), 0, 2));
        $this->assertSame([180, 180], array_slice(getimagesizefromstring(Storage::disk('public')->get($settings->favicon_touch)), 0, 2));
        $this->assertLessThan(5 * 1024, Storage::disk('public')->size($settings->favicon_touch), 'El icono táctil debe salir comprimido');
        $this->assertCount(2, $this->brandFiles());

        $this->get(ManageAppearance::getUrl())
            ->assertSee('rel="apple-touch-icon" href="'.Storage::disk('public')->url($settings->favicon_touch).'"', false);
    }

    public function test_replacing_and_removing_brand_images_leaves_no_files_behind(): void
    {
        $this->actingAs($this->manager(), 'studio');

        // Como en el navegador: primero se quita el archivo actual (la X de
        // FilePond) y después se añade el nuevo.
        $upload = function (array $files): void {
            $page = Livewire::test(ManageAppearance::class);

            foreach (['logo_light', 'logo_dark', 'favicon'] as $field) {
                $page->set("data.studio.{$field}", null);

                if (isset($files[$field])) {
                    $page->set("data.studio.{$field}", $files[$field]);
                }
            }

            $page->call('save')->assertHasNoFormErrors();
        };

        $upload([
            'logo_light' => [UploadedFile::fake()->image('claro.png', 600, 200)],
            'logo_dark' => [UploadedFile::fake()->image('oscuro.png', 600, 200)],
            'favicon' => [UploadedFile::fake()->image('icono.png', 256, 256)],
        ]);
        $first = app(StudioSettings::class)->refresh()->toArray();
        $this->assertCount(4, $this->brandFiles());

        // Reemplazar los tres: quedan solo los nuevos (4 archivos, ninguno viejo).
        $upload([
            'logo_light' => [UploadedFile::fake()->image('claro2.png', 600, 200)],
            'logo_dark' => [UploadedFile::fake()->image('oscuro2.png', 600, 200)],
            'favicon' => [UploadedFile::fake()->image('icono2.png', 256, 256)],
        ]);
        $second = app(StudioSettings::class)->refresh()->toArray();
        $this->assertCount(4, $this->brandFiles());

        foreach (['logo_light', 'logo_dark', 'favicon', 'favicon_touch'] as $key) {
            $this->assertNotSame($first[$key], $second[$key]);
            Storage::disk('public')->assertMissing($first[$key]);
            Storage::disk('public')->assertExists($second[$key]);
        }

        // Dejarlos vacíos y guardar: se borran todos.
        $upload([]);
        $third = app(StudioSettings::class)->refresh();

        $this->assertNull($third->logo_light);
        $this->assertNull($third->logo_dark);
        $this->assertNull($third->favicon);
        $this->assertNull($third->favicon_touch);
        $this->assertSame([], $this->brandFiles());
    }

    public function test_a_damaged_image_is_rejected_with_a_field_error(): void
    {
        $this->actingAs($this->manager(), 'studio');

        // Cabecera PNG y dimensiones válidas, pero datos de imagen truncados.
        ob_start();
        imagepng(imagecreatetruecolor(400, 200));
        $png = (string) ob_get_clean();
        $broken = UploadedFile::fake()->createWithContent('roto.png', substr($png, 0, 60));

        Livewire::test(ManageAppearance::class)
            ->set('data.studio.logo_light', [$broken])
            ->call('save')
            ->assertHasFormErrors(['studio.logo_light']);

        $this->assertNull(app(StudioSettings::class)->refresh()->logo_light);
        $this->assertSame([], $this->brandFiles());
    }

    public function test_reset_dispatches_only_when_saved_and_as_restablecido(): void
    {
        Event::fake([AparienciaActualizada::class]);
        $this->actingAs($this->manager(), 'studio');

        $page = Livewire::test(ManageAppearance::class)->call('resetStudioAppearance');

        Event::assertNotDispatched(AparienciaActualizada::class);

        $page->call('save')->assertHasNoFormErrors();

        Event::assertDispatchedTimes(AparienciaActualizada::class, 1);
        Event::assertDispatched(AparienciaActualizada::class, fn (AparienciaActualizada $event): bool => $event->accion === 'restablecido');

        // El guardado siguiente ya es uno normal.
        $page->set('data.studio.topbar', true)->call('save');

        Event::assertDispatched(AparienciaActualizada::class, fn (AparienciaActualizada $event): bool => $event->accion === 'guardado');
    }
}
