(function () {
    'use strict';

    const config = window.DASHBOARD_CONFIG || {};
    const apiBase = config.apiBase || 'api';
    const prioridadFilter = document.getElementById('filtro-prioridad');
    const solicitudesList = document.getElementById('solicitudes-list');
    const calendarEl = document.getElementById('calendar');
    const toastEl = document.getElementById('toast');
    const dayModal = document.getElementById('day-report-modal');
    const dayModalClose = document.getElementById('day-report-close');
    const dayReportContent = document.getElementById('day-report-content');
    const dayReportSubtitle = document.getElementById('day-report-subtitle');
    const solicitudPanel = document.getElementById('solicitud-panel');
    const formRespuesta = document.getElementById('form-respuesta');
    const panelEstado = document.getElementById('panel-estado');
    const panelAsignado = document.getElementById('panel-asignado');

    let calendar = null;
    let estadosMap = {};
    let resumenDias = {};
    let solicitudesCache = [];
    let solicitudActivaId = null;
    let operadoresCache = [];

    function showToast(message, type) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.className = 'toast toast-' + (type || 'success') + ' is-visible';
        clearTimeout(showToast._timer);
        showToast._timer = setTimeout(function () {
            toastEl.classList.remove('is-visible');
        }, 3200);
    }

    function prioridadActual() {
        return prioridadFilter ? prioridadFilter.value : '';
    }

    function buildQuery(params) {
        const qs = new URLSearchParams();
        Object.keys(params).forEach(function (key) {
            if (params[key]) qs.set(key, params[key]);
        });
        const str = qs.toString();
        return str ? '?' + str : '';
    }

    function escapeHtml(str) {
        if (str == null) return '';
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    function formatFecha(iso) {
        if (!iso) return '—';
        return new Date(iso).toLocaleString('es-VE', { dateStyle: 'short', timeStyle: 'short' });
    }

    function categoriaSidebar(estado) {
        if (estado === 'nueva') return 'recibida';
        if (['contactada', 'en_negociacion', 'propuesta_enviada', 'cerrada_ganada'].indexOf(estado) >= 0) return 'atendida';
        return 'no-atendida';
    }

    /* ── Calendario ── */

    function renderDayCounts(dateStr) {
        const data = resumenDias[dateStr] || { recibidas: 0, atendidas: 0, no_atendidas: 0 };
        const total = data.recibidas + data.atendidas + data.no_atendidas;
        if (total === 0) return '';

        return (
            '<div class="day-counts" aria-label="Solicitudes del día">' +
                '<span class="day-count day-count-recibidas" title="Recibidas">' + data.recibidas + '</span>' +
                '<span class="day-count day-count-atendidas" title="Atendidas">' + data.atendidas + '</span>' +
                '<span class="day-count day-count-no-atendidas" title="No atendidas">' + data.no_atendidas + '</span>' +
            '</div>'
        );
    }

    function pintarCeldasCalendario() {
        if (!calendarEl) return;
        calendarEl.querySelectorAll('[data-date]').forEach(function (cell) {
            const dateStr = cell.getAttribute('data-date');
            const wrap = cell.querySelector('.day-counts-wrap');
            if (wrap) wrap.innerHTML = renderDayCounts(dateStr);
        });
    }

    function cargarResumenCalendario(start, end) {
        return fetch(apiBase + '/events.php' + buildQuery({
            prioridad: prioridadActual(),
            start: start,
            end: end,
        }), { credentials: 'same-origin' })
            .then(function (r) {
                return r.text().then(function (text) {
                    try {
                        return { ok: r.ok, data: text ? JSON.parse(text) : null };
                    } catch (e) {
                        throw new Error('Respuesta inválida del servidor (HTTP ' + r.status + ').');
                    }
                });
            })
            .then(function (result) {
                if (!result.ok || !result.data || !result.data.ok) {
                    throw new Error((result.data && result.data.error) ? result.data.error : 'Error');
                }
                resumenDias = result.data.resumen || {};
                pintarCeldasCalendario();
            })
            .catch(function () {
                showToast('No se pudo cargar el resumen del calendario.', 'error');
            });
    }

    function initCalendar() {
        if (!calendarEl || typeof FullCalendar === 'undefined') return;

        calendar = new FullCalendar.Calendar(calendarEl, {
            locale: 'es',
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth',
            },
            height: 'auto',
            fixedWeekCount: false,
            dayMaxEvents: 0,
            dateClick: function (info) { abrirReporteDia(info.dateStr); },
            datesSet: function (info) {
                cargarResumenCalendario(info.startStr, info.endStr);
            },
            dayCellDidMount: function (info) {
                info.el.setAttribute('data-date', info.dateStr);
                const frame = info.el.querySelector('.fc-daygrid-day-frame');
                if (frame) {
                    const wrap = document.createElement('div');
                    wrap.className = 'day-counts-wrap';
                    wrap.innerHTML = renderDayCounts(info.dateStr);
                    frame.appendChild(wrap);
                }
            },
        });

        calendar.render();
    }

    /* ── Listado lateral ── */

    function renderSolicitudesList(solicitudes) {
        if (!solicitudesList) return;

        solicitudesCache = solicitudes;

        if (!solicitudes.length) {
            solicitudesList.innerHTML = '<p class="text-sm text-neutral-400 text-center py-8 px-3">No hay solicitudes.</p>';
            return;
        }

        solicitudesList.innerHTML = solicitudes.map(function (s) {
            const active = solicitudActivaId === s.id ? ' is-active' : '';
            return (
                '<button type="button" class="sidebar-item' + active + '" data-id="' + s.id + '">' +
                    '<div class="sidebar-item-codigo">' + escapeHtml(s.codigo) + '</div>' +
                    '<div class="sidebar-item-empresa">' + escapeHtml(s.nombre_empresa) + '</div>' +
                    '<div class="sidebar-item-meta">' +
                        '<span class="prioridad-badge prioridad-' + s.prioridad + '">' + escapeHtml(s.prioridad_label) + '</span>' +
                        '<span class="sidebar-item-estado">' + escapeHtml(s.estado_label) + '</span>' +
                    '</div>' +
                '</button>'
            );
        }).join('');
    }

    function cargarSolicitudes() {
        if (!solicitudesList) return;

        solicitudesList.innerHTML = '<div class="skeleton h-16 w-full m-3"></div>';

        return fetch(apiBase + '/solicitudes.php' + buildQuery({ prioridad: prioridadActual() }), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.error || 'Error');
                estadosMap = data.estados || {};
                renderSolicitudesList(data.solicitudes || []);
            })
            .catch(function () {
                solicitudesList.innerHTML = '<p class="text-brand-red text-sm text-center py-6">Error al cargar.</p>';
            });
    }

    function marcarActivaEnLista(id) {
        if (!solicitudesList) return;
        solicitudesList.querySelectorAll('.sidebar-item').forEach(function (el) {
            el.classList.toggle('is-active', parseInt(el.dataset.id, 10) === id);
        });
    }

    /* ── Panel detalle ── */

    function renderHistorial(interacciones) {
        const container = document.getElementById('panel-historial');
        if (!container) return;

        if (!interacciones || !interacciones.length) {
            container.innerHTML = '<p class="text-sm text-neutral-400 text-center py-8">Sin interacciones registradas.</p>';
            return;
        }

        container.innerHTML = interacciones.map(function (i) {
            const clase = i.lado === 'cliente' ? 'historial-item--cliente' : 'historial-item--empresa';
            return (
                '<article class="historial-item ' + clase + '">' +
                    '<div class="historial-item-header">' +
                        '<span class="historial-item-lado">' + escapeHtml(i.lado_label) + '</span>' +
                        '<time class="text-xs text-neutral-400">' + formatFecha(i.created_at) + '</time>' +
                    '</div>' +
                    '<p class="historial-item-asunto">' + escapeHtml(i.asunto || i.tipo) + '</p>' +
                    '<p class="historial-item-mensaje">' + escapeHtml(i.mensaje) + '</p>' +
                    '<p class="historial-item-footer">' +
                        escapeHtml(i.canal) + ' · ' + escapeHtml(i.tipo) + ' · ' + escapeHtml(i.realizado_por) +
                        (i.resultado ? ' · ' + escapeHtml(i.resultado) : '') +
                    '</p>' +
                '</article>'
            );
        }).join('');

        container.scrollTop = container.scrollHeight;
    }

    function tituloEstado(nombre) {
        if (!nombre) return '';
        return nombre.charAt(0) + nombre.slice(1).toLowerCase();
    }

    function llenarSelectOperadores(selectEl, asignadoId) {
        if (!selectEl) return;
        if (!config.esGeneral) {
            selectEl.classList.add('hidden');
            return;
        }
        selectEl.classList.remove('hidden');
        let html = '<option value="">Sin asignar</option>';
        operadoresCache.forEach(function (op) {
            if (op.rol === 'admin_regional' || op.rol === 'admin_general') {
                const sel = asignadoId && parseInt(asignadoId, 10) === op.id ? ' selected' : '';
                const region = op.estado_nombre ? ' (' + tituloEstado(op.estado_nombre) + ')' : '';
                html += '<option value="' + op.id + '"' + sel + '>' + escapeHtml(op.nombre + region) + '</option>';
            }
        });
        selectEl.innerHTML = html;
        selectEl.dataset.asignado = asignadoId ? String(asignadoId) : '';
    }

    function cargarOperadores() {
        return fetch(apiBase + '/operadores.php', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.ok) operadoresCache = data.operadores || [];
            })
            .catch(function () { operadoresCache = []; });
    }

    function asignarOperador(id, usuarioId, selectEl) {
        selectEl.classList.add('is-loading');
        fetch(apiBase + '/asignar-solicitud.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, usuario_id: usuarioId || null }),
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.error || 'Error');
                selectEl.dataset.asignado = usuarioId ? String(usuarioId) : '';
                showToast(data.message || 'Asignación actualizada.');
                if (data.solicitud) renderPanelDetalle(data.solicitud);
                cargarSolicitudes();
            })
            .catch(function (err) {
                showToast(err.message || 'No se pudo asignar.', 'error');
                selectEl.value = selectEl.dataset.asignado || '';
            })
            .finally(function () { selectEl.classList.remove('is-loading'); });
    }

    function llenarSelectEstado(selectEl, estadoActual) {
        if (!selectEl) return;
        selectEl.innerHTML = Object.keys(estadosMap).map(function (key) {
            const sel = key === estadoActual ? ' selected' : '';
            return '<option value="' + key + '"' + sel + '>' + estadosMap[key] + '</option>';
        }).join('');
        selectEl.dataset.estado = estadoActual;
    }

    function renderPanelDetalle(s) {
        solicitudActivaId = s.id;
        marcarActivaEnLista(s.id);

        document.getElementById('panel-codigo').textContent = s.codigo;
        document.getElementById('panel-empresa').textContent = s.nombre_empresa;

        const prioridadEl = document.getElementById('panel-prioridad');
        prioridadEl.className = 'prioridad-badge prioridad-' + s.prioridad;
        prioridadEl.textContent = s.prioridad_label;

        llenarSelectEstado(panelEstado, s.estado);
        llenarSelectOperadores(panelAsignado, s.asignado_usuario_id);

        document.getElementById('panel-datos').innerHTML =
            '<div><dt>Contacto</dt><dd>' + escapeHtml(s.nombre_contacto) + '</dd></div>' +
            '<div><dt>Correo</dt><dd><a href="mailto:' + escapeHtml(s.correo) + '" class="text-brand-red hover:underline">' + escapeHtml(s.correo) + '</a></dd></div>' +
            '<div><dt>Teléfono</dt><dd>' + escapeHtml(s.telefono) + '</dd></div>' +
            '<div><dt>Nómina</dt><dd>' + escapeHtml(s.tamano_nomina_label) + '</dd></div>' +
            '<div><dt>Estado / región</dt><dd>' + escapeHtml(s.estado_nombre ? tituloEstado(s.estado_nombre) : '—') + '</dd></div>' +
            '<div><dt>Operador</dt><dd>' + escapeHtml(s.asignado_nombre || 'Sin asignar') + '</dd></div>' +
            '<div><dt>Recibida</dt><dd>' + formatFecha(s.created_at) + '</dd></div>' +
            '<div><dt>Próximo seguimiento</dt><dd>' + formatFecha(s.proximo_seguimiento) + '</dd></div>';

        const reqBlock = document.getElementById('panel-requerimiento');
        if (s.comentarios) {
            reqBlock.classList.remove('hidden');
            document.getElementById('panel-comentarios').textContent = s.comentarios;
        } else {
            reqBlock.classList.add('hidden');
        }

        if (formRespuesta) {
            formRespuesta.dataset.solicitudId = String(s.id);
            document.getElementById('resp-asunto').placeholder = 'Respuesta a ' + s.codigo;
        }

        renderHistorial(s.interacciones);
        solicitudPanel.classList.remove('hidden');
        solicitudPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function seleccionarSolicitud(id) {
        solicitudPanel.classList.remove('hidden');
        document.getElementById('panel-historial').innerHTML = '<div class="skeleton h-24 w-full"></div>';

        fetch(apiBase + '/solicitud.php' + buildQuery({ id: id }), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.error || 'Error');
                if (data.estados) estadosMap = data.estados;
                renderPanelDetalle(data.solicitud);
            })
            .catch(function (err) {
                showToast(err.message || 'No se pudo cargar la solicitud.', 'error');
            });
    }

    function enviarRespuesta(e) {
        e.preventDefault();
        const id = parseInt(formRespuesta.dataset.solicitudId || '0', 10);
        if (!id) return;

        const btn = document.getElementById('btn-enviar-respuesta');
        btn.disabled = true;
        btn.textContent = 'Enviando…';

        const payload = {
            id: id,
            canal: document.getElementById('resp-canal').value,
            resultado: document.getElementById('resp-resultado').value,
            asunto: document.getElementById('resp-asunto').value,
            mensaje: document.getElementById('resp-mensaje').value,
            proxima_accion: document.getElementById('resp-proxima').value,
            fecha_proxima_accion: document.getElementById('resp-fecha').value,
        };

        fetch(apiBase + '/responder.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.error || 'Error');
                showToast(data.message || 'Respuesta registrada.');
                formRespuesta.reset();
                renderPanelDetalle(data.solicitud);
                cargarSolicitudes();
                refrescarCalendario();
            })
            .catch(function (err) {
                showToast(err.message || 'Error al registrar respuesta.', 'error');
            })
            .finally(function () {
                btn.disabled = false;
                btn.textContent = 'Registrar respuesta';
            });
    }

    function actualizarEstado(id, estado, selectEl) {
        selectEl.classList.add('is-loading');

        fetch(apiBase + '/actualizar-estado.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, estado: estado }),
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.error || 'Error');
                selectEl.dataset.estado = data.solicitud.estado;
                showToast(data.message || 'Estado actualizado.');
                refrescarCalendario();
                cargarSolicitudes().then(function () {
                    if (solicitudActivaId === id) seleccionarSolicitud(id);
                });
            })
            .catch(function (err) {
                showToast(err.message || 'No se pudo actualizar el estado.', 'error');
                selectEl.value = selectEl.dataset.estado;
            })
            .finally(function () {
                selectEl.classList.remove('is-loading');
            });
    }

    /* ── Reporte del día ── */

    function renderSolicitudCard(s, opts) {
        opts = opts || {};
        let extra = '';

        if (opts.mostrarRegistro && s.registro_recepcion) {
            extra += '<details class="report-details mt-2"><summary class="report-details-summary">Ver registro</summary>' +
                '<pre class="report-pre">' + escapeHtml(s.registro_recepcion.mensaje) + '</pre></details>';
        }
        if (opts.mostrarRespuestas && s.respuestas && s.respuestas.length) {
            extra += '<details class="report-details mt-2"><summary class="report-details-summary">Ver respuestas (' + s.respuestas.length + ')</summary><ul class="report-respuestas">' +
                s.respuestas.map(function (r) {
                    return '<li class="report-respuesta-item"><p class="text-sm whitespace-pre-wrap">' + escapeHtml(r.mensaje) + '</p></li>';
                }).join('') + '</ul></details>';
        }

        return (
            '<article class="report-card">' +
                '<button type="button" class="text-left w-full solicitud-select-btn font-bold hover:text-brand-red" data-id="' + s.id + '">' + escapeHtml(s.codigo) + '</button>' +
                '<p class="font-semibold text-sm">' + escapeHtml(s.nombre_empresa) + '</p>' +
                '<dl class="report-meta">' +
                    '<div><dt>Contacto</dt><dd>' + escapeHtml(s.nombre_contacto) + '</dd></div>' +
                    '<div><dt>Estado</dt><dd>' + escapeHtml(s.estado_label) + '</dd></div>' +
                '</dl>' + extra +
            '</article>'
        );
    }

    function renderBloque(titulo, clase, items, opts) {
        const vacio = !items.length
            ? '<p class="text-sm text-neutral-400 py-4 text-center">Sin solicitudes.</p>'
            : items.map(function (s) { return renderSolicitudCard(s, opts); }).join('');

        return '<section class="report-block report-block-' + clase + '">' +
            '<header class="report-block-header"><h4>' + titulo + '</h4><span class="report-block-count">' + items.length + '</span></header>' +
            '<div class="report-block-body space-y-3">' + vacio + '</div></section>';
    }

    function abrirReporteDia(fecha) {
        if (!dayModal || !dayReportContent) return;

        dayModal.setAttribute('aria-hidden', 'false');
        if (dayReportSubtitle) dayReportSubtitle.textContent = 'Cargando…';
        dayReportContent.innerHTML = '<div class="skeleton h-40 w-full"></div>';

        fetch(apiBase + '/reporte-dia.php' + buildQuery({ fecha: fecha, prioridad: prioridadActual() }), { credentials: 'same-origin' })
            .then(function (r) {
                return r.text().then(function (text) {
                    try {
                        return { ok: r.ok, data: text ? JSON.parse(text) : null };
                    } catch (e) {
                        throw new Error('Respuesta inválida del servidor (HTTP ' + r.status + ').');
                    }
                });
            })
            .then(function (result) {
                var data = result.data;
                if (!result.ok || !data || !data.ok) {
                    throw new Error((data && data.error) ? data.error : 'Error al cargar el reporte');
                }
                const r = data.reporte;
                if (dayReportSubtitle) {
                    dayReportSubtitle.textContent = r.fecha_label + ' — ' +
                        r.totales.recibidas + ' recibidas · ' + r.totales.atendidas + ' atendidas · ' + r.totales.por_atender + ' por atender';
                }
                const b = r.bloques;
                dayReportContent.innerHTML =
                    '<div class="grid lg:grid-cols-3 gap-4">' +
                    renderBloque('Recibidas', 'recibidas', b.recibidas, { mostrarRegistro: true }) +
                    renderBloque('Atendidas', 'atendidas', b.atendidas, { mostrarRespuestas: true }) +
                    renderBloque('Por atender', 'por-atender', b.por_atender, { mostrarRegistro: true }) +
                    '</div>';

                dayReportContent.querySelectorAll('.solicitud-select-btn').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        closeDayModal();
                        seleccionarSolicitud(parseInt(btn.dataset.id, 10));
                    });
                });
            })
            .catch(function (err) {
                dayReportContent.innerHTML = '<p class="text-brand-red text-center py-8">' + escapeHtml(err.message) + '</p>';
            });
    }

    function closeDayModal() {
        if (dayModal) dayModal.setAttribute('aria-hidden', 'true');
    }

    function refrescarCalendario() {
        if (!calendar) return;
        const view = calendar.view;
        cargarResumenCalendario(view.activeStart.toISOString(), view.activeEnd.toISOString());
    }

    function refrescar() {
        cargarSolicitudes();
        refrescarCalendario();
        if (solicitudActivaId) seleccionarSolicitud(solicitudActivaId);
    }

    /* ── Eventos ── */

    if (prioridadFilter) prioridadFilter.addEventListener('change', refrescar);

    if (solicitudesList) {
        solicitudesList.addEventListener('click', function (e) {
            const item = e.target.closest('.sidebar-item');
            if (!item) return;
            seleccionarSolicitud(parseInt(item.dataset.id, 10));
        });
    }

    if (panelEstado) {
        panelEstado.addEventListener('change', function () {
            const id = solicitudActivaId;
            const estado = panelEstado.value;
            if (id && estado !== panelEstado.dataset.estado) {
                actualizarEstado(id, estado, panelEstado);
            }
        });
    }

    if (panelAsignado) {
        panelAsignado.addEventListener('change', function () {
            const id = solicitudActivaId;
            const uid = panelAsignado.value;
            const prev = panelAsignado.dataset.asignado || '';
            if (id && uid !== prev) {
                asignarOperador(id, uid ? parseInt(uid, 10) : null, panelAsignado);
            }
        });
    }

    if (formRespuesta) formRespuesta.addEventListener('submit', enviarRespuesta);

    if (dayModalClose) dayModalClose.addEventListener('click', closeDayModal);
    if (dayModal) {
        dayModal.addEventListener('click', function (e) {
            if (e.target === dayModal) closeDayModal();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDayModal();
    });

    initCalendar();
    cargarOperadores().then(cargarSolicitudes);
})();
