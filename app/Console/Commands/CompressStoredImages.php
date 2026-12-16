<?php

namespace App\Console\Commands;

use App\Services\ImageFile;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

abstract class CompressStoredImages extends Command
{
    protected function compress(string $model, string $directory, Closure $encode, Closure $matchesDimensions): int
    {
        $apply = $this->option('apply');
        $uploads = realpath(public_path('uploads'));
        $processed = 0;
        $skipped = 0;
        $failed = 0;

        $records = $model::withTrashed()->whereNotNull('image')->where('image', '!=', '')
            ->select('id', 'image')->lazyById(100);

        foreach ($records as $record) {
            $original = ltrim($record->image, '/');

            try {
                $source = realpath(public_path($original));
                if ($source === false || !is_file($source)) {
                    throw new RuntimeException('No image file found at the stored path. Restore or re-upload the original image.');
                }
                if ($uploads === false || !str_starts_with($source, $uploads.DIRECTORY_SEPARATOR)) {
                    throw new RuntimeException('Image is outside the public uploads folder.');
                }

                if (str_starts_with($original, $directory)) {
                    $skipped++;
                    continue;
                }

                $encoded = $encode($source);
                [$width, $height] = getimagesize($source);
                $originalSize = filesize($source);
                if ($matchesDimensions($width, $height) && $encoded->size() >= $originalSize) {
                    $skipped++;
                    continue;
                }

                if ($apply) {
                    $path = ImageFile::store($encoded, $directory);
                    $updated = $model::withTrashed()->whereKey($record->id)
                        ->where('image', $record->image)->update(['image' => $path]);

                    if ($updated === 0) {
                        File::delete(public_path($path));
                        throw new RuntimeException('Image changed during compression; retry to process the current image.');
                    }
                }

                $this->line(sprintf('#%d: %.1f KB → %.1f KB', $record->id, $originalSize / 1024, $encoded->size() / 1024));
                $processed++;
            } catch (Throwable $exception) {
                $this->warn('Image for #'.$record->id.': '.$exception->getMessage());
                $failed++;
            }
        }

        $this->info(($apply ? 'Optimized: ' : 'Would optimize: ').$processed."; skipped: $skipped; failed: $failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
