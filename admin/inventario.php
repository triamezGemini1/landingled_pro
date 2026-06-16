<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

adminRequireAuth($config);

$navActivo = 'inventario';
$tituloModulo = 'Inventario de eventos';
$subtituloModulo = 'Elementos, costos y precios de venta';
$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');
$adminUser = adminUsuario();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario | La Estación del Dominó</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="admin-page min-h-screen">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="admin-container-inner space-y-6 py-6">
    <section class="admin-card border-2 border-black rounded-xl overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b-2 border-black bg-neutral-50 flex flex-wrap justify-between gap-3 items-center">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest">Inventario — eventos de dominó</h2>
                <p class="text-xs text-neutral-500 mt-1">Código, imágenes de referencia, costos y proveedor</p>
            </div>
            <button type="button" id="btn-nuevo-item" class="btn-primary">+ Nuevo ítem</button>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left">
                <thead>
                    <tr>
                        <th>Imágenes</th>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Características</th>
                        <th>Costo</th>
                        <th>Precio venta</th>
                        <th>Proveedor</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="inventario-body">
                    <tr><td colspan="8" class="p-6"><div class="skeleton h-8 w-full"></div></td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<div id="item-modal" class="admin-modal" aria-hidden="true" role="dialog">
    <div class="admin-modal-box admin-modal-box-wide">
        <div class="flex justify-between items-center mb-4">
            <h3 id="item-modal-title" class="font-bold uppercase tracking-wide">Nuevo ítem</h3>
            <button type="button" class="modal-close text-2xl leading-none" data-close-modal>&times;</button>
        </div>
        <form id="form-item" class="space-y-3" enctype="multipart/form-data">
            <input type="hidden" id="item-id" name="id">
            <input type="hidden" id="quitar-imagen-1" name="quitar_imagen_1" value="0">
            <input type="hidden" id="quitar-imagen-2" name="quitar_imagen_2" value="0">
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="form-label" for="item-codigo">Código *</label>
                    <input type="text" id="item-codigo" name="codigo" class="form-input" required>
                </div>
                <div>
                    <label class="form-label" for="item-proveedor">Proveedor</label>
                    <input type="text" id="item-proveedor" name="proveedor" class="form-input">
                </div>
            </div>
            <div>
                <label class="form-label" for="item-descripcion">Descripción *</label>
                <input type="text" id="item-descripcion" name="descripcion" class="form-input" required>
            </div>
            <div>
                <label class="form-label" for="item-caracteristicas">Características</label>
                <textarea id="item-caracteristicas" name="caracteristicas" rows="2" class="form-input"></textarea>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="form-label" for="item-costo">Costo</label>
                    <input type="number" step="0.01" min="0" id="item-costo" name="costo" class="form-input" value="0">
                </div>
                <div>
                    <label class="form-label" for="item-precio">Precio venta</label>
                    <input type="number" step="0.01" min="0" id="item-precio" name="precio_venta" class="form-input" value="0">
                </div>
            </div>

            <div class="inv-images-section">
                <p class="form-label">Imágenes de referencia * <span class="font-normal normal-case text-neutral-500">(mínimo 1, máximo 2)</span></p>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="inv-image-field">
                        <label class="text-xs font-semibold text-neutral-600" for="item-imagen-1">Imagen 1</label>
                        <div id="preview-imagen-1" class="inv-image-preview hidden"></div>
                        <input type="file" id="item-imagen-1" name="imagen_1" accept="image/jpeg,image/png,image/webp,image/gif" class="form-input text-sm">
                        <button type="button" id="btn-quitar-1" class="btn-link text-brand-red hidden mt-1">Quitar imagen 1</button>
                    </div>
                    <div class="inv-image-field">
                        <label class="text-xs font-semibold text-neutral-600" for="item-imagen-2">Imagen 2 (opcional)</label>
                        <div id="preview-imagen-2" class="inv-image-preview hidden"></div>
                        <input type="file" id="item-imagen-2" name="imagen_2" accept="image/jpeg,image/png,image/webp,image/gif" class="form-input text-sm">
                        <button type="button" id="btn-quitar-2" class="btn-link text-brand-red hidden mt-1">Quitar imagen 2</button>
                    </div>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" id="item-activo" name="activo" value="1" checked class="rounded border-2 border-black">
                Activo en inventario
            </label>
            <button type="submit" class="btn-primary w-full">Guardar ítem</button>
        </form>
    </div>
</div>

<div id="toast" class="toast toast-success" role="status"></div>
<script>window.INVENTARIO_CONFIG = { baseUrl: <?= json_encode($baseUrl) ?> };</script>
<script src="assets/inventario.js"></script>
</body>
</html>
