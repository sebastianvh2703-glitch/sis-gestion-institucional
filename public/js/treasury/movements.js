(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const workspace = document.querySelector('[data-movements-workspace]');
        const form = document.querySelector('[data-expense-form]');
        if (!workspace || !form || !window.AppCore) return;

        const escapeHtml = (value = '') => String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[character]);
        const formatMoney = (value) => Number(value ?? 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const receiptStates = {
            aceptado: ['Aceptado', 'bg-success-subtle text-success'],
            rechazado: ['Rechazado', 'bg-danger-subtle text-danger'],
            anulado: ['Anulado', 'bg-secondary-subtle text-secondary'],
            anulado_comunicacion_baja: ['Anulado', 'bg-secondary-subtle text-secondary'],
            pendiente_envio: ['Pendiente de envío', 'bg-warning-subtle text-warning-emphasis'],
        };
        const receiptTable = document.querySelector('#treasuryReceiptsTable');
        const expenseTable = document.querySelector('#treasuryExpensesTable');
        const filterForm = document.querySelector('[data-treasury-filters]');
        const tables = [];
        [
            { element: receiptTable, source: workspace.dataset.receiptsSource, kind: 'receipt' },
            { element: expenseTable, source: workspace.dataset.expensesSource, kind: 'expense' },
        ].forEach(({ element, source, kind }) => {
            if (!element || !window.jQuery?.fn?.DataTable) return;
            const columns = kind === 'receipt' ? [
                { data: null, render: (_value, type, row) => {
                    if (type !== 'display') return `${row.serie}-${row.correlativo}`;
                    const number = `${escapeHtml(row.serie)}-${String(row.correlativo).padStart(8, '0')}`;
                    const types = { boleta: 'Boleta', factura: 'Factura', nota_credito: 'Nota de crédito' };
                    return `<span class="cell-code">${number}</span><small class="cell-muted">${escapeHtml(types[row.tipo_comprobante] ?? row.tipo_comprobante)} · ${escapeHtml(row.created_at ? new Date(row.created_at).toLocaleString('es-PE') : '')}</small>`;
                } },
                { data: null, render: (_value, type, row) => type === 'display'
                    ? `<span class="cell-primary">${escapeHtml(row.cliente)}</span><small class="cell-muted">${escapeHtml(row.cliente_tipo_doc)} ${escapeHtml(row.cliente_num_doc)}</small>`
                    : row.cliente },
                { data: null, render: (_value, type, row) => type === 'display'
                    ? `<span class="cell-primary">${escapeHtml(row.estudiante)}</span><small class="cell-muted">${escapeHtml(row.concepto)}</small>`
                    : row.estudiante },
                { data: 'total', className: 'text-end text-nowrap tabular-nums', render: (value, type, row) => type === 'display'
                    ? `<strong>S/ ${formatMoney(value)}</strong><small class="cell-muted">IGV S/ ${formatMoney(row.igv)}</small>` : value },
                { data: 'estado_sunat', render: (value, type) => {
                    const state = receiptStates[value] ?? [value, 'bg-warning-subtle text-warning-emphasis'];
                    return type === 'display' ? `<span class="badge rounded-pill ${state[1]}">${escapeHtml(state[0])}</span>` : value;
                } },
                { data: null, orderable: false, searchable: false, render: (_value, type, row) => {
                    if (type !== 'display') return '';
                    const ticket = `<a class="table-action" target="_blank" rel="noopener" title="Vista imprimible" href="${escapeHtml(row.ticket_url)}"><i class="fa-solid fa-print"></i></a>`;
                    const resendButton = row.can_resend
                        ? `<button class="table-action" type="button" title="Reenviar a SUNAT" aria-label="Reenviar a SUNAT" data-resend-sunat data-endpoint="${escapeHtml(row.resend_url)}"><i class="fa-solid fa-rotate"></i></button>`
                        : '';
                    const voidButton = row.pago_estado === 'procesado'
                        && ['boleta', 'factura'].includes(row.tipo_comprobante)
                        ? `<button class="table-action danger-action" type="button" title="Anular recibo y comprobante" data-void-payment data-endpoint="${escapeHtml(row.void_url)}" data-label="${escapeHtml(row.serie)}-${String(row.correlativo).padStart(8, '0')}"><i class="fa-solid fa-ban"></i></button>`
                        : '';
                    return `<div class="row-actions">${ticket}${resendButton}${voidButton}</div>`;
                } },
            ] : [
                { data: 'fecha_egreso', render: (value, type) => {
                    if (type !== 'display') return value ?? '';
                    return escapeHtml(value ? value.split('-').reverse().join('/') : '—');
                } },
                { data: null, render: (_value, type, row) => type === 'display'
                    ? `<span class="cell-primary">${escapeHtml(row.razon_social)}</span><small class="cell-muted">${escapeHtml(row.ruc)}</small>` : row.razon_social },
                { data: 'concepto', render: (value) => escapeHtml(value) },
                { data: null, render: (_value, type, row) => type === 'display'
                    ? `${escapeHtml(row.tipo_documento)} · ${escapeHtml(row.numero_documento)}` : row.numero_documento },
                { data: 'caja_id', render: (value) => escapeHtml(value ? `#${value}` : '—') },
                { data: 'monto', className: 'text-end text-nowrap tabular-nums', render: (value, type) => type === 'display'
                    ? `<strong>S/ ${formatMoney(value)}</strong>` : value },
                { data: 'usuario', render: (value) => escapeHtml(value) },
            ];
            const table = window.jQuery(element).DataTable({
                serverSide: true,
                processing: true,
                ajax: {
                    url: source,
                    data: (parameters) => {
                        filterForm?.querySelectorAll('[name]').forEach((field) => { parameters[field.name] = field.value; });
                    },
                },
                columns,
                pageLength: 10,
                autoWidth: false,
                order: kind === 'receipt' ? [[0, 'desc']] : [[0, 'desc']],
                lengthMenu: [10, 25, 50, 100],
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    search: '', searchPlaceholder: 'Buscar movimiento…',
                    lengthMenu: 'Mostrar _MENU_ registros', info: '_START_–_END_ de _TOTAL_ registros',
                    emptyTable: '<div class="dt-empty-state"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i><strong>Aún no hay movimientos</strong><span>Los comprobantes y egresos aparecerán aquí cuando se registren.</span></div>',
                    zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><strong>No hay coincidencias</strong><span>Prueba otro término o ajusta las fechas seleccionadas.</span></div>',
                },
            });
            tables.push(table);
        });
        filterForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            const query = new URLSearchParams(new FormData(filterForm));
            window.history.replaceState({}, '', `${window.location.pathname}${query.toString() ? `?${query}` : ''}`);
            tables.forEach((table) => table.ajax.reload());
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
                tables.forEach((table) => table.ajax.reload(null, false));
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(error.payload.errors);
                else if (error.status === 403 && window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Tesorería requiere Pro', text: error.message });
                else window.AppCore.notify('error', 'No se pudo guardar el egreso', error.message);
            } finally { setBusy(button, false, idle); }
        });

        document.addEventListener('click', async (event) => {
            const resendButton = event.target.closest('[data-resend-sunat]');
            if (resendButton) {
                const idle = resendButton.innerHTML;
                setBusy(resendButton, true, idle);
                try {
                    const result = await window.AppCore.request(resendButton.dataset.endpoint, { method: 'POST', body: {} });
                    window.AppCore.notify('success', result.title, result.message);
                    tables.forEach((table) => table.ajax.reload(null, false));
                } catch (error) {
                    if (error.status === 403 && window.Swal) {
                        await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Sin permiso para reenviar', text: error.message });
                    } else {
                        window.AppCore.notify('error', 'No se pudo reenviar a SUNAT', error.message);
                    }
                } finally { setBusy(resendButton, false, idle); }
                return;
            }

            const button = event.target.closest('[data-void-payment]');
            if (!button) return;
            const confirmation = await window.Swal.fire({
                icon: 'warning',
                title: '¿Anular recibo y comprobante?',
                text: `Se devolverá el saldo de las cuotas vinculadas al recibo ${button.dataset.label}. Se emitirá una nota de crédito.`,
                input: 'text',
                inputLabel: 'Motivo de anulación',
                inputValue: 'Anulación de la operación',
                inputAttributes: { maxlength: 255, 'aria-label': 'Motivo de anulación' },
                showCancelButton: true,
                confirmButtonText: 'Anular recibo',
                cancelButtonText: 'Cancelar',
                inputValidator: (value) => value.trim() ? undefined : 'Indica el motivo de anulación.',
            });
            if (!confirmation.isConfirmed) return;
            const idle = button.innerHTML;
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(button.dataset.endpoint, {
                    method: 'POST',
                    body: { motivo_anulacion: confirmation.value.trim() },
                });
                window.AppCore.notify('success', result.title, result.message);
                tables.forEach((table) => table.ajax.reload(null, false));
            } catch (error) {
                if (error.status === 422 && window.Swal) await window.Swal.fire({ icon: 'error', title: error.payload?.title ?? 'No se puede anular', text: error.message });
                else if (error.status === 403 && window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Tesorería requiere Pro', text: error.message });
                else window.AppCore.notify('error', 'No se pudo anular el recibo', error.message);
            } finally { setBusy(button, false, idle); }
        });
    });
})();
