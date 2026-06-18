<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../lib/PresupuestoService.php';
require_once __DIR__ . '/../lib/InventarioService.php';

adminRequireAuth($config);

$presupuestoService = new PresupuestoService($pdo);
$inventarioService = new InventarioService($pdo);

$id = (int) ($_GET['id'] ?? 0);
$solicitudId = (int) ($_GET['solicitud_id'] ?? 0);
$presupuesto = $id > 0 ? $presupuestoService->obtenerCompleto($id) : null;

if ($id > 0 && !$presupuesto) {
    header('Location: presupuestos.php');
    exit;
}

$inventario = $inventarioService->listar(true);
$etiquetasEstado = PresupuestoService::etiquetasEstado();

$prefill = [
    'titulo' => '',
    'cliente_empresa' => '',
    'cliente_contacto' => '',
    'solicitud_id' => $solicitudId ?: null,
    'estado' => 'borrador',
    'notas' => '',
    'vigencia_hasta' => '',
];

if ($presupuesto) {
    $prefill = array_merge($prefill, $presupuesto);
} elseif ($solicitudId > 0) {
    $sol = $service->obtenerPorId($solicitudId);
    if ($sol) {
        $prefill['cliente_empresa'] = $sol['nombre_empresa'];
        $prefill['cliente_contacto'] = $sol['nombre_contacto'];
        $prefill['titulo'] = 'Evento de dominó — ' . $sol['nombre_empresa'];
        $prefill['notas'] = $sol['comentarios'] ?? '';
    }
}

$navActivo = 'presupuestos';
$tituloModulo = $presupuesto ? $presupuesto['codigo'] : 'Nuevo presupuesto';
$subtituloModulo = 'Ítems, cantidades y montos';
$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');
$adminUser = adminUsuario();
$itemsJson = json_encode($presupuesto['items'] ?? [], JSON_UNESCAPED_UNICODE);
$inventarioJson = json_encode(array_map(static function ($i) use ($baseUrl) {
    return [
        'id' => (int) $i['id'],
        'codigo' => $i['codigo'],
        'descripcion' => $i['descripcion'],
        'caracteristicas' => $i['caracteristicas'],
        'costo' => $i['costo'],
        'precio_venta' => $i['precio_venta'],
        'imagen_1_url' => InventarioService::urlImagen($i['imagen_1'] ?? null, $baseUrl),
        'imagen_2_url' => InventarioService::urlImagen($i['imagen_2'] ?? null, $baseUrl),
    ];
}, $inventario), JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloModulo) ?> | CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="admin-page min-h-screen">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="admin-container-inner space-y-6 py-6">
    <form id="form-presupuesto" class="space-y-6">
        <input type="hidden" id="presupuesto-id" value="<?= $id ?>">

        <section class="admin-card border-2 border-black rounded-xl p-4 sm:p-6 space-y-4">
            <h2 class="text-sm font-bold uppercase tracking-widest">Datos del presupuesto</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label" for="pre-titulo">Título *</label>
                    <input type="text" id="pre-titulo" class="form-input" required value="<?= htmlspecialchars($prefill['titulo']) ?>">
                </div>
                <div>
                    <label class="form-label" for="pre-estado">Estado</label>
                    <select id="pre-estado" class="form-input">
                        <?php foreach ($etiquetasEstado as $val => $label): ?>
                            <option value="<?= htmlspecialchars($val) ?>" <?= ($prefill['estado'] ?? '') === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="pre-empresa">Empresa cliente *</label>
                    <input type="text" id="pre-empresa" class="form-input" required value="<?= htmlspecialchars($prefill['cliente_empresa']) ?>">
                </div>
                <div>
                    <label class="form-label" for="pre-contacto">Contacto</label>
                    <input type="text" id="pre-contacto" class="form-input" value="<?= htmlspecialchars($prefill['cliente_contacto'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label" for="pre-solicitud">ID solicitud (opcional)</label>
                    <input type="number" id="pre-solicitud" class="form-input" min="0" value="<?= (int) ($prefill['solicitud_id'] ?? 0) ?: '' ?>">
                </div>
                <div>
                    <label class="form-label" for="pre-vigencia">Vigencia hasta</label>
                    <input type="date" id="pre-vigencia" class="form-input" value="<?= htmlspecialchars($prefill['vigencia_hasta'] ?? '') ?>">
                </div>
            </div>
            <div>
                <label class="form-label" for="pre-notas">Notas / requerimientos</label>
                <textarea id="pre-notas" rows="3" class="form-input"><?= htmlspecialchars($prefill['notas'] ?? '') ?></textarea>
            </div>
        </section>

        <section class="admin-card border-2 border-black rounded-xl overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b-2 border-black bg-neutral-50 flex flex-wrap justify-between gap-3 items-center">
                <h2 class="text-sm font-bold uppercase tracking-widest">Ítems del presupuesto</h2>
                <button type="button" id="btn-add-linea" class="btn-secondary">+ Agregar línea</button>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table w-full text-left" id="tabla-items">
                    <thead>
                        <tr>
                            <th>Ítem / inventario</th>
                            <th>Cantidad</th>
                            <th>Precio unit. <span class="text-neutral-400 font-normal normal-case">(editable)</span></th>
                            <th>Monto</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="presupuesto-items-body"></tbody>
                    <tfoot>
                        <tr class="font-bold bg-neutral-50">
                            <td colspan="3" class="text-right uppercase text-xs tracking-wider">Total</td>
                            <td id="presupuesto-total" colspan="2">0,00</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary">Guardar presupuesto</button>
            <a href="presupuestos.php" class="btn-secondary">Cancelar</a>
        </div>
    </form>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<div id="toast" class="toast toast-success" role="status"></div>
<script>
window.PRESUPUESTO_EDITOR = {
    items: <?= $itemsJson ?>,
    inventario: <?= $inventarioJson ?>
};
</script>
<script src="assets/presupuesto.js"></script>
</body>
</html>
