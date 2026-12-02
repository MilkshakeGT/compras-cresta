<?php
declare(strict_types=1);
$allowedModules = $auth->getAllowedModules();
$apps = [
    'cycle' => ['01', 'Ciclo operativo y SLA', 'Seguimiento de solicitudes, órdenes y tiempos de atención.', 'M4 19V5m0 14h16M8 15l4-5 4 3 4-7'],
    'spend' => ['02', 'Gestión del gasto', 'Análisis de compras, productos y evolución del gasto.', 'M4 19h16M7 16V9m5 7V5m5 11v-5'],
    'supplier' => ['03', 'Proveedores 360°', 'Inteligencia comercial y análisis de proveedores.', 'M3 20h18M5 20V8l7-4 7 4v12M9 12h6m-6 4h6'],
    'config' => ['04', 'Configuración', 'Usuarios, permisos y parámetros de operación.', 'M4 7h16M4 12h16M4 17h16M8 5v4m8 1v4m-5 1v4'],
];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1B2A4A">
<title>Aplicaciones · Compras Cresta</title>
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/pwa/icon-192.png">
<link rel="apple-touch-icon" href="assets/pwa/icon-192.png">
<link rel="stylesheet" href="assets/css/portal.css?v=<?= (int)filemtime(__DIR__.'/../../assets/css/portal.css') ?>">
<script>try{document.documentElement.classList.toggle('dark',localStorage.getItem('cresta_dashboard_theme')==='dark')}catch(e){}</script>
</head>
<body>
<header class="portal-header"><div class="brand"><img src="assets/pwa/icon-192.png" alt=""><div><strong>Grupo Cresta</strong><small>Compras y Suministros</small></div></div><div class="account"><button id="theme" type="button" aria-label="Alternar tema">◐</button><span><?= htmlspecialchars((string)$currentUser['display_name'], ENT_QUOTES, 'UTF-8') ?></span><a href="?logout=1">Salir</a></div></header>
<main>
<section class="intro"><p class="eyebrow">INTELIGENCIA GERENCIAL</p><h1>Portal de aplicaciones</h1><p>Selecciona una aplicación para comenzar.</p></section>
<form id="portal-search" role="search"><label for="query">Búsqueda global</label><div class="search-row"><input id="query" name="q" type="search" minlength="2" required placeholder="Solicitud, orden, producto o proveedor"><button>Buscar</button></div></form>
<section id="search-results" aria-live="polite" hidden></section>
<section class="apps" aria-label="Aplicaciones disponibles">
<?php foreach ($apps as $id => [$number,$title,$description,$path]): ?>
<?php if (!in_array($id,$allowedModules,true)) continue; ?>
<a class="app" href="?module=<?= $id ?>"><div class="app-top"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $path ?>"/></svg><span><?= $number ?></span></div><h2><?= $title ?></h2><p><?= $description ?></p><strong>Abrir aplicación →</strong></a>
<?php endforeach; ?>
<?php if (!$allowedModules): ?><p>No tienes aplicaciones asignadas. Contacta al administrador.</p><?php endif; ?>
</section>
</main>
<footer>Grupo Cresta · Gerencia de Compras y Suministros</footer>
<script src="assets/js/portal.js?v=<?= (int)filemtime(__DIR__.'/../../assets/js/portal.js') ?>" defer></script>
</body></html>
