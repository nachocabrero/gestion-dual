<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Servicio compartido para almacenar documentos (PDF o imágenes redimensionadas/optimizadas).
 */
class DocumentUploadService
{
    /**
     * Almacena un único documento (PDF directo o imagen optimizada) y elimina el anterior si se proporciona.
     */
    public function storeSingleDocument(
        UploadedFile $file,
        string $directory,
        string $prefix = 'doc_',
        ?string $previousPath = null
    ): string {
        if ($previousPath) {
            Storage::disk('public')->delete($previousPath);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
            return $this->optimizeAndStoreDocumentImage($file, $directory, $prefix);
        }

        return $file->store($directory, 'public');
    }

    /**
     * Redimensiona y optimiza una imagen de documento antes de guardarla en el disco público.
     */
    public function optimizeAndStoreDocumentImage(
        UploadedFile $file,
        string $directory,
        string $prefix = 'doc_'
    ): string {
        try {
            $tempPath = $file->getRealPath();
            $imgInfo = @getimagesize($tempPath);
            if (! $imgInfo) {
                return $file->store($directory, 'public');
            }

            $width = $imgInfo[0];
            $height = $imgInfo[1];
            $mime = $imgInfo['mime'] ?? '';
            $extension = strtolower($file->getClientOriginalExtension());

            @ini_set('memory_limit', '256M');

            $src = null;
            if (($mime === 'image/jpeg' || in_array($extension, ['jpg', 'jpeg'])) && function_exists('imagecreatefromjpeg')) {
                $src = @imagecreatefromjpeg($tempPath);
            } elseif (($mime === 'image/png' || $extension === 'png') && function_exists('imagecreatefrompng')) {
                $src = @imagecreatefrompng($tempPath);
            } elseif (($mime === 'image/webp' || $extension === 'webp') && function_exists('imagecreatefromwebp')) {
                $src = @imagecreatefromwebp($tempPath);
            }

            if (! $src) {
                return $file->store($directory, 'public');
            }

            $maxDim = 1920;
            if ($width > $maxDim || $height > $maxDim) {
                if ($width > $height) {
                    $newWidth = $maxDim;
                    $newHeight = (int) ($height * ($maxDim / $width));
                } else {
                    $newHeight = $maxDim;
                    $newWidth = (int) ($width * ($maxDim / $height));
                }

                $dst = imagecreatetruecolor($newWidth, $newHeight);
                if (in_array($extension, ['png', 'webp']) || in_array($mime, ['image/png', 'image/webp'])) {
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($src);
                $src = $dst;
            }

            ob_start();
            if (function_exists('imagewebp')) {
                imagewebp($src, null, 85);
                $imageData = ob_get_clean();
                imagedestroy($src);
                $fileName = uniqid($prefix) . '.webp';
            } elseif (function_exists('imagejpeg')) {
                imagejpeg($src, null, 85);
                $imageData = ob_get_clean();
                imagedestroy($src);
                $fileName = uniqid($prefix) . '.jpg';
            } else {
                ob_end_clean();
                imagedestroy($src);
                return $file->store($directory, 'public');
            }

            if (! $imageData) {
                return $file->store($directory, 'public');
            }

            $path = trim($directory, '/') . '/' . $fileName;
            Storage::disk('public')->put($path, $imageData);

            return $path;
        } catch (\Throwable $e) {
            Log::warning('Error al optimizar documento imagen, guardando archivo original: ' . $e->getMessage());
            return $file->store($directory, 'public');
        }
    }
}
