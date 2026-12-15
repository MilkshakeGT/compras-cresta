<?php
declare(strict_types=1);

final class ModuleRegistry
{
    public const ANALYTICAL = ['cycle', 'spend', 'supplier'];
    public const BUYER_ASSIGNABLE = ['cycle','spend','supplier','reports','receipts','alerts'];

    public static function all(): array
    {
        return [
            'cycle' => 'Ciclo operativo y SLA',
            'spend' => 'Gestión del gasto',
            'supplier' => 'Proveedores 360°',
            'config' => 'Configuración',
            'reports' => 'Constructor de reportes',
            'receipts' => 'Recepciones',
            'alerts' => 'Alertas de Compras',
        ];
    }

    public static function exists(string $module): bool
    {
        return array_key_exists($module, self::all());
    }
}
