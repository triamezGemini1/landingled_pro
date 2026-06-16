(function () {
    'use strict';

    const cfg = window.INVENTARIO_CONFIG || {};
    const tbody = document.getElementById('inventario-body');
    const modal = document.getElementById('item-modal');
    const form = document.getElementById('form-item');
    const toast = document.getElementById('toast');

    let itemActual = null;
    let baseUrl = cfg.baseUrl || '';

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

    function imgUrl(item, n) {
        return item['imagen_' + n + '_url'] || (item['imagen_' + n] ? baseUrl + '/' + item['imagen_' + n] : null);
    }

    function renderThumbs(item) {
        const urls = [imgUrl(item, 1), imgUrl(item, 2)].filter(Boolean);
        if (!urls.length) {
            return '<span class="text-xs text-brand-red font-semibold">Sin imagen</span>';
        }
        return '<div class="inv-thumb-row">' + urls.map(function (u) {
            return '<a href="' + escapeHtml(u) + '" target="_blank" rel="noopener"><img src="' + escapeHtml(u) + '" alt="" class="inv-thumb"></a>';
        }).join('') + '</div>';
    }

    function setPreview(slot, url) {
        const wrap = document.getElementById('preview-imagen-' + slot);
        const btn = document.getElementById('btn-quitar-' + slot);
        const quitar = document.getElementById('quitar-imagen-' + slot);
        if (!wrap) return;

        if (url) {
            wrap.innerHTML = '<img src="' + escapeHtml(url) + '" alt="Vista previa">';
            wrap.classList.remove('hidden');
            if (btn) btn.classList.remove('hidden');
        } else {
            wrap.innerHTML = '';
            wrap.classList.add('hidden');
            if (btn) btn.classList.add('hidden');
            if (quitar) quitar.value = '0';
        }
    }

    function resetImagenes() {
        document.getElementById('item-imagen-1').value = '';
        document.getElementById('item-imagen-2').value = '';
        document.getElementById('quitar-imagen-1').value = '0';
        document.getElementById('quitar-imagen-2').value = '0';
        setPreview(1, null);
        setPreview(2, null);
        itemActual = null;
    }

    function openModal(item) {
        itemActual = item || null;
        document.getElementById('item-modal-title').textContent = item ? 'Editar ítem' : 'Nuevo ítem';
        document.getElementById('item-id').value = item ? item.id : '';
        document.getElementById('item-codigo').value = item ? item.codigo : '';
        document.getElementById('item-descripcion').value = item ? item.descripcion : '';
        document.getElementById('item-caracteristicas').value = item ? (item.caracteristicas || '') : '';
        document.getElementById('item-costo').value = item ? item.costo : '0';
        document.getElementById('item-precio').value = item ? item.precio_venta : '0';
        document.getElementById('item-proveedor').value = item ? (item.proveedor || '') : '';
        document.getElementById('item-activo').checked = item ? item.activo === '1' || item.activo === 1 : true;

        document.getElementById('item-imagen-1').value = '';
        document.getElementById('item-imagen-2').value = '';
        document.getElementById('quitar-imagen-1').value = '0';
        document.getElementById('quitar-imagen-2').value = '0';
        setPreview(1, item ? imgUrl(item, 1) : null);
        setPreview(2, item ? imgUrl(item, 2) : null);

        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        modal.setAttribute('aria-hidden', 'true');
        form.reset();
        resetImagenes();
    }

    function tieneImagenPendiente() {
        const f1 = document.getElementById('item-imagen-1').files.length > 0;
        const f2 = document.getElementById('item-imagen-2').files.length > 0;
        const q1 = document.getElementById('quitar-imagen-1').value === '1';
        const q2 = document.getElementById('quitar-imagen-2').value === '1';
        const exist1 = itemActual && imgUrl(itemActual, 1) && !q1;
        const exist2 = itemActual && imgUrl(itemActual, 2) && !q2;
        return f1 || f2 || exist1 || exist2;
    }

    function bindFilePreview(inputId, slot) {
        document.getElementById(inputId).addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                setPreview(slot, e.target.result);
                document.getElementById('quitar-imagen-' + slot).value = '0';
            };
            reader.readAsDataURL(file);
        });
    }

    document.getElementById('btn-quitar-1').addEventListener('click', function () {
        document.getElementById('quitar-imagen-1').value = '1';
        document.getElementById('item-imagen-1').value = '';
        setPreview(1, null);
    });
    document.getElementById('btn-quitar-2').addEventListener('click', function () {
        document.getElementById('quitar-imagen-2').value = '1';
        document.getElementById('item-imagen-2').value = '';
        setPreview(2, null);
    });

    bindFilePreview('item-imagen-1', 1);
    bindFilePreview('item-imagen-2', 2);

    function render(items) {
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-neutral-500">Sin ítems en inventario.</td></tr>';
            return;
        }
        tbody.innerHTML = items.map(function (i) {
            const inactive = i.activo === '0' || i.activo === 0 ? ' opacity-50' : '';
            return '<tr class="' + inactive + '" data-item=\'' + JSON.stringify(i).replace(/'/g, '&#39;') + '\'>' +
                '<td>' + renderThumbs(i) + '</td>' +
                '<td class="font-bold">' + escapeHtml(i.codigo) + '</td>' +
                '<td>' + escapeHtml(i.descripcion) + '</td>' +
                '<td class="text-sm max-w-xs truncate" title="' + escapeHtml(i.caracteristicas) + '">' + escapeHtml(i.caracteristicas || '—') + '</td>' +
                '<td>' + money(i.costo) + '</td>' +
                '<td>' + money(i.precio_venta) + '</td>' +
                '<td>' + escapeHtml(i.proveedor || '—') + '</td>' +
                '<td class="text-right whitespace-nowrap">' +
                    '<button type="button" class="btn-link edit-item">Editar</button>' +
                    '<button type="button" class="btn-link text-brand-red delete-item ml-2">Eliminar</button>' +
                '</td></tr>';
        }).join('');
    }

    tbody.addEventListener('click', function (e) {
        const editBtn = e.target.closest('.edit-item');
        const delBtn = e.target.closest('.delete-item');
        const row = e.target.closest('tr[data-item]');
        if (!row) return;
        const item = JSON.parse(row.getAttribute('data-item'));

        if (editBtn) openModal(item);
        if (delBtn) {
            if (!confirm('¿Eliminar este ítem del inventario?')) return;
            fetch('api/inventario.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: item.id }),
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (!d.ok) throw new Error(d.error);
                showToast(d.message);
                load();
            }).catch(function (err) { showToast(err.message, 'error'); });
        }
    });

    function load() {
        fetch('api/inventario.php', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) throw new Error(d.error);
                if (d.base_url) baseUrl = d.base_url;
                render(d.items || []);
            })
            .catch(function () {
                tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-brand-red">Error al cargar inventario.</td></tr>';
            });
    }

    document.getElementById('btn-nuevo-item').addEventListener('click', function () { openModal(null); });
    modal.querySelectorAll('[data-close-modal]').forEach(function (b) {
        b.addEventListener('click', closeModal);
    });
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!tieneImagenPendiente()) {
            showToast('Sube al menos una imagen de referencia.', 'error');
            return;
        }

        const fd = new FormData(form);
        fd.set('activo', document.getElementById('item-activo').checked ? '1' : '0');

        fetch('api/inventario.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: fd,
        }).then(function (r) { return r.json(); }).then(function (d) {
            if (!d.ok) throw new Error(d.error);
            showToast(d.message);
            closeModal();
            load();
        }).catch(function (err) { showToast(err.message, 'error'); });
    });

    load();
})();
