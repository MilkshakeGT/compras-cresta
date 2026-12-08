<?php
declare(strict_types=1);

require_once __DIR__ . '/FieldCatalog.php';

/** ID-based index over a bounded snapshot. No implicit joins or aggregations. */
final class RelationResolver
{
    private array $rows = [];
    private array $reverse = [];

    public function __construct(array $models, private bool $indexReverse = true)
    {
        foreach ($models as $model => $rows) {
            $relations = FieldCatalog::relations($model);
            if (!is_array($rows)) throw new InvalidArgumentException('Colección inválida.');
            foreach ($rows as $row) {
                if (!is_array($row)) throw new InvalidArgumentException('Registro inválido.');
                $id = self::id($row['id'] ?? null);
                if ($id === null || isset($this->rows[$model][$id])) {
                    throw new InvalidArgumentException('Identificador ausente o duplicado.');
                }
                $this->rows[$model][$id] = $row;
                foreach ($relations as $field => [$target, $many]) {
                    foreach (self::ids($row[$field] ?? null, $many) as $related) {
                        if ($this->indexReverse) $this->reverse[$model][$field][$related][] = $id;
                    }
                }
            }
        }
    }

    private static function id(mixed $value): ?int
    {
        if ($value === null || $value === false) return null;
        if (is_array($value)) $value = $value[0] ?? null;
        if (!is_int($value) || $value <= 0) throw new InvalidArgumentException('ID Odoo inválido.');
        return $value;
    }

    private static function ids(mixed $value, bool $many): array
    {
        if ($value === null || $value === false) return [];
        if (!$many) {
            $id = self::id($value);
            return $id === null ? [] : [$id];
        }
        if (!is_array($value) || !array_is_list($value)) throw new InvalidArgumentException('Relación múltiple inválida.');
        $ids = [];
        foreach ($value as $id) {
            if (!is_int($id) || $id <= 0) throw new InvalidArgumentException('ID múltiple inválido.');
            $ids[$id] = $id;
        }
        return array_values($ids);
    }

    public function get(string $model, int $id): ?array
    {
        FieldCatalog::relations($model);
        return $this->rows[$model][$id] ?? null;
    }

    /** Missing targets are explicit, not silently replaced by zero or a name match. */
    public function related(string $model, int $id, string $field): array
    {
        [$target, $many] = FieldCatalog::relations($model)[$field] ?? throw new InvalidArgumentException('Relación no admitida.');
        $row = $this->get($model, $id) ?? throw new OutOfBoundsException('Registro de origen ausente.');
        if (!array_key_exists($field, $row)) return ['known' => false, 'rows' => [], 'missing_ids' => []];
        $result = ['known' => true, 'rows' => [], 'missing_ids' => []];
        foreach (self::ids($row[$field], $many) as $related) {
            $record = $this->get($target, $related);
            if ($record === null) $result['missing_ids'][] = $related;
            else $result['rows'][] = $record;
        }
        return $result;
    }

    /** Reverse lookup within the supplied snapshot, not proof of global completeness. */
    public function referencing(string $model, string $field, int $targetId): array
    {
        if (!isset(FieldCatalog::relations($model)[$field])) throw new InvalidArgumentException('Relación no admitida.');
        if (!$this->indexReverse) {
            $many = FieldCatalog::relations($model)[$field][1];
            return array_values(array_filter($this->rows[$model] ?? [], static fn(array $row): bool =>
                in_array($targetId, self::ids($row[$field] ?? null,$many),true)));
        }
        return array_map(fn(int $id) => $this->rows[$model][$id], $this->reverse[$model][$field][$targetId] ?? []);
    }
}
