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

    /** Resolve an immutable published snapshot; legacy files remain readable. */
    public static function snapshot(string $directory): string
    {
        $pointer = $directory . '/odoo_generation.json';
        if (!is_file($pointer)) {
            return $directory;
        }
        $value = json_decode((string)file_get_contents($pointer), true, 512, JSON_THROW_ON_ERROR);
        $id = $value['generation'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)) {
            throw new RuntimeException('Generación de caché inválida.');
        }
        $path = $directory . '/odoo_generations/' . $id;
        if (!is_dir($path)) {
            throw new RuntimeException('Generación de caché no disponible.');
        }
        return $path;
    }

    /** Called under the exclusive synchronization lock. */
    public static function transaction(string $directory, array $names, callable $operation): mixed
    {
        $source = self::snapshot($directory);
        $root = $directory . '/odoo_generations';
        if (!is_dir($root) && !mkdir($root, 0700, true) && !is_dir($root)) {
            throw new RuntimeException('No se pudo crear el directorio de generaciones.');
        }
        $id = bin2hex(random_bytes(16));
        $stage = $root . '/' . $id;
        if (!mkdir($stage, 0700)) {
            throw new RuntimeException('No se pudo preparar la generación.');
        }
        $published = false;
        try {
            foreach ($names as $name) {
                if (basename($name) !== $name) {
                    throw new RuntimeException('Nombre de caché inválido.');
                }
                if (is_file($source . '/' . $name) && !copy($source . '/' . $name, $stage . '/' . $name)) {
                    throw new RuntimeException('No se pudo copiar la generación anterior.');
                }
            }
            $result = $operation($stage);
            if (($result['ok'] ?? false) !== true) {
                return $result;
            }
            foreach ($names as $name) {
                $path = $stage . '/' . $name;
                if (is_file($path) && !is_array(json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR))) {
                    throw new RuntimeException('Archivo de generación inválido.');
                }
            }
            self::write($directory . '/odoo_generation.json', ['generation' => $id]);
            $published = true;
            return $result;
        } finally {
            if (!$published) {
                foreach (glob($stage . '/*') ?: [] as $file) {
                    unlink($file);
                }
                rmdir($stage);
            }
        }
    }
}
