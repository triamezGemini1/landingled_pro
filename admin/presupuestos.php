<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../lib/PresupuestoService.php';

adminRequireAuth($config);

$navActivo = 'presupuestos';
$tituloModulo = 'Presupuestos';
$subtituloModulo = 'Cotizaciones para eventos de dominó';
$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');
$adminUser = adminUsuario();
$etiquetasEstado = PresupuestoService::etiquetasEstado();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presupuestos | La Estación del Dominó</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="admin-page min-h-screen">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="admin-container-inner space-y-6 py-6">
    <section class="admin-card border-2 border-black rounded-xl overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b-2 border-black bg-neutral-50 flex flex-wrap justify-between gap-3 items-center">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest">Presupuestos de eventos</h2>
                <p class="text-xs text-neutral-500 mt-1">Elabora cotizaciones según requerimientos del cliente</p>
            </div>
            <a href="presupuesto.php" class="btn-primary">+ Nuevo presupuesto</a>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Título / Cliente</th>
                        <th>Estado</th>
                        <th>Total</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="presupuestos-body">
                    <tr><td colspan="6" class="p-6"><div class="skeleton h-8 w-full"></div></td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<div id="toast" class="toast toast-success" role="status"></div>
<script>
window.PRESUPUESTOS_LIST = true;
</script>
<script src="assets/presupuesto.js"></script>
</body>
</html>
