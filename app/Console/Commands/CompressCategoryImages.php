<?php

namespace App\Console\Commands;

use App\Models\Settings\Category;
use App\Services\CategoryImage;

class CompressCategoryImages extends CompressStoredImages
{
    protected $signature = 'categories:compress-images {--apply : Save optimized copies and update category image paths}';

    protected $description = 'Preview or apply WebP compression to existing category images';

    public function handle(CategoryImage $images): int
    {
        return $this->compress(
            Category::class,
            CategoryImage::DIRECTORY,
            $images->encode(...),
            fn (int $width, int $height) => max($width, $height) <= CategoryImage::MAX_DIMENSION,
        );
    }
}
