(function () {
    const script = document.currentScript;
    const apiUrl = script
        ? new URL('api/submit-solicitud.php', script.src).href
        : 'api/submit-solicitud.php';
    const estadosUrl = script
        ? new URL('api/estados.php', script.src).href
        : 'api/estados.php';

    const form = document.getElementById('cotizar-form');
    const errorsBox = document.getElementById('form-errors');
    const successBox = document.getElementById('form-success');
    const submitBtn = document.getElementById('form-submit-btn');
    const submitLabel = document.getElementById('form-submit-label');
    const submitSpinner = document.getElementById('form-submit-spinner');

    if (!form || !errorsBox || !submitBtn) return;

    const estadoSelect = document.getElementById('estadoId');

    const escapeHtml = (str) =>
        String(str)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');

    const showErrors = (errors) => {
        if (successBox) successBox.classList.add('hidden');
        const items = errors.map((e) => `<li>${escapeHtml(e)}</li>`).join('');
        errorsBox.innerHTML = `<ul class="list-disc pl-5">${items}</ul>`;
        errorsBox.classList.remove('hidden');
    };

    function cargarEstados() {
        if (!estadoSelect) return;
        fetch(estadosUrl)
            .then(function (r) {
                return r.text().then(function (text) {
                    var data = null;
                    if (text) {
                        try {
                            data = JSON.parse(text);
                        } catch (parseErr) {
                            throw new Error('Respuesta inválida del servidor (HTTP ' + r.status + ').');
                        }
                    } else if (!r.ok) {
                        throw new Error('El servidor respondió vacío (HTTP ' + r.status + '). Revise .env o config.local.php en producción.');
                    }
                    return { ok: r.ok, data: data };
                });
            })
            .then(function (result) {
                var data = result.data;
                if (!result.ok || !data || !data.ok || !data.estados || !data.estados.length) {
                    var msg = (data && data.detail) ? data.detail : ((data && data.error) ? data.error : 'No se pudieron cargar los estados');
                    throw new Error(msg);
                }
                estadoSelect.innerHTML = '<option value="">Seleccionar estado...</option>' +
                    data.estados.map(function (e) {
                        var nombre = e.nombre.charAt(0) + e.nombre.slice(1).toLowerCase();
                        return '<option value="' + e.id + '">' + escapeHtml(nombre) + '</option>';
                    }).join('');
            })
            .catch(function (err) {
                estadoSelect.innerHTML = '<option value="">Error al cargar estados</option>';
                showErrors(['No se pudieron cargar los estados. ' + (err.message || 'Revise la configuración de la base de datos en el servidor.')]);
            });
    }

    cargarEstados();

    const setLoading = (loading) => {
        submitBtn.disabled = loading;
        submitBtn.classList.toggle('opacity-70', loading);
        submitBtn.classList.toggle('cursor-not-allowed', loading);
        if (submitLabel) submitLabel.classList.toggle('hidden', loading);
        if (submitSpinner) submitSpinner.classList.toggle('hidden', !loading);
    };

    const showSuccess = (codigoSolicitud) => {
        errorsBox.classList.add('hidden');
        if (successBox) {
            const codigoHtml = codigoSolicitud
                ? `<p class="text-slate-300">Código de seguimiento: <strong class="text-white">${escapeHtml(codigoSolicitud)}</strong></p>`
                : '';
            successBox.innerHTML = `
                <i data-lucide="check-circle" class="w-8 h-8 text-brand-red mx-auto"></i>
                <p class="font-bold text-base">¡Solicitud recibida con éxito!</p>
                <p class="text-slate-300">Hemos recibido tu información y te contactaremos en breve para coordinar tu evaluación.</p>
                ${codigoHtml}
            `;
            successBox.classList.remove('hidden');
            successBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }
    };

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        errorsBox.classList.add('hidden');
        if (successBox) successBox.classList.add('hidden');

        const nombreEmpresa = document.getElementById('nombreEmpresa');
        const nombreContacto = document.getElementById('nombreContacto');
        const tamanoNomina = document.getElementById('tamanoNomina');
        const estadoId = document.getElementById('estadoId');
        const telefono = document.getElementById('telefono');
        const correo = document.getElementById('correo');
        const comentarios = document.getElementById('comentariosAdicionales');

        const errors = [];
        const emailOk = /^\S+@\S+\.\S+$/.test((correo.value || '').trim());
        const telefonoDigits = (telefono.value || '').replace(/\D/g, '');

        if (!nombreEmpresa.value.trim()) errors.push('El nombre de la empresa es obligatorio.');
        if (!nombreContacto.value.trim()) errors.push('El nombre y cargo del contacto es obligatorio.');
        if (!tamanoNomina.value) errors.push('Selecciona el tamaño estimado de la nómina.');
        if (!estadoId || !estadoId.value) errors.push('Selecciona el estado o región de la empresa.');
        if (!telefono.value.trim() || telefonoDigits.length < 8) {
            errors.push('Ingresa un teléfono válido (mínimo 8 dígitos).');
        }
        if (!correo.value.trim() || !emailOk) errors.push('Ingresa un correo institucional válido.');

        const comentariosValue = (comentarios?.value || '').trim();
        if (comentariosValue) {
            if (comentariosValue.length < 20) {
                errors.push('Si deseas dejar comentarios, agrega al menos 20 caracteres.');
            }
            if (comentariosValue.length > 500) {
                errors.push('Los comentarios no pueden superar 500 caracteres.');
            }
        }

        if (errors.length) {
            showErrors(errors);
            return;
        }

        const payload = {
            nombreEmpresa: nombreEmpresa.value.trim(),
            contacto: nombreContacto.value.trim(),
            tamanoNomina: tamanoNomina.value,
            estadoId: parseInt(estadoId.value, 10),
            telefono: telefono.value.trim(),
            correo: correo.value.trim(),
            comentariosAdicionales: comentariosValue || null,
        };

        setLoading(true);

        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        })
            .then(async (response) => {
                const contentType = response.headers.get('content-type') || '';
                const data = contentType.includes('application/json')
                    ? await response.json().catch(() => ({}))
                    : {};

                if (!contentType.includes('application/json')) {
                    throw {
                        type: 'general',
                        message: 'El servidor no respondió correctamente. Comprueba que accedes por la URL del sitio (no abriendo el archivo HTML directamente).',
                    };
                }

                if (!response.ok || !data.ok) {
                    if (Array.isArray(data.errors) && data.errors.length) {
                        throw { type: 'validation', errors: data.errors };
                    }
                    throw {
                        type: 'general',
                        message: data.error || 'No se pudo enviar la solicitud. Intenta nuevamente.',
                    };
                }
                return data;
            })
            .then((data) => {
                form.reset();
                showSuccess(data.codigo || '');
            })
            .catch((err) => {
                if (err?.type === 'validation' && Array.isArray(err.errors)) {
                    showErrors(err.errors);
                    return;
                }
                showErrors([err?.message || 'Ocurrió un error inesperado.']);
            })
            .finally(() => {
                setLoading(false);
            });
    });
})();
