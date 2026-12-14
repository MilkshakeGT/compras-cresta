<?php
declare(strict_types=1);

require_once __DIR__ . '/../Security/ModulePermissions.php';
require_once __DIR__ . '/../DataProcessor.php';

final class ModulePayload
{
    private const FIELDS = [
        'cycle' => ['cutoff_date', 'filters', 'user_context', 'records', 'oc_records', 'oc_stats', 'team_avg_by_month'],
        'spend' => ['cutoff_date', 'filters', 'user_context', 'spend_records'],
        'supplier' => ['cutoff_date', 'filters', 'user_context', 'spend_records'],
        'config' => [],
        'reports' => [],
        'receipts' => [],
        'alerts' => [],
    ];

    public function __construct(private DataProcessor $processor) {}

    public function build(array $payload, ?array $user, ?string $module): array
    {
        if ($user === null || !in_array($user['role'] ?? '', ['manager', 'buyer'], true)
            || (array_key_exists('active', $user) && !$user['active'])) {
            throw new DomainException('Authentication required');
        }
        if ($module === null) {
            return [];
        }
        if (!ModulePermissions::allows($user, $module)) {
            throw new DomainException('Module access denied');
        }
        if (in_array($module, ['config','reports','receipts','alerts'], true)) {
            return [];
        }
        $scoped = $this->processor->scopePayloadForUser($payload, $user);
        $result = array_intersect_key($scoped, array_flip(self::FIELDS[$module]));
        if ($module === 'cycle') {
            $fields = array_flip(['oc_odoo','ym','fecha','sociedad','comprador','solicitado_por','estado_oc','is_cancelada','f_aprobacion_oc','autorizador_oc_1','autorizador_oc_2','is_caja_chica','decision_history']);
            $result['oc_decisions'] = array_map(fn($r) => array_intersect_key($r, $fields), $scoped['spend_records'] ?? []);
        }
        return $result;
    }
}
