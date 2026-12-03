<?php
declare(strict_types=1);

require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Core/Router.php';
require_once __DIR__ . '/Core/ActionRouter.php';
require_once __DIR__ . '/Core/ModulePayload.php';
require_once __DIR__ . '/CacheRepository.php';
require_once __DIR__ . '/DataProcessor.php';
require_once __DIR__ . '/OdooConnector.php';
require_once __DIR__ . '/StatusConfig.php';
require_once __DIR__ . '/SolNotesManager.php';

final class DashboardBootstrap
{
    public static function initialize(string $dataDir): array
    {
        date_default_timezone_set('America/Guatemala');
        $dataDir = rtrim($dataDir, '/');
        $auth = new Auth($dataDir . '/auth.config.php');
        $processor = new DataProcessor($dataDir . '/DB.xlsx', $dataDir . '/cache.json');

        return [
            'auth' => $auth,
            'router' => new Router($auth),
            'actionRouter' => new ActionRouter(),
            'modulePayload' => new ModulePayload($processor),
            'processor' => $processor,
            'intercompany' => new IntercompanyExclusions($dataDir),
            'odooConnector' => new OdooConnector(
                $dataDir . '/odoo.config.php',
                $dataDir . '/cache.json',
                $dataDir . '/details_cache.json'
            ),
            'statusConfigMgr' => new StatusConfig($dataDir),
            'notesMgr' => new SolNotesManager($dataDir),
        ];
    }
}
