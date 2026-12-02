<?php
declare(strict_types=1);

final class ModuleRegistry
{
    public const ANALYTICAL = ['cycle', 'spend', 'supplier'];

    public static function all(): array
    {
        return [
            'cycle' => 'Ciclo operativo y SLA',
            'spend' => 'Gestión del gasto',
            'supplier' => 'Proveedores 360°',
            'config' => 'Configuración',
        ];
    }

    public static function exists(string $module): bool
    {
        return array_key_exists($module, self::all());
    }
}
