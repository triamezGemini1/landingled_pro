(function () {
    'use strict';

    const toast = document.getElementById('toast');

    function showToast(msg, type) {
        if (!toast) return;
        toast.textContent = msg;
        toast.className = 'toast toast-' + (type || 'success') + ' is-visible';
        setTimeout(function () { toast.classList.remove('is-visible'); }, 3000);
    }

    function money(n) {
        return parseFloat(n || 0).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    /* ── Listado presupuestos ── */
    if (window.PRESUPUESTOS_LIST) {
        const tbody = document.getElementById('presupuestos-body');
        fetch('api/presupuesto.php', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) throw new Error(d.error);
                const list = d.presupuestos || [];
                if (!list.length) {
                    tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-neutral-500">No hay presupuestos.</td></tr>';
                    return;
                }
                tbody.innerHTML = list.map(function (p) {
                    return '<tr>' +
                        '<td class="font-bold"><a href="presupuesto.php?id=' + p.id + '" class="hover:text-brand-red">' + escapeHtml(p.codigo) + '</a></td>' +
                        '<td><div class="font-semibold">' + escapeHtml(p.titulo) + '</div><div class="text-xs text-neutral-500">' + escapeHtml(p.cliente_empresa) + '</div></td>' +
                        '<td><span class="estado-badge">' + escapeHtml(p.estado) + '</span></td>' +
                        '<td class="font-bold">' + money(p.total) + '</td>' +
                        '<td class="text-sm">' + escapeHtml(p.created_at) + '</td>' +
                        '<td class="text-right"><a href="presupuesto.php?id=' + p.id + '" class="btn-link">Editar</a></td>' +
                    '</tr>';
                }).join('');
            })
            .catch(function () {
                tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-brand-red">Error al cargar.</td></tr>';
            });
        return;
    }

    /* ── Editor presupuesto ── */
    if (!window.PRESUPUESTO_EDITOR) return;

    const cfg = window.PRESUPUESTO_EDITOR;
    const tbody = document.getElementById('presupuesto-items-body');
    const totalEl = document.getElementById('presupuesto-total');
    const form = document.getElementById('form-presupuesto');

    function inventarioOptions(selectedId) {
        let html = '<option value="">— Ítem manual —</option>';
        cfg.inventario.forEach(function (inv) {
            const sel = selectedId == inv.id ? ' selected' : '';
            const img = inv.imagen_1_url || inv.imagen_2_url || '';
            html += '<option value="' + inv.id + '" data-precio="' + inv.precio_venta + '" data-costo="' + inv.costo + '" data-desc="' + escapeHtml(inv.descripcion) + '" data-car="' + escapeHtml(inv.caracteristicas || '') + '" data-img="' + escapeHtml(img) + '"' + sel + '>' +
                escapeHtml(inv.codigo + ' — ' + inv.descripcion) + '</option>';
        });
        return html;
    }

    function calcMonto(row) {
        const cant = parseFloat(row.querySelector('.linea-cantidad').value) || 0;
        const precio = parseFloat(row.querySelector('.linea-precio').value) || 0;
        const monto = Math.round(cant * precio * 100) / 100;
        row.querySelector('.linea-monto').textContent = money(monto);
        row.dataset.monto = String(monto);
        updateTotal();
    }

    function updateTotal() {
        let sum = 0;
        tbody.querySelectorAll('tr').forEach(function (row) {
            sum += parseFloat(row.dataset.monto || '0');
        });
        totalEl.textContent = money(sum);
    }

    function bindRow(row) {
        var precioManual = false;
        row.querySelector('.linea-inventario').addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt.value) {
                const thumbWrap = row.querySelector('.linea-inv-thumb-wrap');
                if (thumbWrap) thumbWrap.classList.add('hidden');
                return;
            }
            row.querySelector('.linea-descripcion').value = opt.getAttribute('data-desc') || '';
            if (!precioManual) {
                row.querySelector('.linea-precio').value = opt.getAttribute('data-precio') || '0';
            }
            row.querySelector('.linea-costo').value = opt.getAttribute('data-costo') || '0';
            row.querySelector('.linea-car').value = opt.getAttribute('data-car') || '';
            const img = opt.getAttribute('data-img');
            const thumbWrap = row.querySelector('.linea-inv-thumb-wrap');
            const thumb = row.querySelector('.linea-inv-thumb');
            if (img && thumb && thumbWrap) {
                thumb.src = img;
                thumbWrap.classList.remove('hidden');
            } else if (thumbWrap) {
                thumbWrap.classList.add('hidden');
            }
            calcMonto(row);
        });
        row.querySelector('.linea-cantidad').addEventListener('input', function () { calcMonto(row); });
        row.querySelector('.linea-precio').addEventListener('input', function () {
            precioManual = true;
            row.dataset.precioManual = '1';
            calcMonto(row);
        });
        row.querySelector('.linea-remove').addEventListener('click', function () {
            row.remove();
            updateTotal();
        });
        calcMonto(row);
    }

    function addLinea(data) {
        data = data || {};
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td>' +
                '<select class="form-input linea-inventario mb-2">' + inventarioOptions(data.inventario_id) + '</select>' +
                '<div class="linea-inv-thumb-wrap hidden mb-2"><img src="" alt="" class="inv-thumb linea-inv-thumb"></div>' +
                '<input type="text" class="form-input linea-descripcion" placeholder="Descripción del ítem *" value="' + escapeHtml(data.item_descripcion || '') + '">' +
                '<input type="hidden" class="linea-costo" value="' + (data.costo_unitario || '0') + '">' +
                '<input type="text" class="form-input linea-car mt-1 text-sm" placeholder="Características" value="' + escapeHtml(data.caracteristicas || '') + '">' +
            '</td>' +
            '<td><input type="number" step="0.01" min="0.01" class="form-input linea-cantidad" value="' + (data.cantidad || '1') + '"></td>' +
            '<td><input type="number" step="0.01" min="0" class="form-input linea-precio" value="' + (data.precio || '0') + '"></td>' +
            '<td class="linea-monto font-bold">' + money(data.monto || 0) + '</td>' +
            '<td><button type="button" class="btn-link text-brand-red linea-remove">Quitar</button></td>';
        tbody.appendChild(tr);
        bindRow(tr);
    }

    document.getElementById('btn-add-linea').addEventListener('click', function () { addLinea(); });

    if (cfg.items && cfg.items.length) {
        cfg.items.forEach(addLinea);
    } else {
        addLinea();
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const items = [];
        tbody.querySelectorAll('tr').forEach(function (row) {
            const desc = row.querySelector('.linea-descripcion').value.trim();
            if (!desc) return;
            items.push({
                inventario_id: row.querySelector('.linea-inventario').value || null,
                item_descripcion: desc,
                caracteristicas: row.querySelector('.linea-car').value,
                cantidad: row.querySelector('.linea-cantidad').value,
                precio: row.querySelector('.linea-precio').value,
                costo_unitario: row.querySelector('.linea-costo').value,
            });
        });

        const id = parseInt(document.getElementById('presupuesto-id').value, 10) || null;
        const payload = {
            id: id,
            cabecera: {
                titulo: document.getElementById('pre-titulo').value,
                cliente_empresa: document.getElementById('pre-empresa').value,
                cliente_contacto: document.getElementById('pre-contacto').value,
                solicitud_id: document.getElementById('pre-solicitud').value || null,
                estado: document.getElementById('pre-estado').value,
                notas: document.getElementById('pre-notas').value,
                vigencia_hasta: document.getElementById('pre-vigencia').value || null,
            },
            items: items,
        };

        fetch('api/presupuesto.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        }).then(function (r) { return r.json(); }).then(function (d) {
            if (!d.ok) throw new Error(d.error);
            showToast(d.message);
            if (!id && d.presupuesto && d.presupuesto.id) {
                window.location.href = 'presupuesto.php?id=' + d.presupuesto.id;
            }
        }).catch(function (err) { showToast(err.message, 'error'); });
    });
})();
