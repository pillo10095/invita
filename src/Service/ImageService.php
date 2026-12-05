<?php

/**
 * Image Service - GD image processing for uploads
 */

declare(strict_types=1);

namespace Invita\Service;

class ImageService
{
    private const MAX_WIDTH = 1920;
    private const MAX_HEIGHT = 1080;
    private const QUALITY = 85;
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Procesar imagen subida: redimensionar, convertir a WebP, guardar
     */
    public function processUpload(array $file, string $eventoId): array
    {
        // Validar archivo
        $validation = $this->validateFile($file);
        if (!$validation['valid']) {
            return ['success' => false, 'error' => $validation['error']];
        }

        // Crear directorio del evento
        $uploadDir = $this->getEventUploadDir($eventoId);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generar nombre único
        $extension = $validation['extension'];
        $filename = bin2hex(random_bytes(8)) . '.' . $extension;
        $filepath = $uploadDir . '/' . $filename;

        // Procesar imagen con GD
        $result = $this->resizeAndConvert($file['tmp_name'], $filepath, $extension);
        
        if (!$result['success']) {
            return $result;
        }

        // Obtener dimensiones finales
        $info = getimagesize($filepath);
        
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $filepath,
            'url' => '/uploads/eventos/' . $eventoId . '/' . $filename,
            'width' => $info[0] ?? 0,
            'height' => $info[1] ?? 0,
            'size' => filesize($filepath),
            'mime' => $validation['mime']
        ];
    }

    /**
     * Validar archivo subido
     */
    private function validateFile(array $file): array
    {
        // Verificar error de upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por PHP',
                UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario',
                UPLOAD_ERR_PARTIAL => 'La subida fue parcial',
                UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
                UPLOAD_ERR_NO_TMP_DIR => 'Falta directorio temporal',
                UPLOAD_ERR_CANT_WRITE => 'Error escribiendo en disco',
                UPLOAD_ERR_EXTENSION => 'Subida detenida por extensión',
            ];
            return ['valid' => false, 'error' => $errors[$file['error']] ?? 'Error desconocido'];
        }

        // Verificar tamaño (max 10MB)
        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            return ['valid' => false, 'error' => 'El archivo excede 10MB'];
        }

        // Verificar MIME type real (no confiar en $_FILES['type'])
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return ['valid' => false, 'error' => 'Tipo de archivo no permitido. Use JPG, PNG o WebP'];
        }

        // Verificar que sea una imagen válida
        $info = getimagesize($file['tmp_name']);
        if ($info === false) {
            return ['valid' => false, 'error' => 'El archivo no es una imagen válida'];
        }

        return [
            'valid' => true,
            'mime' => $mime,
            'extension' => self::ALLOWED_MIMES[$mime],
            'width' => $info[0],
            'height' => $info[1]
        ];
    }

    /**
     * Redimensionar y convertir a WebP
     */
    private function resizeAndConvert(string $sourcePath, string $destPath, string $extension): array
    {
        // Crear imagen desde archivo según tipo
        $source = null;
        $orientation = 1;
        
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                $source = @imagecreatefromjpeg($sourcePath);
                // Leer orientación EXIF para JPEG
                if ($source && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($sourcePath);
                    if ($exif && isset($exif['Orientation'])) {
                        $orientation = (int)$exif['Orientation'];
                    }
                }
                break;
            case 'png':
                $source = @imagecreatefrompng($sourcePath);
                break;
            case 'webp':
                $source = @imagecreatefromwebp($sourcePath);
                break;
            default:
                return ['success' => false, 'error' => 'Formato no soportado'];
        }

        if (!$source) {
            return ['success' => false, 'error' => 'No se pudo leer la imagen'];
        }

        // Corregir orientación EXIF para JPEG
        if (($extension === 'jpg' || $extension === 'jpeg') && $orientation > 1) {
            $source = $this->fixOrientation($source, $orientation);
        }

        // Obtener dimensiones originales
        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);

        // Calcular nuevas dimensiones manteniendo aspect ratio
        $newWidth = $srcWidth;
        $newHeight = $srcHeight;

        if ($newWidth > self::MAX_WIDTH || $newHeight > self::MAX_HEIGHT) {
            $ratio = min(
                self::MAX_WIDTH / $newWidth,
                self::MAX_HEIGHT / $newHeight
            );
            $newWidth = (int)($newWidth * $ratio);
            $newHeight = (int)($newHeight * $ratio);
        }

        // Crear imagen destino
        $dest = imagecreatetruecolor($newWidth, $newHeight);

        // Preservar transparencia para PNG/WebP
        if ($extension === 'png' || $extension === 'webp') {
            imagealphablending($dest, false);
            imagesavealpha($dest, true);
            $transparent = imagecolorallocatealpha($dest, 255, 255, 255, 127);
            imagefill($dest, 0, 0, $transparent);
        }

        // Redimensionar
        imagecopyresampled($dest, $source, 0, 0, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);

        // Guardar como WebP (mejor compresión)
        $webpPath = preg_replace('/\.[^.]+$/', '.webp', $destPath);
        $result = imagewebp($dest, $webpPath, self::QUALITY);

        // Limpiar
        imagedestroy($source);
        imagedestroy($dest);

        if (!$result) {
            return ['success' => false, 'error' => 'Error guardando imagen'];
        }

        // Si el destino original no era WebP, borrar el original y usar WebP
        if ($extension !== 'webp' && file_exists($destPath)) {
            @unlink($destPath);
        }

        return ['success' => true, 'path' => $webpPath];
    }

    /**
     * Corregir orientación EXIF
     */
    private function fixOrientation($image, int $orientation)
    {
        switch ($orientation) {
            case 2:
                return imageflip($image, IMG_FLIP_HORIZONTAL);
            case 3:
                return imagerotate($image, 180, 0);
            case 4:
                return imageflip($image, IMG_FLIP_VERTICAL);
            case 5:
                return imageflip(imagerotate($image, 90, 0), IMG_FLIP_HORIZONTAL);
            case 6:
                return imagerotate($image, 90, 0);
            case 7:
                return imageflip(imagerotate($image, -90, 0), IMG_FLIP_HORIZONTAL);
            case 8:
                return imagerotate($image, -90, 0);
            default:
                return $image;
        }
    }

    /**
     * Obtener directorio de subida para evento
     */
    private function getEventUploadDir(string $eventoId): string
    {
        $basePath = $_ENV['UPLOAD_PATH'] ?? 'public/uploads';
        return rtrim($basePath, '/') . '/eventos/' . $eventoId;
    }

    /**
     * Eliminar imagen
     */
    public function delete(string $filepath): bool
    {
        if (file_exists($filepath)) {
            return @unlink($filepath);
        }
        return false;
    }

    /**
     * Obtener información de imagen
     */
    public function getImageInfo(string $filepath): ?array
    {
        if (!file_exists($filepath)) {
            return null;
        }

        $info = getimagesize($filepath);
        if (!$info) {
            return null;
        }

        return [
            'width' => $info[0],
            'height' => $info[1],
            'mime' => $info['mime'] ?? '',
            'size' => filesize($filepath)
        ];
    }
}