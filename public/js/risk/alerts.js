(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        if (!window.AppCore) return;
        const scanButton = document.querySelector('[data-run-risk-scan]');
        const form = document.querySelector('[data-risk-form]');
        const modalElement = document.querySelector('#riskFollowupModal');
        const modal = modalElement ? bootstrap.Modal.getOrCreateInstance(modalElement) : null;
        const setBusy = (button, busy, idle) => {
            button.disabled = busy;
            button.innerHTML = busy ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando…' : idle;
        };

        scanButton?.addEventListener('click', async () => {
            const idle = '<i class="fa-solid fa-wand-magic-sparkles me-2"></i>Ejecutar escaneo determinista';
            setBusy(scanButton, true, idle);
            try {
                const result = await window.AppCore.request(scanButton.dataset.endpoint, { method: 'POST', body: {} });
                window.AppCore.notify('success', result.title, result.message);
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo ejecutar el análisis', error.message);
            } finally { setBusy(scanButton, false, idle); }
        });

        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-edit-risk]');
            if (!button || !form || !modal) return;
            form.elements.namedItem('alerta_id').value = button.dataset.id;
            form.elements.namedItem('estado_atencion').value = button.dataset.state;
            form.elements.namedItem('responsable_atencion_id').value = button.dataset.responsible;
            let factors = {};
            try { factors = JSON.parse(button.dataset.factors || '{}'); } catch { /* JSON legado inválido: se muestra vacío. */ }
            form.querySelector('[data-risk-factors]').textContent = JSON.stringify(factors, null, 2);
            modal.show();
        });

        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('[data-risk-save]');
            const idle = '<i class="fa-solid fa-check me-2"></i>Guardar seguimiento';
            const alertId = form.elements.namedItem('alerta_id').value;
            const responsible = form.elements.namedItem('responsable_atencion_id').value;
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(`${form.dataset.updateBase}/${alertId}`, {
                    method: 'PATCH',
                    body: {
                        estado_atencion: form.elements.namedItem('estado_atencion').value,
                        responsable_atencion_id: responsible || null,
                    },
                });
                window.AppCore.notify('success', result.title, result.message);
                modal.hide();
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo actualizar', error.message);
            } finally { setBusy(button, false, idle); }
        });
    });
})();
