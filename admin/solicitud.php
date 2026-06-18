<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

adminRequireAuth($config);

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$solicitud = $service->obtenerPorId($id);
if (!$solicitud) {
    http_response_code(404);
    echo 'Solicitud no encontrada.';
    exit;
}

$interacciones = $service->listarInteracciones($id);
$etiquetasEstado = SolicitudService::etiquetasEstado();
$etiquetasPrioridad = SolicitudService::etiquetasPrioridad();
$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($solicitud['codigo']) ?> | CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { brand: { red: '#e11d48', black: '#000000' } }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="admin-page min-h-screen">
<?php
$navActivo = 'dashboard';
$tituloModulo = $solicitud['codigo'];
$subtituloModulo = 'Detalle de solicitud';
require __DIR__ . '/includes/header.php';
?>

    <main class="admin-container-inner space-y-8 py-6">
        <section class="admin-card border-2 border-black rounded-xl p-6 shadow-[4px_4px_0_#000]">
            <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-black"><?= htmlspecialchars($solicitud['codigo']) ?></h1>
                    <p class="text-lg font-semibold mt-1"><?= htmlspecialchars($solicitud['nombre_empresa']) ?></p>
                </div>
                <div class="flex gap-2">
                    <span class="prioridad-badge prioridad-<?= htmlspecialchars($solicitud['prioridad']) ?>">
                        <?= htmlspecialchars($etiquetasPrioridad[$solicitud['prioridad']] ?? $solicitud['prioridad']) ?>
                    </span>
                    <span class="px-3 py-1 border-2 border-black rounded-full text-xs font-bold uppercase">
                        <?= htmlspecialchars($etiquetasEstado[$solicitud['estado']] ?? $solicitud['estado']) ?>
                    </span>
                </div>
            </div>

            <dl class="grid sm:grid-cols-2 gap-4 text-sm">
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Contacto</dt><dd class="font-semibold"><?= htmlspecialchars($solicitud['nombre_contacto']) ?></dd></div>
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Correo</dt><dd><a href="mailto:<?= htmlspecialchars($solicitud['correo']) ?>" class="text-brand-red hover:underline"><?= htmlspecialchars($solicitud['correo']) ?></a></dd></div>
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Teléfono</dt><dd><?= htmlspecialchars($solicitud['telefono']) ?></dd></div>
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Nómina</dt><dd><?= htmlspecialchars($solicitud['tamano_nomina_label']) ?></dd></div>
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Recibida</dt><dd><?= htmlspecialchars($solicitud['created_at']) ?></dd></div>
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Próximo seguimiento</dt><dd><?= htmlspecialchars($solicitud['proximo_seguimiento'] ?? '—') ?></dd></div>
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Estado / región</dt><dd><?= htmlspecialchars($solicitud['estado_nombre'] ?? '—') ?></dd></div>
                <div><dt class="text-neutral-500 text-xs uppercase font-bold">Operador asignado</dt><dd><?= htmlspecialchars($solicitud['asignado_a'] ?? 'Sin asignar') ?></dd></div>
            </dl>

            <?php if ($solicitud['comentarios']): ?>
                <div class="mt-6 p-4 bg-neutral-50 border border-neutral-200 rounded-lg">
                    <p class="text-xs font-bold uppercase text-neutral-500 mb-2">Comentarios del cliente</p>
                    <p class="text-sm whitespace-pre-wrap"><?= htmlspecialchars($solicitud['comentarios']) ?></p>
                </div>
            <?php endif; ?>

        <div class="mt-6 flex flex-wrap gap-3">
                <label for="estado-detalle" class="block text-xs font-bold uppercase tracking-widest mb-2 w-full">Actualizar estado</label>
                <select id="estado-detalle" data-id="<?= (int) $solicitud['id'] ?>" data-estado="<?= htmlspecialchars($solicitud['estado']) ?>"
                    class="estado-select border-2 rounded-lg px-4 py-2 font-semibold focus:outline-none focus:ring-2 focus:ring-brand-red">
                    <?php foreach ($etiquetasEstado as $valor => $etiqueta): ?>
                        <option value="<?= htmlspecialchars($valor) ?>" <?= $solicitud['estado'] === $valor ? 'selected' : '' ?>>
                            <?= htmlspecialchars($etiqueta) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <a href="presupuesto.php?solicitud_id=<?= (int) $solicitud['id'] ?>" class="btn-primary">Crear presupuesto</a>
            </div>
        </section>

        <section class="admin-card border-2 border-black rounded-xl overflow-hidden">
            <div class="px-6 py-4 bg-black text-white">
                <h2 class="text-sm font-bold uppercase tracking-widest">Historial de interacciones</h2>
            </div>
            <?php if (!$interacciones): ?>
                <p class="px-6 py-8 text-neutral-500 text-sm">Sin interacciones registradas.</p>
            <?php else: ?>
                <ul class="divide-y divide-neutral-100">
                    <?php foreach ($interacciones as $inter): ?>
                        <li class="px-6 py-4">
                            <div class="flex flex-wrap justify-between gap-2 mb-1">
                                <span class="font-bold text-sm"><?= htmlspecialchars($inter['asunto'] ?? $inter['tipo']) ?></span>
                                <time class="text-xs text-neutral-500"><?= htmlspecialchars($inter['created_at']) ?></time>
                            </div>
                            <p class="text-sm text-neutral-700"><?= htmlspecialchars($inter['mensaje']) ?></p>
                            <p class="text-xs text-neutral-400 mt-1">
                                <?= htmlspecialchars($inter['tipo']) ?> · <?= htmlspecialchars($inter['canal']) ?> · <?= htmlspecialchars($inter['realizado_por']) ?>
                            </p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>

    <div id="toast" class="toast toast-success" role="status"></div>
    <script>
        (function () {
            const select = document.getElementById('estado-detalle');
            const toast = document.getElementById('toast');
            if (!select) return;

            select.addEventListener('change', function () {
                const id = parseInt(select.dataset.id, 10);
                const estado = select.value;
                if (estado === select.dataset.estado) return;

                select.classList.add('is-loading');
                fetch('api/actualizar-estado.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, estado: estado }),
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.ok) throw new Error(data.error);
                        select.dataset.estado = data.solicitud.estado;
                        if (toast) {
                            toast.textContent = data.message;
                            toast.className = 'toast toast-success is-visible';
                            setTimeout(function () { toast.classList.remove('is-visible'); }, 3000);
                        }
                    })
                    .catch(function (err) {
                        alert(err.message || 'Error al actualizar');
                        select.value = select.dataset.estado;
                    })
                    .finally(function () { select.classList.remove('is-loading'); });
            });
        })();
    </script>
</body>
</html>
