(function () {
    'use strict';

    if (!window.USUARIOS_PAGE) return;

    const tbody = document.getElementById('usuarios-body');
    const modal = document.getElementById('modal-usuario');
    const form = document.getElementById('form-usuario');
    const toast = document.getElementById('toast');
    const rolSelect = document.getElementById('usuario-rol');
    const estadoSelect = document.getElementById('usuario-estado');
    const wrapEstado = document.getElementById('wrap-estado-usuario');
    let estadosCache = [];

    function tituloEstado(nombre) {
        if (!nombre) return '';
        return nombre.charAt(0) + nombre.slice(1).toLowerCase();
    }

    function cargarEstados() {
        return fetch('api/estados.php', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) throw new Error(d.error);
                estadosCache = d.estados || [];
                var html = '<option value="">Seleccionar estado...</option>';
                estadosCache.forEach(function (e) {
                    html += '<option value="' + e.id + '">' + escapeHtml(tituloEstado(e.nombre)) + '</option>';
                });
                estadoSelect.innerHTML = html;
            });
    }

    function toggleEstadoField() {
        var esRegional = rolSelect.value === 'admin_regional';
        wrapEstado.classList.toggle('hidden', !esRegional);
        estadoSelect.required = esRegional;
    }

    rolSelect.addEventListener('change', toggleEstadoField);

    function showToast(msg, type) {
        if (!toast) return;
        toast.textContent = msg;
        toast.className = 'toast toast-' + (type || 'success') + ' is-visible';
        setTimeout(function () { toast.classList.remove('is-visible'); }, 3000);
    }

    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function notifBadges(u) {
        const badges = [];
        if (u.notif_email) badges.push('Email');
        if (u.notif_telegram) badges.push('Telegram');
        if (u.notif_push) badges.push('Push');
        return badges.join(', ') || '—';
    }

    function openModal(usuario) {
        document.getElementById('usuario-id').value = usuario ? usuario.id : '';
        document.getElementById('modal-usuario-titulo').textContent = usuario ? 'Editar usuario' : 'Nuevo usuario';
        document.getElementById('usuario-username').value = usuario ? usuario.username : '';
        document.getElementById('usuario-password').value = '';
        document.getElementById('usuario-password').required = !usuario;
        document.getElementById('pwd-hint').textContent = usuario ? '(dejar vacío para no cambiar)' : '(mín. 8)';
        document.getElementById('usuario-nombre').value = usuario ? usuario.nombre : '';
        document.getElementById('usuario-email').value = usuario ? usuario.email : '';
        document.getElementById('usuario-telefono').value = usuario ? (usuario.telefono || '') : '';
        document.getElementById('usuario-rol').value = usuario ? usuario.rol : 'admin_regional';
        document.getElementById('usuario-estado').value = usuario && usuario.estado_id ? String(usuario.estado_id) : '';
        toggleEstadoField();
        document.getElementById('usuario-telegram').value = usuario ? (usuario.telegram_chat_id || '') : '';
        document.getElementById('usuario-notif-email').checked = usuario ? usuario.notif_email : true;
        document.getElementById('usuario-notif-telegram').checked = usuario ? usuario.notif_telegram : true;
        document.getElementById('usuario-notif-push').checked = usuario ? usuario.notif_push : true;
        document.getElementById('usuario-activo').checked = usuario ? usuario.activo : true;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
    }

    function cargarUsuarios() {
        fetch('api/usuarios.php', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) throw new Error(d.error);
                const list = d.usuarios || [];
                if (!list.length) {
                    tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-neutral-500">No hay usuarios registrados.</td></tr>';
                    return;
                }
                tbody.innerHTML = list.map(function (u) {
                    return '<tr>' +
                        '<td class="font-bold">' + escapeHtml(u.username) + '</td>' +
                        '<td>' + escapeHtml(u.nombre) + '</td>' +
                        '<td><span class="estado-badge">' + escapeHtml(u.rol_label) + '</span></td>' +
                        '<td>' + escapeHtml(u.estado_nombre ? tituloEstado(u.estado_nombre) : '—') + '</td>' +
                        '<td class="text-sm"><div>' + escapeHtml(u.email) + '</div>' +
                            (u.telefono ? '<div class="text-neutral-500">' + escapeHtml(u.telefono) + '</div>' : '') + '</td>' +
                        '<td class="text-xs">' + escapeHtml(notifBadges(u)) + '</td>' +
                        '<td>' + (u.activo ? '<span class="text-green-700 font-bold">Activo</span>' : '<span class="text-neutral-400">Inactivo</span>') + '</td>' +
                        '<td class="text-right space-x-2">' +
                            '<button type="button" class="btn-link btn-editar" data-id="' + u.id + '">Editar</button>' +
                            '<button type="button" class="btn-link text-brand-red btn-eliminar" data-id="' + u.id + '">Eliminar</button>' +
                        '</td>' +
                    '</tr>';
                }).join('');

                let cache = list;
                tbody.querySelectorAll('.btn-editar').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const id = parseInt(btn.dataset.id, 10);
                        const u = cache.find(function (x) { return x.id === id; });
                        if (u) openModal(u);
                    });
                });
                tbody.querySelectorAll('.btn-eliminar').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const id = parseInt(btn.dataset.id, 10);
                        if (!confirm('¿Eliminar este usuario?')) return;
                        fetch('api/usuarios.php', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'delete', id: id }),
                        }).then(function (r) { return r.json(); }).then(function (d) {
                            if (!d.ok) throw new Error(d.error);
                            showToast(d.message);
                            cargarUsuarios();
                        }).catch(function (err) { showToast(err.message, 'error'); });
                    });
                });
            })
            .catch(function () {
                tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-brand-red">Error al cargar usuarios.</td></tr>';
            });
    }

    document.getElementById('btn-nuevo-usuario').addEventListener('click', function () { openModal(null); });
    document.getElementById('modal-usuario-cerrar').addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const id = parseInt(document.getElementById('usuario-id').value, 10) || 0;
        const payload = {
            id: id || undefined,
            usuario: {
                username: document.getElementById('usuario-username').value,
                password: document.getElementById('usuario-password').value,
                nombre: document.getElementById('usuario-nombre').value,
                email: document.getElementById('usuario-email').value,
                telefono: document.getElementById('usuario-telefono').value,
                rol: document.getElementById('usuario-rol').value,
                estado_id: document.getElementById('usuario-rol').value === 'admin_regional'
                    ? document.getElementById('usuario-estado').value
                    : null,
                telegram_chat_id: document.getElementById('usuario-telegram').value,
                notif_email: document.getElementById('usuario-notif-email').checked,
                notif_telegram: document.getElementById('usuario-notif-telegram').checked,
                notif_push: document.getElementById('usuario-notif-push').checked,
                activo: document.getElementById('usuario-activo').checked,
            },
        };

        fetch('api/usuarios.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        }).then(function (r) { return r.json(); }).then(function (d) {
            if (!d.ok) throw new Error(d.error);
            showToast(d.message);
            closeModal();
            cargarUsuarios();
        }).catch(function (err) { showToast(err.message, 'error'); });
    });

    cargarEstados().then(function () {
        toggleEstadoField();
        cargarUsuarios();
    });
})();
