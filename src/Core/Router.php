<?php
declare(strict_types=1);

require_once __DIR__ . '/../Auth.php';

final class Router
{
    public function __construct(private Auth $auth) {}

    public function resolve(array $query): array
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return ['status' => 401, 'module' => null];
        }
        if (!array_key_exists('module', $query)) {
            return ['status' => 200, 'module' => null];
        }
        $module = $query['module'];
        if (!is_string($module) || !ModuleRegistry::exists($module)) {
            return ['status' => 404, 'module' => null];
        }
        if (!ModulePermissions::allows($user, $module)) {
            return ['status' => 403, 'module' => null];
        }
        return ['status' => 200, 'module' => $module];
    }
}
