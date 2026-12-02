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

    /** Readers hold this separate lock for the lifetime of their snapshot. */
    public static function readerLock(string $directory)
    {
        $handle = fopen($directory . '/odoo_readers.lock', 'c');
        if ($handle === false || !flock($handle, LOCK_SH)) {
            if (is_resource($handle)) fclose($handle);
            throw new RuntimeException('No se pudo proteger la lectura de caché.');
        }
        return $handle;
    }

    private static function collect(string $directory, string $active, string $previous): void
    {
        $handle = @fopen($directory . '/odoo_readers.lock', 'c');
        if ($handle === false) return;
        try {
            if (!flock($handle, LOCK_EX | LOCK_NB)) return;
            foreach (glob($directory . '/odoo_generations/*', GLOB_ONLYDIR) ?: [] as $path) {
                if ($path === $active || $path === $previous || !preg_match('/^[a-f0-9]{32}$/D', basename($path)) || is_link($path)) continue;
                foreach (glob($path . '/*') ?: [] as $file) {
                    if (is_file($file)) @unlink($file);
                }
                @rmdir($path);
            }
        } finally {
            fclose($handle);
        }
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
                if (is_file($source . '/' . $name) && !is_file($path)) {
                    throw new RuntimeException('Archivo requerido de generación ausente.');
                }
                if (is_file($path) && !is_array(json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR))) {
                    throw new RuntimeException('Archivo de generación inválido.');
                }
            }
            $main = $stage . '/' . $names[0];
            $details = $stage . '/' . $names[1];
            if (is_file($main) !== is_file($details)) {
                throw new RuntimeException('Generación de caché incompleta.');
            }
            if (is_file($main)) {
                foreach ([[$main, [16, 17], ['filters', 'oc_stats', 'records', 'oc_records', 'spend_records']], [$details, [2, 3], ['sol', 'oc']]] as [$path, $schemas, $keys]) {
                    $payload = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
                    if (($payload['source'] ?? null) !== 'odoo_api' || !in_array($payload['schema_v'] ?? null, $schemas, true)) {
                        throw new RuntimeException('Esquema de caché inválido.');
                    }
                    foreach ($keys as $key) {
                        if (!is_array($payload[$key] ?? null)) {
                            throw new RuntimeException('Estructura de caché incompleta.');
                        }
                    }
                }
            }
            self::write($directory . '/odoo_generation.json', ['generation' => $id]);
            $published = true;
            self::collect($directory, $stage, $source);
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
