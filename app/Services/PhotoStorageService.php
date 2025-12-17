<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for PhotoStorageService.
 */
namespace App\Services;

class PhotoStorageService
{
    private const MAX_FILE_SIZE = 12582912; // 12MB
    private const OPTIMIZED_MAX_WIDTH = 1600;
    private const OPTIMIZED_MAX_HEIGHT = 1200;
    private const THUMB_MAX_WIDTH = 480;
    private const THUMB_MAX_HEIGHT = 360;

    /**
     * @var string[]
     */
    private array $allowedMime = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
    ];

    public function storeUploadedFile(array $file): array
    {
        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            throw new \RuntimeException('The GD extension is required to process photos.');
        }

        $this->validateUploadArray($file);

        $tmpName = $file['tmp_name'];
        if (!is_string($tmpName) || $tmpName === '') {
            throw new \RuntimeException('Invalid upload payload.');
        }

        $mime = $this->detectMime($tmpName);
        if (!$mime || !in_array($mime, $this->allowedMime, true)) {
            throw new \RuntimeException('Unsupported photo type.');
        }

        $extension = $this->resolveExtension($file['name'] ?? '', $mime);
        $originalFilename = $this->sanitizeOriginalName($file['name'] ?? ('photo.' . $extension), $extension);
        $baseName = str_replace('.', '', uniqid('photo_', true));

        $paths = $this->targetPaths($baseName, $extension);
        $this->ensureDirectories([$paths['original_fs_dir'], $paths['optimized_fs_dir'], $paths['thumb_fs_dir']]);

        if (!move_uploaded_file($tmpName, $paths['original_fs'])) {
            throw new \RuntimeException('Unable to save uploaded photo.');
        }

        $fileSize = @filesize($paths['original_fs']) ?: null;
        $image = $this->createImageResource($paths['original_fs'], $mime);
        if (!$image instanceof \GdImage) {
            @unlink($paths['original_fs']);
            throw new \RuntimeException('Unable to process the uploaded image.');
        }

        $optimized = $this->resizeResource($image, self::OPTIMIZED_MAX_WIDTH, self::OPTIMIZED_MAX_HEIGHT);
        $thumbnail = $this->resizeResource($image, self::THUMB_MAX_WIDTH, self::THUMB_MAX_HEIGHT);

        [$optimizedWidth, $optimizedHeight] = $this->saveAsJpeg($optimized, $paths['optimized_fs']);
        [$thumbWidth, $thumbHeight] = $this->saveAsJpeg($thumbnail, $paths['thumb_fs'], 78);

        imagedestroy($image);
        imagedestroy($optimized);
        imagedestroy($thumbnail);

        return [
            'original_filename' => $originalFilename,
            'original_path' => $paths['original_rel'],
            'optimized_path' => $paths['optimized_rel'],
            'thumbnail_path' => $paths['thumb_rel'],
            'file_size' => $fileSize,
            'optimized_width' => $optimizedWidth,
            'optimized_height' => $optimizedHeight,
            'thumbnail_width' => $thumbWidth,
            'thumbnail_height' => $thumbHeight,
        ];
    }

    public function deleteAssets(?array $photoRow): void
    {
        if (!$photoRow) {
            return;
        }

        $paths = [
            $photoRow['original_path'] ?? null,
            $photoRow['optimized_path'] ?? null,
            $photoRow['thumbnail_path'] ?? null,
        ];

        foreach ($paths as $relative) {
            $this->deleteFile($relative);
        }
    }

    private function deleteFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $relativePath = ltrim($relativePath, '/');
        $absolutePath = base_path('public' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));
        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }

    private function validateUploadArray(array $file): void
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Please choose a photo to upload.');
        }
        $size = $file['size'] ?? null;
        if ($size !== null && (int)$size > self::MAX_FILE_SIZE) {
            throw new \RuntimeException('Uploaded photos must be smaller than 12MB.');
        }
    }

    private function detectMime(string $path): ?string
    {
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $path) ?: null;
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return $mime;
                }
            }
        }

        return null;
    }

    private function resolveExtension(string $originalName, string $mime): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== '') {
            return preg_replace('/[^a-z0-9]/', '', $extension);
        }

        return match ($mime) {
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/bmp' => 'bmp',
            default => 'jpg',
        };
    }

    private function sanitizeOriginalName(string $name, string $extension): string
    {
        $name = preg_replace('/\s+/', '-', strtolower($name));
        $name = preg_replace('/[^a-z0-9\-_\.]/', '', $name);
        if ($name === '' || stripos($name, '.' . $extension) === false) {
            $name = 'photo-' . date('Ymd-His') . '.' . $extension;
        }
        return $name;
    }

    private function targetPaths(string $baseName, string $extension): array
    {
        $originalRel = '/uploads/photos/originals/' . $baseName . '.' . $extension;
        $optimizedRel = '/uploads/photos/optimized/' . $baseName . '.jpg';
        $thumbRel = '/uploads/photos/thumbnails/' . $baseName . '.jpg';

        return [
            'original_rel' => $originalRel,
            'optimized_rel' => $optimizedRel,
            'thumb_rel' => $thumbRel,
            'original_fs' => base_path('public' . $originalRel),
            'optimized_fs' => base_path('public' . $optimizedRel),
            'thumb_fs' => base_path('public' . $thumbRel),
            'original_fs_dir' => dirname(base_path('public' . $originalRel)),
            'optimized_fs_dir' => dirname(base_path('public' . $optimizedRel)),
            'thumb_fs_dir' => dirname(base_path('public' . $thumbRel)),
        ];
    }

    /**
     * @param string[] $paths
     */
    private function ensureDirectories(array $paths): void
    {
        foreach ($paths as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    private function createImageResource(string $path, string $mime): ?\GdImage
    {
        $resource = match ($mime) {
            'image/png' => @imagecreatefrompng($path),
            'image/gif' => @imagecreatefromgif($path),
            'image/webp' => function_exists('imagecreatefromwebp')
                ? @imagecreatefromwebp($path)
                : @imagecreatefromstring((string)file_get_contents($path)),
            'image/bmp' => function_exists('imagecreatefrombmp')
                ? @imagecreatefrombmp($path)
                : @imagecreatefromstring((string)file_get_contents($path)),
            default => @imagecreatefromjpeg($path),
        };

        if (!$resource instanceof \GdImage) {
            return null;
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($resource);
        }

        return $resource;
    }

    private function resizeResource(\GdImage $source, int $maxWidth, int $maxHeight): \GdImage
    {
        $width = max(1, imagesx($source));
        $height = max(1, imagesy($source));

        $ratio = min($maxWidth / $width, $maxHeight / $height, 1);
        $targetWidth = (int)max(1, round($width * $ratio));
        $targetHeight = (int)max(1, round($height * $ratio));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 0);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height
        );

        return $canvas;
    }

    private function saveAsJpeg(\GdImage $image, string $path, int $quality = 85): array
    {
        $width = max(1, imagesx($image));
        $height = max(1, imagesy($image));

        $canvas = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

        if (!imagejpeg($canvas, $path, $quality)) {
            imagedestroy($canvas);
            throw new \RuntimeException('Unable to write processed photo to disk.');
        }
        imagedestroy($canvas);

        return [$width, $height];
    }
}
