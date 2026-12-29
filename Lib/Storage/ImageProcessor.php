<?php

declare(strict_types=1);

namespace Lib\Storage;

use InvalidArgumentException;
use RuntimeException;

final class ImageProcessor
{
    private const MAX_BYTES = 5242880;
    private const MAX_PIXELS = 12000000;
    private const MAX_EDGE = 512;

    public function normalizeAvatar(array $upload): array
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException($this->uploadError((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        $source = (string) ($upload['tmp_name'] ?? '');
        $size = (int) ($upload['size'] ?? 0);
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('La imagen debe pesar como máximo 5 MB.');
        }
        if (!is_uploaded_file($source)) {
            throw new InvalidArgumentException('No se recibió una imagen válida.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($source);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidArgumentException('Usa una imagen JPEG, PNG o WebP.');
        }

        $imageInfo = @getimagesize($source);
        if ($imageInfo === false || $imageInfo[0] < 1 || $imageInfo[1] < 1
            || $imageInfo[0] * $imageInfo[1] > self::MAX_PIXELS) {
            throw new InvalidArgumentException('La imagen tiene dimensiones no válidas o demasiado grandes.');
        }
        if (($imageInfo['mime'] ?? null) !== $mime) {
            throw new InvalidArgumentException('El contenido de la imagen no coincide con su formato.');
        }
        if ($mime === 'image/webp') {
            return ['path' => $this->sanitizeWebp($source), 'extension' => 'webp'];
        }
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            $target = tempnam(sys_get_temp_dir(), 'avatar_');
            if ($target === false || !@copy($source, $target)) {
                if ($target !== false) {
                    @unlink($target);
                }
                throw new RuntimeException('No se pudo preparar la imagen sin GD.');
            }

            return ['path' => $target, 'extension' => $mime === 'image/png' ? 'png' : 'jpg'];
        }

        $contents = file_get_contents($source);
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        if ($image === false) {
            throw new InvalidArgumentException('No se pudo procesar la imagen.');
        }

        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $scale = min(1, self::MAX_EDGE / max($sourceWidth, $sourceHeight));
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $avatar = imagecreatetruecolor($width, $height);
        if ($avatar === false) {
            imagedestroy($image);
            throw new RuntimeException('No se pudo preparar la imagen.');
        }
        imagealphablending($avatar, false);
        imagesavealpha($avatar, true);
        $transparent = imagecolorallocatealpha($avatar, 0, 0, 0, 127);
        imagefill($avatar, 0, 0, $transparent);
        imagecopyresampled($avatar, $image, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        $target = tempnam(sys_get_temp_dir(), 'avatar_');
        $saved = false;
        if ($target !== false) {
            $saved = $mime === 'image/png'
                ? imagepng($avatar, $target, 6)
                : imagejpeg($avatar, $target, 86);
        }
        if ($target === false || !$saved) {
            if ($target !== false) {
                @unlink($target);
            }
            imagedestroy($avatar);
            imagedestroy($image);
            throw new RuntimeException('No se pudo preparar la imagen.');
        }

        imagedestroy($avatar);
        imagedestroy($image);
        return ['path' => $target, 'extension' => $mime === 'image/png' ? 'png' : 'jpg'];
    }

    private function sanitizeWebp(string $source): string
    {
        $contents = file_get_contents($source);
        if ($contents === false || strlen($contents) < 20 || substr($contents, 0, 4) !== 'RIFF'
            || substr($contents, 8, 4) !== 'WEBP') {
            throw new InvalidArgumentException('El archivo WebP no es válido.');
        }

        $declaredSize = unpack('Vsize', substr($contents, 4, 4))['size'] ?? -1;
        if ($declaredSize !== strlen($contents) - 8) {
            throw new InvalidArgumentException('El archivo WebP está incompleto o dañado.');
        }

        $offset = 12;
        $chunks = [];
        $imageChunks = 0;
        $extendedHeader = false;
        $hasMetadata = false;
        while ($offset < strlen($contents)) {
            if (strlen($contents) - $offset < 8) {
                throw new InvalidArgumentException('El archivo WebP está dañado.');
            }
            $type = substr($contents, $offset, 4);
            $chunkSize = unpack('Vsize', substr($contents, $offset + 4, 4))['size'] ?? -1;
            $dataStart = $offset + 8;
            $nextOffset = $dataStart + $chunkSize + ($chunkSize % 2);
            if ($chunkSize < 0 || $nextOffset > strlen($contents)) {
                throw new InvalidArgumentException('El archivo WebP contiene datos incompletos.');
            }

            $chunkData = substr($contents, $dataStart, $chunkSize);
            $padding = $chunkSize % 2 ? substr($contents, $dataStart + $chunkSize, 1) : '';
            if ($type === 'EXIF' || $type === 'XMP ') {
                $hasMetadata = true;
            } elseif (!in_array($type, ['VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ICCP'], true)) {
                throw new InvalidArgumentException('El archivo WebP usa un formato no compatible.');
            } else {
                if ($type === 'VP8X') {
                    if ($offset !== 12 || $chunkSize !== 10 || $extendedHeader) {
                        throw new InvalidArgumentException('El archivo WebP extendido no es válido.');
                    }
                    $extendedHeader = true;
                    $chunkData[0] = chr(ord($chunkData[0]) & ~0x0C);
                } elseif ($type === 'VP8 ') {
                    if ($chunkSize < 10 || substr($chunkData, 3, 3) !== "\x9d\x01\x2a") {
                        throw new InvalidArgumentException('El contenido WebP no es válido.');
                    }
                    $imageChunks++;
                } elseif ($type === 'VP8L') {
                    if ($chunkSize < 5 || ord($chunkData[0]) !== 0x2f) {
                        throw new InvalidArgumentException('El contenido WebP no es válido.');
                    }
                    $imageChunks++;
                } elseif ($type === 'ALPH' && !$extendedHeader) {
                    throw new InvalidArgumentException('El contenido WebP no es válido.');
                }

                $chunks[] = $type . pack('V', $chunkSize) . $chunkData . $padding;
            }
            $offset = $nextOffset;
        }

        if ($offset !== strlen($contents) || $imageChunks !== 1 || ($hasMetadata && !$extendedHeader)) {
            throw new InvalidArgumentException('El archivo WebP no contiene una imagen estática válida.');
        }

        $body = 'WEBP' . implode('', $chunks);
        $sanitized = 'RIFF' . pack('V', strlen($body)) . $body;
        $target = tempnam(sys_get_temp_dir(), 'avatar_');
        if ($target === false || file_put_contents($target, $sanitized, LOCK_EX) !== strlen($sanitized)) {
            if ($target !== false) {
                @unlink($target);
            }
            throw new RuntimeException('No se pudo preparar la imagen WebP.');
        }

        return $target;
    }

    private function uploadError(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen debe pesar como máximo 5 MB.',
            UPLOAD_ERR_PARTIAL => 'La imagen se recibió incompleta. Inténtalo de nuevo.',
            default => 'No se recibió una imagen válida.',
        };
    }
}