<?php
declare(strict_types=1);

require_once __DIR__ . '/../Security/ModulePermissions.php';
require_once __DIR__ . '/../Security/CsrfProtection.php';

final class ActionRouter
{
    private const RULES = [
        'search' => ['GET', null],
        'monthly_price_audit' => ['POST', 'alerts'],
        'alerts_dashboard' => ['POST', 'alerts'],
        'alert_order_detail' => ['POST', 'alerts'],
        'report_query' => ['POST', 'reports'],
        'report_options' => ['POST', 'reports'],
        'report_export' => ['POST', 'reports'],
        'report_designs' => ['POST', 'reports'],
        'detail' => ['GET', null],
        'document_history' => ['POST', null],
        'document_attachment' => ['POST', null],
        'firm_lines' => ['GET', ['spend', 'supplier']],
        'get_sol_notes' => ['GET', 'cycle'],
        'save_sol_note' => ['POST', 'cycle'],
        'sync_odoo_api' => ['POST', 'config'],
        'rebuild_odoo_api' => ['POST', 'config'],
        'inventory_discovery' => ['POST', 'config'],
        'receipts_query' => ['POST', 'receipts'],
        'receipt_trace' => ['GET', 'receipts'],
        'supplier_receipts' => ['POST', 'supplier'],
        'sync_receipts' => ['POST', 'config'],
        'rebuild_receipts' => ['POST', 'config'],
        'save_user' => ['POST', 'config'],
        'delete_user' => ['POST', 'config'],
        'save_sync_config' => ['POST', 'config'],
        'save_authorization_rules' => ['POST', 'config'],
        'save_intercompany' => ['POST', 'config'],
        'save_status_config' => ['POST', 'config'],
    ];

    public static function authorize(?array $user, mixed $action, string $method, mixed $token = null): int
    {
        if ($user === null || !in_array($user['role'] ?? '', ['manager', 'buyer'], true)
            || (array_key_exists('active', $user) && !$user['active'])) {
            return 401;
        }
        if (!is_string($action) || !isset(self::RULES[$action])) {
            return 404;
        }
        [$requiredMethod, $module] = self::RULES[$action];
        if ($method !== $requiredMethod) {
            return 405;
        }
        if ($module !== null && !array_intersect((array)$module, ModulePermissions::resolve($user))) {
            return 403;
        }
        if ($method === 'POST' && !CsrfProtection::validate($token)) {
            return 403;
        }
        return 200;
    }
}
