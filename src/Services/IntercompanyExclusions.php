<?php
declare(strict_types=1);

final class IntercompanyExclusions
{
    public function __construct(private string $dataDir) {}

    public function names(): array
    {
        $path = $this->dataDir . '/intercompany_exclusions.json';
        if (!is_file($path)) return [];
        $data = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_array($data['excluded'] ?? null)) {
            throw new RuntimeException('Invalid intercompany configuration');
        }
        return array_values(array_filter($data['excluded'], 'is_string'));
    }

    public function catalog(array $cache): array
    {
        $names = $this->names();
        foreach ($cache['spend_records'] ?? [] as $oc) {
            $name = $oc['proveedor'] ?? '';
            if (is_string($name) && $name !== '' && $name !== 'Sin proveedor') $names[] = $name;
        }
        $names = array_values(array_unique($names));
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        return $names;
    }

    public function save(mixed $input, array $cache): void
    {
        if (!is_string($input)) throw new InvalidArgumentException('Invalid exclusions');
        $names = json_decode($input, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($names) || !array_is_list($names)) throw new InvalidArgumentException('Invalid exclusions');
        $allowed = array_fill_keys($this->catalog($cache), true);
        foreach ($names as $name) {
            if (!is_string($name) || !isset($allowed[$name])) throw new InvalidArgumentException('Unknown supplier');
        }
        $json = json_encode(['excluded'=>array_values(array_unique($names)), 'updated_at'=>date(DATE_ATOM)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $tmp = tempnam($this->dataDir, '.cache-intercompany-');
        if ($tmp === false) throw new RuntimeException('Cannot create configuration');
        try {
            if (file_put_contents($tmp, $json, LOCK_EX) !== strlen($json) || !chmod($tmp, 0600)
                || !rename($tmp, $this->dataDir.'/intercompany_exclusions.json')) {
                throw new RuntimeException('Cannot save configuration');
            }
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
    }

    public static function apply(array $cache, array $names): array
    {
        if (!$names) return $cache;
        $excluded = array_fill_keys($names, true);
        $removed = []; $affected = []; $remaining = []; $spend = [];
        foreach ($cache['spend_records'] ?? [] as $oc) {
            $pr = (string)($oc['solicitud'] ?? '');
            if (isset($excluded[$oc['proveedor'] ?? ''])) {
                $removed[(string)$oc['oc_odoo']] = true;
                if ($pr !== '') $affected[$pr] = true;
            } else {
                $spend[] = $oc;
                if ($pr !== '') $remaining[$pr][] = $oc;
            }
        }
        $cache['spend_records'] = $spend;
        $cache['oc_records'] = array_values(array_filter($cache['oc_records'] ?? [],
            fn($oc) => !isset($removed[(string)($oc['oc_odoo'] ?? '')])));
        $records = [];
        foreach ($cache['records'] ?? [] as $pr) {
            $id = (string)$pr['id'];
            if (isset($affected[$id])) {
                if (empty($remaining[$id])) continue;
                $pr = self::rebuild($pr, $remaining[$id], $cache);
            }
            $records[] = $pr;
        }
        $cache['records'] = $records;
        $cache['filters']['proveedores'] = array_values(array_filter($cache['filters']['proveedores'] ?? [],
            fn($name) => !isset($excluded[$name])));
        $stats = [];
        foreach ($spend as $oc) {
            $ym = (string)($oc['ym'] ?? '');
            if ($ym === '' || empty($oc['solicitud'])) continue;
            $stats[$ym]['total'] = ($stats[$ym]['total'] ?? 0) + 1;
            $stats[$ym]['canceladas'] = ($stats[$ym]['canceladas'] ?? 0) + (int)!empty($oc['is_cancelada']);
        }
        $cache['oc_stats'] = $stats;
        return $cache;
    }

    private static function rebuild(array $pr, array $orders, array $cache): array
    {
        $valid = array_values(array_filter($orders, fn($oc) => empty($oc['is_cancelada'])));
        $first = static function(string $field) use ($valid): ?string {
            $dates = array_values(array_filter(array_column($valid, $field)));
            sort($dates, SORT_STRING);
            return $dates[0] ?? null;
        };
        $oc = $first('f_creacion_oc'); $sap = $first('f_creacion_sap');
        $approval = $pr['f_aprobacion_sol'] ?? null;
        $created = $pr['f_creacion_sol'] ?? null;
        $cutoff = !empty($cache['excel_mtime']) ? date('Y-m-d H:i:s', (int)$cache['excel_mtime']) : ($cache['cutoff_date'] ?? null);
        $days = static function(?string $a, ?string $b): ?float {
            if (!$a || !$b || strtotime($a) === false || strtotime($b) === false) return null;
            return round(max(0, (strtotime($b)-strtotime($a))/86400), 2);
        };
        $state = mb_strtolower(trim((string)($pr['estado_sol'] ?? '')));
        $excluded = !empty($pr['is_rechazada']) || !empty($pr['is_borrador']) || !$valid
            || (in_array($state, ['hecho','done'], true) && !$oc && !$sap);
        $pr['is_caja_chica'] = !empty($valid) && count(array_filter($valid, fn($oc) => !empty($oc['is_caja_chica']))) === count($valid);
        $pr['excluida'] = $excluded;
        $pr['aprobada'] = !$excluded && $approval !== null;
        $pr['f_creacion_oc'] = $oc; $pr['f_creacion_sap'] = $sap;
        $pr['tiene_oc_odoo'] = $oc !== null; $pr['tiene_oc_sap'] = $sap !== null;
        $pr['oc_odoo'] = implode(', ', array_unique(array_filter(array_column($valid,'oc_odoo'))));
        $pr['estado_oc'] = implode(', ', array_unique(array_filter(array_column($valid,'estado_oc'))));
        $pr['d_comprador'] = $excluded ? null : $days($approval,$oc ?? $cutoff);
        $pr['d_aprob_sap'] = $excluded ? null : $days($oc,$sap);
        $pr['d_to_sap'] = $excluded ? null : $days($approval,$sap ?? $cutoff);
        $pr['d_ciclo_total'] = $excluded ? null : $days($created,$sap);
        return $pr;
    }
}
