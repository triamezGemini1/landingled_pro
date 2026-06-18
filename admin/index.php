<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

adminRequireAuth($config);

$stats = $service->estadisticas();
$etiquetasEstado = SolicitudService::etiquetasEstado();
$etiquetasPrioridad = SolicitudService::etiquetasPrioridad();
$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');
$adminUser = adminUsuario();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard CRM | La Estación del Dominó</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { red: '#e11d48', black: '#000000' }
                    }
                }
            }
        };
    </script>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.11/locales/es.global.min.js"></script>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="admin-page min-h-screen">

    <?php
    $navActivo = 'dashboard';
    $tituloModulo = 'Dashboard CRM';
    $subtituloModulo = 'Solicitudes e interacciones';
    require __DIR__ . '/includes/header.php';
    ?>

    <main class="admin-container-inner space-y-8 py-6">

        <!-- KPIs -->
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <article class="border-2 border-black rounded-xl p-5 shadow-[4px_4px_0_#000]">
                <p class="text-xs font-bold uppercase tracking-widest text-neutral-500">Total solicitudes</p>
                <p class="text-3xl font-black mt-1"><?= (int) $stats['total'] ?></p>
            </article>
            <article class="border-2 border-black rounded-xl p-5 shadow-[4px_4px_0_#e11d48]">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-red">Recibidas</p>
                <p class="text-3xl font-black mt-1 text-brand-red"><?= (int) $stats['nuevas'] ?></p>
            </article>
            <article class="border-2 border-black rounded-xl p-5 bg-black text-white">
                <p class="text-xs font-bold uppercase tracking-widest text-neutral-300">Seguimientos vencidos</p>
                <p class="text-3xl font-black mt-1"><?= (int) $stats['pendientes'] ?></p>
            </article>
        </section>

        <!-- Filtros -->
        <section class="flex flex-col sm:flex-row sm:items-end gap-4 border-2 border-black rounded-xl p-5">
            <div class="flex-1">
                <label for="filtro-prioridad" class="block text-xs font-bold uppercase tracking-widest mb-2">Filtrar por prioridad</label>
                <select id="filtro-prioridad" class="w-full sm:w-64 border-2 border-black rounded-lg px-4 py-2.5 font-semibold focus:outline-none focus:ring-2 focus:ring-brand-red bg-white">
                    <option value="">Todas las prioridades</option>
                    <?php foreach ($etiquetasPrioridad as $valor => $etiqueta): ?>
                        <option value="<?= htmlspecialchars($valor) ?>"><?= htmlspecialchars($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <?php foreach ($etiquetasPrioridad as $valor => $etiqueta): ?>
                    <span class="prioridad-badge prioridad-<?= htmlspecialchars($valor) ?>"><?= htmlspecialchars($etiqueta) ?></span>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Calendario + listado lateral -->
        <section class="border-2 border-black rounded-xl overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b-2 border-black bg-neutral-50">
                <h2 class="text-sm font-bold uppercase tracking-widest flex items-center gap-2">
                    <span class="w-2 h-2 bg-brand-red rounded-full"></span>
                    Calendario y solicitudes
                </h2>
                <div class="flex flex-wrap gap-3 text-xs font-bold uppercase tracking-wider">
                    <span class="flex items-center gap-1.5"><span class="day-count day-count-recibidas inline-flex">0</span> Recibidas</span>
                    <span class="flex items-center gap-1.5"><span class="day-count day-count-atendidas inline-flex">0</span> Atendidas</span>
                    <span class="flex items-center gap-1.5"><span class="day-count day-count-no-atendidas inline-flex">0</span> No atendidas</span>
                </div>
            </div>

            <div class="dashboard-workspace">
                <div class="workspace-calendar">
                    <div class="calendar-compact">
                        <div id="calendar"></div>
                    </div>
                    <p class="text-xs text-neutral-500 mt-2 px-2">Clic en un día: reporte del día.</p>
                </div>

                <aside class="workspace-sidebar" aria-label="Listado de solicitudes">
                    <div class="sidebar-header">
                        <h3 class="text-xs font-bold uppercase tracking-widest">Solicitudes</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Selecciona para revisar y responder</p>
                    </div>
                    <div id="solicitudes-list" class="sidebar-list">
                        <div class="skeleton h-16 w-full m-3"></div>
                    </div>
                </aside>
            </div>
        </section>

        <!-- Panel detalle de solicitud seleccionada -->
        <section id="solicitud-panel" class="border-2 border-black rounded-xl overflow-hidden hidden" aria-live="polite">
            <div class="px-4 sm:px-6 py-4 border-b-2 border-black bg-black text-white flex flex-wrap justify-between gap-3 items-center">
                <div>
                    <h2 id="panel-codigo" class="text-lg font-black"></h2>
                    <p id="panel-empresa" class="text-sm text-neutral-300"></p>
                </div>
                <div class="flex items-center gap-2">
                    <span id="panel-prioridad" class="prioridad-badge"></span>
                    <select id="panel-asignado" class="estado-select border-2 border-white rounded-lg px-3 py-1.5 text-sm font-bold bg-black text-white focus:outline-none focus:ring-2 focus:ring-brand-red hidden" title="Operador asignado">
                        <option value="">Sin asignar</option>
                    </select>
                    <select id="panel-estado" class="estado-select border-2 border-white rounded-lg px-3 py-1.5 text-sm font-bold bg-black text-white focus:outline-none focus:ring-2 focus:ring-brand-red"></select>
                </div>
            </div>

            <div class="grid lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-black">
                <div class="p-4 sm:p-6 space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-widest">Contenido de la solicitud</h3>
                    <dl id="panel-datos" class="panel-datos"></dl>
                    <div id="panel-requerimiento" class="panel-requerimiento hidden">
                        <p class="text-xs font-bold uppercase text-neutral-500 mb-2">Requerimiento del cliente</p>
                        <p id="panel-comentarios" class="text-sm whitespace-pre-wrap"></p>
                    </div>

                    <form id="form-respuesta" class="panel-form-respuesta border-2 border-black rounded-xl p-4 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-widest text-brand-red">Enviar respuesta</h3>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label for="resp-canal" class="form-label">Canal</label>
                                <select id="resp-canal" name="canal" class="form-input" required>
                                    <option value="email">Correo electrónico</option>
                                    <option value="telefono">Teléfono</option>
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="presencial">Presencial</option>
                                </select>
                            </div>
                            <div>
                                <label for="resp-resultado" class="form-label">Resultado</label>
                                <select id="resp-resultado" name="resultado" class="form-input">
                                    <option value="positivo">Positivo</option>
                                    <option value="neutral" selected>Neutral</option>
                                    <option value="pendiente">Pendiente</option>
                                    <option value="negativo">Negativo</option>
                                    <option value="sin_respuesta">Sin respuesta</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="resp-asunto" class="form-label">Asunto</label>
                            <input type="text" id="resp-asunto" name="asunto" class="form-input" placeholder="Asunto de la respuesta">
                        </div>
                        <div>
                            <label for="resp-mensaje" class="form-label">Mensaje *</label>
                            <textarea id="resp-mensaje" name="mensaje" rows="4" class="form-input" required placeholder="Escribe la respuesta enviada al cliente…"></textarea>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label for="resp-proxima" class="form-label">Próxima acción</label>
                                <input type="text" id="resp-proxima" name="proxima_accion" class="form-input" placeholder="Ej. Enviar propuesta">
                            </div>
                            <div>
                                <label for="resp-fecha" class="form-label">Fecha seguimiento</label>
                                <input type="datetime-local" id="resp-fecha" name="fecha_proxima_accion" class="form-input">
                            </div>
                        </div>
                        <button type="submit" id="btn-enviar-respuesta" class="w-full bg-brand-red text-white font-bold py-3 rounded-lg hover:bg-black transition-colors">
                            Registrar respuesta
                        </button>
                    </form>
                </div>

                <div class="p-4 sm:p-6">
                    <h3 class="text-xs font-bold uppercase tracking-widest mb-4">Historial — cliente y empresa</h3>
                    <div id="panel-historial" class="historial-timeline">
                        <p class="text-sm text-neutral-400 text-center py-8">Sin interacciones registradas.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>

    <!-- Modal reporte del día -->
    <div id="day-report-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" aria-hidden="true" role="dialog" aria-labelledby="day-report-title">
        <div class="bg-white border-2 border-black rounded-xl w-full max-w-5xl max-h-[90vh] flex flex-col shadow-[6px_6px_0_#000]">
            <div class="flex justify-between items-center px-6 py-4 border-b-2 border-black shrink-0">
                <div>
                    <h3 id="day-report-title" class="font-black text-lg uppercase tracking-wide">Reporte del día</h3>
                    <p id="day-report-subtitle" class="text-sm text-neutral-500"></p>
                </div>
                <button type="button" id="day-report-close" class="text-2xl leading-none hover:text-brand-red px-2" aria-label="Cerrar">&times;</button>
            </div>
            <div id="day-report-content" class="overflow-y-auto p-4 sm:p-6 space-y-4">
                <div class="skeleton h-32 w-full"></div>
            </div>
        </div>
    </div>

    <div id="toast" class="toast toast-success" role="status" aria-live="polite"></div>

    <script>
        window.DASHBOARD_CONFIG = {
            apiBase: 'api',
            adminUser: <?= json_encode($adminUser) ?>,
            esGeneral: <?= adminEsGeneral() ? 'true' : 'false' ?>
        };
    </script>
    <script src="assets/dashboard.js"></script>
</body>
</html>
