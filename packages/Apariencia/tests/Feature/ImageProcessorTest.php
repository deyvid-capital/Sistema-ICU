<?php

namespace CapitalSafi\Apariencia\Tests\Feature;

use CapitalSafi\Apariencia\Support\Images\ImageProfile;
use CapitalSafi\Apariencia\Support\Images\InvalidImageException;
use CapitalSafi\Apariencia\Support\Images\StudioImageProcessor;
use CapitalSafi\Apariencia\Tests\TestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageProcessorTest extends TestCase
{
    protected StudioImageProcessor $processor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->processor = new StudioImageProcessor;
    }

    public function test_valid_png_becomes_webp_without_php_payload(): void
    {
        $path = $this->makePng(200, 100);
        file_put_contents($path, file_get_contents($path)."\n<?php echo 'hack';");

        $stored = $this->processor->process($path, ImageProfile::Logo);

        $this->assertIsString($stored);
        $this->assertStringEndsWith('.webp', $stored);
        $this->assertStringStartsWith('apariencia/marca/logo-', $stored);
        Storage::disk('public')->assertExists($stored);

        $out = Storage::disk('public')->get($stored);
        $this->assertStringNotContainsString('<?php', $out);
        $this->assertTrue(str_starts_with($out, 'RIFF'));
    }

    public function test_text_renamed_as_png_is_rejected(): void
    {
        $path = sys_get_temp_dir().'/fake-'.Str::random(8).'.png';
        file_put_contents($path, 'not an image');

        $this->expectException(InvalidImageException::class);
        $this->processor->process($path, ImageProfile::Logo);
    }

    public function test_svg_content_is_rejected_even_with_png_extension(): void
    {
        $path = sys_get_temp_dir().'/svg-'.Str::random(8).'.png';
        file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->expectException(InvalidImageException::class);
        $this->processor->process($path, ImageProfile::Logo);
    }

    public function test_huge_dimensions_are_rejected_before_loading(): void
    {
        $path = $this->makePngHeaderOnly(10000, 10000);

        try {
            $this->processor->validate($path, ImageProfile::Logo);
            $this->fail('Expected InvalidImageException');
        } catch (InvalidImageException $e) {
            $this->assertTrue(
                str_contains($e->getMessage(), 'megapixel') || str_contains($e->getMessage(), 'dimensions') || str_contains($e->getMessage(), 'dimensiones') || str_contains($e->getMessage(), 'rango'),
                $e->getMessage(),
            );
        } finally {
            @unlink($path);
        }
    }

    public function test_favicon_must_be_square_and_at_least_180px(): void
    {
        $path = $this->makePng(100, 100);

        $this->expectException(InvalidImageException::class);
        $this->processor->process($path, ImageProfile::Favicon);
    }

    public function test_favicon_produces_32_and_180_png_with_safe_names(): void
    {
        $path = $this->makePng(200, 200);
        $originalName = 'Mi Logo Original.png';

        $result = $this->processor->process($path, ImageProfile::Favicon);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('favicon', $result);
        $this->assertArrayHasKey('favicon_touch', $result);
        $this->assertStringNotContainsString($originalName, $result['favicon']);
        $this->assertStringNotContainsString(' ', $result['favicon']);
        $this->assertStringStartsWith('apariencia/marca/', $result['favicon']);
        $this->assertStringStartsWith('apariencia/marca/', $result['favicon_touch']);
        Storage::disk('public')->assertExists($result['favicon']);
        Storage::disk('public')->assertExists($result['favicon_touch']);
    }

    public function test_output_path_stays_inside_configured_directory(): void
    {
        $path = $this->makePng(300, 200);
        $stored = $this->processor->process($path, ImageProfile::Logo);

        $this->assertStringStartsWith('apariencia/marca/', $stored);
        $this->assertStringNotContainsString('..', $stored);
    }

    /**
     * PNG real mínimo con GD.
     */
    protected function makePng(int $width, int $height): string
    {
        $path = sys_get_temp_dir().'/img-'.Str::random(8).'.png';
        $img = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, $width, $height, $white);
        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }

    /**
     * PNG con cabecera IHDR de dimensiones enormes sin píxeles reales (getimagesize lee IHDR).
     */
    protected function makePngHeaderOnly(int $width, int $height): string
    {
        $path = sys_get_temp_dir().'/huge-'.Str::random(8).'.png';
        $ihdr = pack('NN', $width, $height)."\x08\x02\x00\x00\x00";
        $ihdrCrc = pack('N', crc32('IHDR'.$ihdr));
        $data = "\x89PNG\r\n\x1a\n"
            .pack('N', 13).'IHDR'.$ihdr.$ihdrCrc
            .pack('N', 0).'IEND'.pack('N', crc32('IEND'));
        file_put_contents($path, $data);

        return $path;
    }
}
