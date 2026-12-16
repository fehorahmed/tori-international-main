<?php

namespace App\Console\Commands;

use App\Models\Settings\Product;
use App\Services\ImageFile;

class CompressProductImages extends CompressStoredImages
{
    protected $signature = 'products:compress-images {--apply : Save optimized copies and update product image paths}';

    protected $description = 'Preview or apply 1024 × 1024 WebP compression to existing main product images';

    public function handle(): int
    {
        return $this->compress(
            Product::class,
            'uploads/'.Product::IMAGE_UPLOAD_PATH.'/',
            fn (string $source) => ImageFile::squareWebp($source, Product::IMAGE_SIZE),
            fn (int $width, int $height) => $width === Product::IMAGE_SIZE && $height === Product::IMAGE_SIZE,
        );
    }
}
