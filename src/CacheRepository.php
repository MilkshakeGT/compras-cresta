<?php
declare(strict_types=1);

require_once __DIR__ . '/CacheWriter.php';
require_once __DIR__ . '/Services/Reports/RelationalSnapshot.php';

class CacheReadException extends RuntimeException {}

/** Acceso de solo lectura a las cachés oficiales generadas por Odoo. */
final class CacheRepository
{
    private ?string $snapshot = null;
    private $readerLock = null;

    public function __destruct()
    {
        if (is_resource($this->readerLock)) fclose($this->readerLock);
    }

    public function __construct(
        private string $mainPath,
        private string $detailsPath
    ) {}

    public function readMain(): array
    {
        return $this->read($this->mainPath, [16, 17], [
            'filters', 'oc_stats', 'records', 'oc_records', 'spend_records',
        ]);
    }

    /** Compact projection; release large analytical arrays before loading relational data. */
    public function readReportOwners(): array
    {
        $main=$this->readMain();
        $result=[];
        foreach (['records'=>'id','spend_records'=>'oc_odoo'] as $collection=>$key) {
            $result[$collection]=[];
            foreach ($main[$collection] as $row) $result[$collection][]=array_intersect_key($row,[$key=>true,'comprador'=>true]);
        }
        return $result;
    }

    public function readDetails(): array
    {
        return $this->read($this->detailsPath, [2, 3], ['sol', 'oc']);
    }

    public function readRelational(): array
    {
        $payload = $this->read(dirname($this->mainPath) . '/' . RelationalSnapshot::FILE, [1], ['models', 'coverage']);
        try {
            RelationalSnapshot::validate($payload);
            if (!empty($payload['coverage']['stale'])) throw new RuntimeException('Cobertura pendiente de sincronización.');
        } catch (Throwable $e) {
            throw new CacheReadException('Datos relacionales no disponibles o incompletos.', 0, $e);
        }
        return $payload;
    }

    private function read(string $path, array $schemas, array $required): array
    {
        try {
            $this->readerLock ??= CacheWriter::readerLock(dirname($this->mainPath));
            $this->snapshot ??= CacheWriter::snapshot(dirname($this->mainPath));
            $path = $this->snapshot . '/' . basename($path);
        } catch (Throwable $e) {
            throw new CacheReadException('No se pudo acceder a la generación de Odoo.', 0, $e);
        }
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new CacheReadException('Datos de Odoo no disponibles. Solicita una sincronización de Odoo.');
        }
        try {
            if (!flock($handle, LOCK_SH)) {
                throw new CacheReadException('No fue posible leer los datos de Odoo. Intenta nuevamente.');
            }
            $raw = stream_get_contents($handle);
        } finally {
            fclose($handle);
        }
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data) || ($data['source'] ?? null) !== 'odoo_api'
            || !in_array($data['schema_v'] ?? null, $schemas, true)) {
            throw new CacheReadException('Los datos de Odoo no son válidos. Solicita una sincronización de Odoo.');
        }
        foreach ($required as $key) {
            if (!isset($data[$key]) || !is_array($data[$key])) {
                throw new CacheReadException('Los datos de Odoo están incompletos. Solicita una sincronización de Odoo.');
            }
        }
        return $data;
    }
}
