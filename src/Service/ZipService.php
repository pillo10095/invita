<?php

/**
 * Zip Service - Para descarga de álbum de fotos
 */

declare(strict_types=1);

namespace Invita\Service;

class ZipService
{
    /**
     * Crear ZIP con fotos del evento y stream para descarga
     */
    public function createEventAlbumZip(int $eventoId, array $fotos): bool
    {
        // Verificar extensión ZipArchive
        if (!class_exists('ZipArchive')) {
            error_log('ZipArchive extension not available');
            return false;
        }

        $zip = new ZipArchive();
        $tempZip = sys_get_temp_dir() . '/album_' . $eventoId . '_' . time() . '.zip';

        if ($zip->open($tempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            error_log("Failed to create zip: {$tempZip}");
            return false;
        }

        $added = 0;
        foreach ($fotos as $foto) {
            $filepath = $foto['archivo_path'] ?? '';
            if ($filepath && file_exists($filepath)) {
                $filename = $foto['archivo_original'] ?? basename($filepath);
                // Sanitizar nombre para ZIP
                $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
                if ($zip->addFile($filepath, $safeName)) {
                    $added++;
                }
            }
        }

        if ($added === 0) {
            $zip->close();
            @unlink($tempZip);
            return false;
        }

        $zip->close();

        // Stream para descarga
        $this->streamZip($tempZip, "album_evento_{$eventoId}.zip");
        
        // Limpiar archivo temporal después de un breve delay
        // Nota: en producción usar register_shutdown_function o job queue
        register_shutdown_function(function() use ($tempZip) {
            @unlink($tempZip);
        });

        return true;
    }

    /**
     * Stream ZIP file para descarga
     */
    private function streamZip(string $zipPath, string $downloadName): void
    {
        if (!file_exists($zipPath)) {
            http_response_code(404);
            exit('Archivo no encontrado');
        }

        // Headers para descarga
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($zipPath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Stream en chunks para archivos grandes
        $handle = fopen($zipPath, 'rb');
        if ($handle) {
            while (!feof($handle)) {
                echo fread($handle, 8192);
                flush();
            }
            fclose($handle);
        }
        exit;
    }

    /**
     * Crear ZIP en background para álbumes grandes
     * Retorna path del archivo temporal
     */
    public function createBackgroundZip(int $eventoId, array $fotos): ?string
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }

        $zip = new ZipArchive();
        $tempZip = sys_get_temp_dir() . '/album_' . $eventoId . '_' . time() . '.zip';

        if ($zip->open($tempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        foreach ($fotos as $foto) {
            $filepath = $foto['archivo_path'] ?? '';
            if ($filepath && file_exists($filepath)) {
                $filename = $foto['archivo_original'] ?? basename($filepath);
                $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
                $zip->addFile($filepath, $safeName);
            }
        }

        $zip->close();

        if (filesize($tempZip) === 0) {
            @unlink($tempZip);
            return null;
        }

        return $tempZip;
    }

    /**
     * Verificar si ZipArchive está disponible
     */
    public static function isAvailable(): bool
    {
        return class_exists('ZipArchive') && extension_loaded('zip');
    }
}