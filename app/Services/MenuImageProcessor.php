<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MenuImageProcessor
{
    private const MAX_DIMENSION = 1600;

    private const MAX_SOURCE_DIMENSION = 6000;

    private const MAX_SOURCE_PIXELS = 25000000;

    private const QUALITY = 82;

    public function store(UploadedFile $upload): string
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            throw ValidationException::withMessages([
                'image' => 'Enable PHP GD with WebP support to upload menu photos.',
            ]);
        }

        $directory = public_path('uploads/menu');
        File::ensureDirectoryExists($directory);

        $metadata = @getimagesize($upload->getRealPath());

        if (
            $metadata === false ||
            $metadata[0] > self::MAX_SOURCE_DIMENSION ||
            $metadata[1] > self::MAX_SOURCE_DIMENSION ||
            $metadata[0] * $metadata[1] > self::MAX_SOURCE_PIXELS
        ) {
            throw ValidationException::withMessages([
                'image' => 'The image dimensions exceed the 6000px or 25-megapixel limit.',
            ]);
        }

        $source = imagecreatefromstring($upload->get());

        if ($source === false) {
            throw ValidationException::withMessages([
                'image' => 'The uploaded image could not be decoded.',
            ]);
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(
            1,
            self::MAX_DIMENSION / max($sourceWidth, $sourceHeight)
        );
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $compressed = imagecreatetruecolor($width, $height);

        if ($compressed === false) {
            imagedestroy($source);

            throw ValidationException::withMessages([
                'image' => 'The server could not allocate memory to process this image.',
            ]);
        }

        imagealphablending($compressed, false);
        imagesavealpha($compressed, true);
        $transparent = imagecolorallocatealpha($compressed, 0, 0, 0, 127);
        imagefilledrectangle($compressed, 0, 0, $width, $height, $transparent);

        if (! imagecopyresampled(
            $compressed,
            $source,
            0,
            0,
            0,
            0,
            $width,
            $height,
            $sourceWidth,
            $sourceHeight
        )) {
            imagedestroy($source);
            imagedestroy($compressed);

            throw ValidationException::withMessages([
                'image' => 'The uploaded image could not be resized.',
            ]);
        }

        $filename = Str::uuid()->toString().'.webp';
        $path = $directory.DIRECTORY_SEPARATOR.$filename;

        try {
            if (! imagewebp($compressed, $path, self::QUALITY)) {
                throw ValidationException::withMessages([
                    'image' => 'The uploaded image could not be compressed to WebP.',
                ]);
            }
        } catch (Throwable $exception) {
            if (File::exists($path) && ! File::delete($path)) {
                throw new \RuntimeException(
                    "Could not remove incomplete menu image: {$path}",
                    previous: $exception
                );
            }

            throw $exception;
        } finally {
            imagedestroy($source);
            imagedestroy($compressed);
        }

        return $filename;
    }

    public function delete(string $filename): void
    {
        if (basename($filename) !== $filename) {
            return;
        }

        $path = public_path('uploads/menu/'.$filename);

        if (File::exists($path) && ! File::delete($path)) {
            throw new \RuntimeException("Could not remove temporary menu image: {$path}");
        }
    }
}
