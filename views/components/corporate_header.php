<?php
// Shared corporate identity and account controls.
?>
<div class="cresta-brandbar">
    <div class="cresta-brand"><img src="assets/pwa/icon-192.png" alt=""><div><strong>Grupo Cresta</strong><small>Compras y Suministros</small></div></div>
    <div class="cresta-brand-actions">
        <?php if (!$isPortalHeader): ?><a class="cresta-home-link" href="index.php">Aplicaciones</a><?php endif; ?>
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
