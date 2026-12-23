(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const workspace = document.querySelector('[data-movements-workspace]');
        const form = document.querySelector('[data-expense-form]');
        if (!workspace || !form || !window.AppCore) return;

        ['#treasuryReceiptsTable', '#treasuryExpensesTable'].forEach((selector) => {
            const element = document.querySelector(selector);
            if (!element || !window.jQuery?.fn?.DataTable) return;
            window.jQuery(element).DataTable({
                pageLength: 10,
                autoWidth: false,
                order: [],
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    search: '', searchPlaceholder: 'Buscar movimiento…',
                    lengthMenu: 'Mostrar _MENU_ registros', info: '_START_–_END_ de _TOTAL_ registros',
                    emptyTable: '<div class="dt-empty-state"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i><strong>Aún no hay movimientos</strong><span>Los comprobantes y egresos aparecerán aquí cuando se registren.</span></div>',
                    zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><strong>No hay coincidencias</strong><span>Prueba otro término o ajusta las fechas seleccionadas.</span></div>',
                },
                dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
            });
        });

        const modal = window.bootstrap.Modal.getOrCreateInstance(document.querySelector('#expenseModal'));
        document.querySelector('#expenseModal')?.addEventListener('hidden.bs.modal', () => {
            form.reset();
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
        });
        const setBusy = (button, active, idle) => {
            button.disabled = active;
            button.innerHTML = active ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando…' : idle;
        };
        const showErrors = (errors = {}) => {
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
            Object.entries(errors).forEach(([key, messages]) => {
                const field = form.elements.namedItem(key);
                if (!field) return;
                field.classList.add('is-invalid');
                const feedback = field.closest('.form-field')?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
            });
        };

        document.querySelector('[data-open-expense]')?.addEventListener('click', () => {
            form.reset();
            const localDate = new Date();
            form.elements.namedItem('fecha_egreso').value = `${localDate.getFullYear()}-${String(localDate.getMonth() + 1).padStart(2, '0')}-${String(localDate.getDate()).padStart(2, '0')}`;
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            modal.show();
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('[data-expense-submit]');
            const idle = '<i class="fa-solid fa-check me-2"></i>Guardar egreso';
            const payload = Object.fromEntries([...form.elements].filter((field) => field.name)
                .map((field) => [field.name, field.value.trim() || null]));
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(workspace.dataset.expenseUrl, { method: 'POST', body: payload });
                window.AppCore.notify('success', result.title, result.message);
                modal.hide();
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(error.payload.errors);
                else if (error.status === 403 && window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Tesorería requiere Pro', text: error.message });
                else window.AppCore.notify('error', 'No se pudo guardar el egreso', error.message);
            } finally { setBusy(button, false, idle); }
        });

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-void-payment]');
            if (!button) return;
            const confirmed = await window.AppCore.confirm({
                title: '¿Anular recibo y comprobante?',
                text: `Se devolverá el saldo de las cuotas vinculadas al recibo ${button.dataset.label}.`,
                confirmText: 'Anular recibo',
            });
            if (!confirmed) return;
            const idle = button.innerHTML;
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(button.dataset.endpoint, { method: 'POST', body: {} });
                window.AppCore.notify('success', result.title, result.message);
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                if (error.status === 422 && window.Swal) await window.Swal.fire({ icon: 'error', title: error.payload?.title ?? 'No se puede anular', text: error.message });
                else if (error.status === 403 && window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Tesorería requiere Pro', text: error.message });
                else window.AppCore.notify('error', 'No se pudo anular el recibo', error.message);
            } finally { setBusy(button, false, idle); }
        });
    });
})();
