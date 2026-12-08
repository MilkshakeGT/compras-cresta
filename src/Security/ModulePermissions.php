<?php
declare(strict_types=1);

require_once __DIR__ . '/../Core/ModuleRegistry.php';

final class ModulePermissions
{
    public static function resolve(?array $user): array
    {
        if ($user === null || (array_key_exists('active', $user) && !$user['active'])) {
            return [];
        }
        if (($user['role'] ?? '') === 'manager') {
            return array_keys(ModuleRegistry::all());
        }
        if (($user['role'] ?? '') !== 'buyer') {
            return [];
        }
        if (!array_key_exists('modules', $user)) {
            return ModuleRegistry::ANALYTICAL;
        }
        if (!is_array($user['modules'])) {
            return [];
        }
        return array_values(array_filter(
            ModuleRegistry::BUYER_ASSIGNABLE,
            static fn(string $module): bool => in_array($module, $user['modules'], true)
        ));
    }

    public static function allows(?array $user, string $module): bool
    {
        return in_array($module, self::resolve($user), true);
    }
}
