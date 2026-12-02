<?php
declare(strict_types=1);

/** Publicación atómica de JSON y exclusión de operaciones de sincronización. */
final class CacheWriter
{
    public static function exclusive(string $directory, callable $operation): mixed
    {
        $handle = fopen($directory . '/odoo_sync.lock', 'c');
        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir el bloqueo de sincronización.');
        }
        try {
            if (!flock($handle, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('Ya existe una sincronización o actualización en curso.');
            }
            return $operation();
        } finally {
            fclose($handle);
        }
    }

    public static function write(string $path, array $payload): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $directory = dirname($path);
        $temporary = tempnam($directory, '.cache-');
        if ($temporary === false) {
            throw new RuntimeException('No se pudo preparar el archivo temporal.');
        }
        try {
            if (realpath(dirname($temporary)) !== realpath($directory)) {
                throw new RuntimeException('El archivo temporal está fuera del directorio de destino.');
            }
            if (file_put_contents($temporary, $json) !== strlen($json)) {
                throw new RuntimeException('Escritura incompleta de caché.');
            }
            if (!rename($temporary, $path)) {
                throw new RuntimeException('No se pudo publicar la caché.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
