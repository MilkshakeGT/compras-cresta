<?php
// Shared corporate identity and account controls.
?>
<div class="cresta-brandbar">
    <div class="cresta-brand"><img src="assets/pwa/icon-192.png" alt=""><div><strong>Grupo Cresta</strong><small>Compras y Suministros</small></div></div>
    <div class="cresta-brand-actions">
        <?php if (!$isPortalHeader): ?><a class="cresta-home-link" href="index.php">Aplicaciones</a><?php endif; ?>
        <?php if (ModulePermissions::allows($currentUser,'alerts')): ?>
        <button id="alertBell" type="button" aria-label="Notificaciones de compras" class="relative rounded-lg border border-white/40 p-2 text-white">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
            <span id="alertBellCount" hidden class="absolute -top-2 -right-2 rounded-full bg-cresta-red text-white text-xs px-1.5"></span>
        </button>
        <dialog id="notificationDialog" class="m-auto w-[92vw] max-w-lg max-h-[80vh] rounded-xl p-0 bg-white dark:bg-gray-900 text-slate-800 dark:text-white shadow-xl">
            <div class="bg-cresta-navy text-white p-4 flex justify-between items-center"><strong>Notificaciones de compras</strong><button id="notificationClose" type="button" aria-label="Cerrar">✕</button></div>
            <div class="p-4 space-y-3"><p id="notificationStatus" role="status" class="text-sm"></p><div id="notificationItems" class="space-y-2"></div><button id="notificationMore" type="button" hidden class="border rounded-lg px-3 py-2 w-full">Ver más</button></div>
        </dialog>
        <script src="assets/js/alert_notifications.js?v=<?= (int)filemtime(__DIR__.'/../../assets/js/alert_notifications.js') ?>" defer></script>
        <?php endif; ?>
        <details class="cresta-account">
            <summary aria-label="Menú de usuario"><?= htmlspecialchars((string)($currentUser['display_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> ▾</summary>
            <div class="cresta-account-panel">
                <?php if ($isPortalHeader): ?>
                    <button id="theme" type="button">◐ Cambiar tema</button>
                <?php else: ?>
                    <button id="btnThemeToggle" type="button" onclick="toggleTheme()"><span id="themeIcon">🌙</span> <span id="themeLabel">Oscuro</span></button>
                <?php endif; ?>
                <a href="?logout=1">Cerrar sesión</a>
            </div>
        </details>
    </div>
</div>
