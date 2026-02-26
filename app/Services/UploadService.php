<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class UploadService
{
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    public function uploadMany(array $files, int $maxFiles = 10): array
    {
        if (!isset($files['name']) || !is_array($files['name'])) {
            throw new RuntimeException('No files provided');
        }

        $count = count($files['name']);
        if ($count === 0 || $count > $maxFiles) {
            throw new RuntimeException('You can upload between 1 and 10 files');
        }

        $uploaded = [];
        for ($i = 0; $i < $count; $i++) {
            $error = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_OK) {
                throw new RuntimeException('File upload failed at index: ' . $i);
            }

            $tmpName = (string) ($files['tmp_name'][$i] ?? '');
            $mime = (string) mime_content_type($tmpName);
            if (!in_array($mime, self::ALLOWED_MIME, true)) {
                throw new RuntimeException('Invalid MIME type at index: ' . $i);
            }

            $storedPath = $this->storeAsWebp($tmpName);
            $uploaded[] = $storedPath;
        }

        return $uploaded;
    }

    private function storeAsWebp(string $tmpFile): string
    {
        $directory = dirname(__DIR__, 2) . '/storage/uploads';
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $targetName = uniqid('img_', true) . '.webp';
        $targetPath = $directory . '/' . $targetName;

        if (extension_loaded('imagick')) {
            $imagick = new \Imagick($tmpFile);
            $imagick->setImageFormat('webp');
            $imagick->setImageCompressionQuality(82);
            $this->applyWatermark($imagick);
            $imagick->writeImage($targetPath);
            $imagick->clear();
            $imagick->destroy();
        } else {
            if (is_uploaded_file($tmpFile)) {
                if (!move_uploaded_file($tmpFile, $targetPath)) {
                    throw new RuntimeException('Failed to store uploaded file');
                }
            } elseif (!copy($tmpFile, $targetPath)) {
                throw new RuntimeException('Failed to store uploaded file');
            }
        }

        return '/storage/uploads/' . $targetName;
    }

    private function applyWatermark(\Imagick $imagick): void
    {
        $draw = new \ImagickDraw();
        $draw->setFillColor('rgba(255,255,255,0.35)');
        $draw->setFontSize(20);

        $imagick->annotateImage($draw, 20, 35, 0, 'AI Social SaaS');
    }
}
