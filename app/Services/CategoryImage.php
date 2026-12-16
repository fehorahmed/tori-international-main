<?php

namespace App\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncodedImageInterface;

class CategoryImage
{
    public const MAX_DIMENSION = 500;
    public const DIRECTORY = 'uploads/product_category/image/optimized/';

    public function encode(string $source): EncodedImageInterface
    {
        return ImageManager::gd()->read($source)
            ->scaleDown(width: self::MAX_DIMENSION, height: self::MAX_DIMENSION)
            ->toWebp(65);
    }

    public function store(EncodedImageInterface $image): string
    {
        return ImageFile::store($image, self::DIRECTORY);
    }
}
