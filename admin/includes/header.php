<?php

declare(strict_types=1);

/**
 * Cabecera compartida del admin.
 * Variables esperadas: $navActivo, $tituloModulo, $subtituloModulo, $baseUrl, $adminUser
 */
$navActivo = $navActivo ?? 'dashboard';
$tituloModulo = $tituloModulo ?? 'Dashboard CRM';
$subtituloModulo = $subtituloModulo ?? 'Gestión';
$adminRol = $adminRol ?? (function_exists('adminRol') ? adminRol() : 'admin_general');
$rolesLabel = class_exists('UsuarioService') ? UsuarioService::etiquetasRol() : [];
$adminRolLabel = $adminRolLabel ?? ($rolesLabel[$adminRol] ?? $adminRol);
?>
<div class="admin-frame">
<header class="admin-header sticky top-0 z-40">
    <div class="admin-container-inner py-3 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <a href="index.php">
                    <img src="<?= htmlspecialchars($baseUrl) ?>/assets/logo5.png" alt="La Estación del Dominó" class="h-10 object-contain">
                </a>
                <div>
                    <h1 class="text-sm font-bold uppercase tracking-widest"><?= htmlspecialchars($tituloModulo) ?></h1>
                    <p class="text-xs text-neutral-500"><?= htmlspecialchars($subtituloModulo) ?></p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" id="btn-activar-push" class="hidden text-xs font-bold uppercase tracking-wider border-2 border-black px-3 py-1.5 rounded-lg hover:bg-black hover:text-white transition-colors">Activar alertas</button>
                <span class="hidden sm:inline text-xs text-neutral-500"><?= htmlspecialchars($adminUser) ?><?php if (!empty($adminRolLabel)): ?> · <?= htmlspecialchars($adminRolLabel) ?><?php endif; ?></span>
                <a href="logout.php" class="text-xs font-bold uppercase tracking-wider border-2 border-black px-3 py-1.5 rounded-lg hover:bg-black hover:text-white transition-colors">Salir</a>
            </div>
        </div>
        <nav class="admin-nav flex flex-wrap gap-2" aria-label="Módulos">
            <a href="index.php" class="admin-nav-link<?= $navActivo === 'dashboard' ? ' is-active' : '' ?>">Solicitudes</a>
            <a href="inventario.php" class="admin-nav-link<?= $navActivo === 'inventario' ? ' is-active' : '' ?>">Inventario</a>
            <a href="presupuestos.php" class="admin-nav-link<?= $navActivo === 'presupuestos' ? ' is-active' : '' ?>">Presupuestos</a>
            <?php if (($adminRol ?? 'admin_general') === 'admin_general'): ?>
            <a href="usuarios.php" class="admin-nav-link<?= $navActivo === 'usuarios' ? ' is-active' : '' ?>">Usuarios</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
