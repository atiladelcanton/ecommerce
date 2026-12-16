<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Storefront\Asset;
use App\Support\Storefront\ProductImageFraming;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ProductImageFramingTest extends TestCase
{
    public function test_trims_white_margins_around_product_content(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required.');
        }

        Storage::fake('public');
        $this->putPng('products/framed.png', 400, 400, 150, 140, 100, 120);

        $framing = ProductImageFraming::forPath('products/framed.png');

        $this->assertNotNull($framing);
        $this->assertSame('product-image-framed', $framing['class']);
        $this->assertStringContainsString('--product-image-clip: inset(', $framing['style']);
        $this->assertStringContainsString('--product-image-aspect: 1.000000', $framing['style']);
        $this->assertStringContainsString('--product-image-width-fill:', $framing['style']);
    }

    public function test_keeps_full_frame_and_missing_images_without_crop(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required.');
        }

        Storage::fake('public');
        $this->putPng('products/full.png', 400, 300, 0, 0, 400, 300);

        $this->assertNull(ProductImageFraming::forPath('products/full.png'));
        $this->assertNull(ProductImageFraming::forPath('products/missing.png'));
    }

    public function test_versioned_asset_appends_file_hash(): void
    {
        $url = Asset::versioned('css/storefront/templates/warehouse.css');

        $this->assertStringContainsString('css/storefront/templates/warehouse.css?v=', $url);
        $this->assertMatchesRegularExpression('/\?v=[a-f0-9]{12}$/', $url);
    }

    private function putPng(string $path, int $width, int $height, int $x, int $y, int $rectWidth, int $rectHeight): void
    {
        $image = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $white);
        $ink = imagecolorallocate($image, 30, 60, 120);
        imagefilledrectangle($image, $x, $y, $x + $rectWidth - 1, $y + $rectHeight - 1, $ink);

        ob_start();
        imagepng($image);
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        Storage::disk('public')->put($path, $contents);
    }
}
