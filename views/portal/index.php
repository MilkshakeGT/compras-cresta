<?php
declare(strict_types=1);
$allowedModules = $auth->getAllowedModules();
$apps = [
    'cycle' => ['Ciclo operativo y SLA', 'Seguimiento de solicitudes, órdenes y tiempos de atención.', 'M4 19V5m0 14h16M8 15l4-5 4 3 4-7'],
    'spend' => ['Gestión del gasto', 'Análisis de compras, productos y evolución del gasto.', 'M4 19h16M7 16V9m5 7V5m5 11v-5'],
    'supplier' => ['Proveedores 360°', 'Inteligencia comercial y análisis de proveedores.', 'M3 20h18M5 20V8l7-4 7 4v12M9 12h6m-6 4h6'],
    'reports' => ['Constructor de reportes', 'Diseña consultas de compras y explora sus resultados.', 'M5 4h14v16H5zM8 8h8M8 12h8M8 16h8'],
    'receipts' => ['Recepciones','Trazabilidad documental y excepciones de recepción.','M3 7l9-4 9 4v13H3zM3 7l9 5 9-5M12 12v8'],
    'alerts' => ['Alertas de Compras','Control preventivo de desviaciones de precios.','M12 3L2 20h20zM12 9v5m0 3v1'],
    'config' => ['Configuración', 'Usuarios, permisos y parámetros de operación.', 'M4 7h16M4 12h16M4 17h16M8 5v4m8 1v4m-5 1v4'],
];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1B2A4A">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Compras">
<title>Aplicaciones · Compras Cresta</title>
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/pwa/icon-192.png">
<link rel="apple-touch-icon" href="assets/pwa/icon-192.png">
<link rel="stylesheet" href="assets/css/portal.css?v=<?= (int)filemtime(__DIR__.'/../../assets/css/portal.css') ?>">
<link rel="stylesheet" href="assets/css/app.css?v=<?= (int)filemtime(__DIR__.'/../../assets/css/app.css') ?>">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={darkMode:'class',theme:{extend:{colors:{cresta:{navy:'#1B2A4A',blue:'#264073',red:'#C8102E',slate:'#F4F6F9',ink:'#0F172A'}}}}};</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>try{document.documentElement.classList.toggle('dark',localStorage.getItem('cresta_dashboard_theme')==='dark')}catch(e){}</script>
</head>
<body>
<header><?php $isPortalHeader = true; require __DIR__ . '/../components/corporate_header.php'; ?></header>
<main>
<section class="intro"><p class="eyebrow">INTELIGENCIA GERENCIAL</p><h1>Portal de aplicaciones</h1><p>Selecciona una aplicación para comenzar.</p></section>
<form id="portal-search" role="search"><label for="quickDocInput">Búsqueda global</label><div class="search-row"><input id="quickDocInput" name="q" type="search" minlength="2" required placeholder="Solicitud, orden, producto o proveedor"><button>Buscar</button></div></form>

<section class="apps" aria-label="Aplicaciones disponibles">
<?php
$configApp = $apps['config'];
unset($apps['config']);
$apps['config'] = $configApp;
$sequence = 0;
foreach ($apps as $id => [$title,$description,$path]):
    $number = $id === 'config' ? null : sprintf('%02d', ++$sequence);
?>
<?php if (!in_array($id,$allowedModules,true)) continue; ?>
<a class="app" href="?module=<?= $id ?>"><div class="app-top"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $path ?>"/></svg><?php if ($number !== null): ?><span><?= $number ?></span><?php endif; ?></div><h2><?= $title ?></h2><p><?= $description ?></p><strong>Abrir aplicación →</strong></a>
<?php endforeach; ?>
<?php if (!$allowedModules): ?><p>No tienes aplicaciones asignadas. Contacta al administrador.</p><?php endif; ?>
</section>
</main>
<footer>Grupo Cresta · Gerencia de Compras y Suministros</footer>
<?php require __DIR__ . '/../components/global_search.php'; ?>
<script>
const CRESTA_MODULE = 'portal';
const CRESTA_CSRF = <?= json_encode(CsrfProtection::token()) ?>;
const CRESTA_CAN_EDIT_NOTES = <?= json_encode($auth->canAccessModule('cycle')) ?>;
const RAW_DATA = {user_context: <?= json_encode(['role'=>$currentUser['role'] ?? 'buyer','username'=>$currentUser['username'] ?? '', 'display_name'=>$currentUser['display_name'] ?? '', 'allowed_buyers'=>$allowedBuyers ?? []], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>};
</script>
<?php foreach (['app.js','export.js','document_history.js','modals.js'] as $script): ?>
<script src="assets/js/<?= $script ?>?v=<?= (int)filemtime(__DIR__.'/../../assets/js/'.$script) ?>"></script>
<?php endforeach; ?>
<script src="assets/js/portal.js?v=<?= (int)filemtime(__DIR__.'/../../assets/js/portal.js') ?>" defer></script>
</body></html>
