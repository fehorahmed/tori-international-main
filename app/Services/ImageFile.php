<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncodedImageInterface;
use RuntimeException;

class ImageFile
{
    public static function squareWebp(string $source, int $size): EncodedImageInterface
    {
        return ImageManager::gd()->read($source)->pad($size, $size, '00000000')->toWebp(80);
    }

    public static function store(EncodedImageInterface $image, string $directory): string
    {
        File::ensureDirectoryExists(public_path($directory));
        $path = rtrim($directory, '/').'/'.Str::uuid().'.webp';
        $bytes = $image->toString();

        if ($bytes === '' || File::put(public_path($path), $bytes) !== strlen($bytes)) {
            File::delete(public_path($path));
            throw new RuntimeException('Could not save the compressed image.');
        }

        return $path;
    }
}
