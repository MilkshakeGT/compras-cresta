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
        if ($module === 'config') {
            return [];
        }
        $scoped = $this->processor->scopePayloadForUser($payload, $user);
        return array_intersect_key($scoped, array_flip(self::FIELDS[$module]));
    }
}
