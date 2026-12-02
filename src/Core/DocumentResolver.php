<?php
declare(strict_types=1);

final class DocumentResolver
{
    public static function resolve(string $query, array $main, array $details, callable $allowed): array
    {
        $key = strtoupper(trim($query));
        if ($key === '') return [];
        $matches = [];
        foreach (['sol' => ['records', 'id'], 'oc' => ['spend_records', 'oc_odoo']] as $type => [$collection, $field]) {
            $known = [];
            foreach (($main[$collection] ?? []) as $record) {
                $id = trim((string)($record[$field] ?? ''));
                if ($id === '' || strtoupper($id) !== $key) continue;
                $known[$id] = true;
                if ($allowed($record)) $matches[$type . ':' . $id] = ['type'=>$type, 'id'=>$id];
            }
            foreach (($details[$type] ?? []) as $id => $unused) {
                $id = (string)$id;
                if (strtoupper(trim($id)) === $key && !isset($known[$id]) && $allowed(null)) {
                    $matches[$type . ':' . $id] = ['type'=>$type, 'id'=>$id];
                }
            }
        }
        return array_values($matches);
    }
}
