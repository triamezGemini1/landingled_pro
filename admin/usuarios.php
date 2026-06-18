<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

adminRequireAuth($config);

if (!adminEsGeneral()) {
    header('Location: index.php');
    exit;
}

$navActivo = 'usuarios';
$tituloModulo = 'Usuarios operadores';
$subtituloModulo = 'Administradores generales y regionales';
$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');
$adminUser = adminUsuario();
$adminRol = adminRol();
$roles = UsuarioService::etiquetasRol();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="admin-page min-h-screen">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="admin-container-inner space-y-6 py-6">
    <section class="admin-card border-2 border-black rounded-xl overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b-2 border-black bg-neutral-50 flex flex-wrap justify-between gap-3 items-center">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest">Operadores del sistema</h2>
                <p class="text-xs text-neutral-500 mt-1">Gestión de accesos, regiones y canales de notificación</p>
            </div>
            <button type="button" id="btn-nuevo-usuario" class="btn-primary">+ Nuevo usuario</button>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Nombre</th>
                        <th>Rol</th>
                        <th>Estado asignado</th>
                        <th>Contacto</th>
                        <th>Notificaciones</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="usuarios-body">
                    <tr><td colspan="8" class="p-6"><div class="skeleton h-8 w-full"></div></td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<div id="modal-usuario" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" aria-hidden="true">
    <div class="bg-white border-2 border-black rounded-xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-[6px_6px_0_#000]">
        <form id="form-usuario" class="p-6 space-y-4">
            <h3 id="modal-usuario-titulo" class="font-black text-lg uppercase">Nuevo usuario</h3>
            <input type="hidden" id="usuario-id" value="">

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label" for="usuario-username">Usuario *</label>
                    <input type="text" id="usuario-username" class="form-input" required minlength="3">
                </div>
                <div>
                    <label class="form-label" for="usuario-password">Contraseña <span id="pwd-hint" class="text-neutral-400">(mín. 8)</span></label>
                    <input type="password" id="usuario-password" class="form-input" minlength="8">
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="usuario-nombre">Nombre completo *</label>
                    <input type="text" id="usuario-nombre" class="form-input" required>
                </div>
                <div>
                    <label class="form-label" for="usuario-email">Correo *</label>
                    <input type="email" id="usuario-email" class="form-input" required>
                </div>
                <div>
                    <label class="form-label" for="usuario-telefono">Teléfono</label>
                    <input type="text" id="usuario-telefono" class="form-input">
                </div>
                <div>
                    <label class="form-label" for="usuario-rol">Rol *</label>
                    <select id="usuario-rol" class="form-input">
                        <?php foreach ($roles as $val => $label): ?>
                            <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="wrap-estado-usuario">
                    <label class="form-label" for="usuario-estado">Estado / región *</label>
                    <select id="usuario-estado" class="form-input">
                        <option value="">Cargando...</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="usuario-telegram">Telegram chat ID</label>
                    <input type="text" id="usuario-telegram" class="form-input" placeholder="ID numérico del chat">
                </div>
            </div>

            <fieldset class="border-2 border-neutral-200 rounded-lg p-3 space-y-2">
                <legend class="text-xs font-bold uppercase px-1">Canales de notificación</legend>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" id="usuario-notif-email" checked> Correo electrónico</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" id="usuario-notif-telegram" checked> Telegram</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" id="usuario-notif-push" checked> Push (navegador)</label>
            </fieldset>

            <label class="flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" id="usuario-activo" checked> Usuario activo
            </label>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-primary flex-1">Guardar</button>
                <button type="button" id="modal-usuario-cerrar" class="btn-secondary">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<div id="toast" class="toast toast-success" role="status"></div>
<script>window.USUARIOS_PAGE = true;</script>
<script src="assets/usuarios.js"></script>
</body>
</html>
