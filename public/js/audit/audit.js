(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const escapeHtml = (value = '') => String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[character]);
        const tableElement = document.querySelector('#auditTable');
        let table;
        if (tableElement && window.jQuery?.fn?.DataTable) {
            const global = tableElement.dataset.dateColumn === '1';
            const dateColumn = Number(tableElement.dataset.dateColumn ?? 0);
            const dateRenderer = (value, type) => {
                if (type !== 'display') return value ?? '';
                return value ? `<span class="tabular-nums">${escapeHtml(new Date(value).toLocaleString('es-PE'))}</span>` : '—';
            };
            const actionRenderer = (value, type) => {
                if (type !== 'display') return value;
                const action = String(value ?? '');
                const variant = /ELIMIN|ANUL|CERRAR|SUSPEND|CANCEL/.test(action) ? 'danger'
                    : (/CREAR|ALTA|EMITIR|ACTIVAR/.test(action) ? 'success'
                        : (/ACTUALIZ|CAMBI|REENV|MODIFIC/.test(action) ? 'warning' : 'info'));
                return `<span class="ac-badge ac-badge--${variant} audit-action-tag" title="${escapeHtml(action)}">${escapeHtml(action.replaceAll('_', ' '))}</span>`;
            };
            const affectedRenderer = (_value, type, row) => type === 'display'
                ? `<span class="cell-primary">${escapeHtml(String(row.tabla_afectada).replaceAll('_', ' '))}</span><small class="cell-muted">Registro #${escapeHtml(row.registro_id)}</small>`
                : `${row.tabla_afectada} #${row.registro_id}`;
            const columns = global ? [
                { data: 'institucion', render: (value) => escapeHtml(value) },
                { data: 'created_at', render: dateRenderer },
                { data: 'accion', render: actionRenderer },
                { data: null, render: affectedRenderer },
                { data: 'usuario', render: (value) => escapeHtml(value) },
                { data: 'id', orderable: false, searchable: false, render: (id, type) => type === 'display'
                    ? `<button class="btn btn-sm btn-light" type="button" data-audit-detail data-id="${id}"><i class="fa-regular fa-eye me-1"></i>Comparar</button>` : '' },
            ] : [
                { data: 'created_at', render: dateRenderer },
                { data: 'accion', render: actionRenderer },
                { data: null, render: affectedRenderer },
                { data: 'usuario', render: (value) => escapeHtml(value) },
                { data: 'id', orderable: false, searchable: false, render: (id, type) => type === 'display'
                    ? `<button class="btn btn-sm btn-light" type="button" data-audit-detail data-id="${id}"><i class="fa-regular fa-eye me-1"></i>Comparar</button>` : '' },
            ];
            table = window.AppCore.initDataTable(tableElement, {
                serverSide: true,
                processing: true,
                ajax: {
                    url: tableElement.dataset.source,
                    data: (parameters) => {
                        document.querySelector('[data-audit-filters]')?.querySelectorAll('[name]').forEach((field) => {
                            parameters[field.name] = field.value;
                        });
                    },
                },
                columns,
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    emptyTable: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-regular fa-clipboard"></i></span><strong class="ac-empty-state__title">Aún no hay operaciones registradas</strong><span class="ac-empty-state__description">Los cambios sensibles aparecerán aquí con su fecha y responsable.</span></div>',
                    zeroRecords: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-filter-circle-xmark"></i></span><strong class="ac-empty-state__title">Sin resultados para esta búsqueda</strong><span class="ac-empty-state__description">Cambia el término o ajusta los filtros aplicados.</span></div>',
                },
                pageLength: 10,
                order: [[dateColumn, 'desc']],
                lengthMenu: [10, 25, 50, 100],
                columnDefs: [{ orderable: false, targets: -1 }],
            });
        }
        document.querySelector('[data-audit-filters]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            const query = new URLSearchParams(new FormData(event.currentTarget));
            window.history.replaceState({}, '', `${window.location.pathname}${query.toString() ? `?${query}` : ''}`);
            table?.ajax.reload();
        });

        const modalElement = document.querySelector('#auditDetailModal');
        if (!modalElement || !window.AppCore) return;
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
        const before = modalElement.querySelector('[data-audit-before]');
        const after = modalElement.querySelector('[data-audit-after]');
        const meta = modalElement.querySelector('[data-audit-meta]');
        const agent = modalElement.querySelector('[data-audit-agent]');

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-audit-detail]');
            if (!button) return;
            button.disabled = true;
            try {
                const result = await window.AppCore.request(`${window.location.pathname}/${button.dataset.id}`);
                const record = result.data;
                meta.textContent = `${record.accion} · ${record.tabla_afectada} #${record.registro_id} · ${record.usuario} · ${new Date(record.created_at).toLocaleString('es-PE')}`;
                before.textContent = JSON.stringify(record.valores_anteriores_json ?? {}, null, 2);
                after.textContent = JSON.stringify(record.valores_nuevos_json ?? {}, null, 2);
                agent.innerHTML = `Institución: ${escapeHtml(record.institucion)} · IP: <span class="tabular-nums">${escapeHtml(record.ip_address ?? 'No disponible')}</span> · ${escapeHtml(record.user_agent ?? 'Sin agente de usuario')}`;
                modal.show();
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo abrir el detalle', error.message);
            } finally {
                button.disabled = false;
            }
        });
    });
})();
