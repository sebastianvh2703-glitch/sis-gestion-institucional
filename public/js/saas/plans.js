(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        if (!window.AppCore) return;
        document.querySelectorAll('[data-plan-form]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = form.querySelector('[data-plan-submit]');
                const idle = '<i class="fa-solid fa-floppy-disk me-2"></i>Guardar plan';
                const formData = new FormData(form);
                const body = Object.fromEntries(formData.entries());
                body.modulos_habilitados = formData.getAll('modulos_habilitados[]');
                body.marca_blanca = body.marca_blanca === '1';
                body.activo = formData.has('activo');
                button.disabled = true;
                button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Guardando…';
                try {
                    const result = await window.AppCore.request(form.dataset.endpoint, { method: 'PUT', body });
                    window.AppCore.notify('success', result.title, result.message);
                } catch (error) {
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo guardar el plan', error.message);
                } finally {
                    button.disabled = false;
                    button.innerHTML = idle;
                }
            });
        });
    });
})();
