(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const table = document.querySelector('#auditTable');
        if (table && window.jQuery?.fn?.DataTable) {
            window.jQuery(table).DataTable({
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    emptyTable: '<div class="dt-empty-state"><i class="fa-regular fa-clipboard" aria-hidden="true"></i><strong>Aún no hay operaciones registradas</strong><span>Los cambios sensibles aparecerán aquí con su fecha y responsable.</span></div>',
                    zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i><strong>Sin resultados para esta búsqueda</strong><span>Cambia el término o ajusta los filtros aplicados.</span></div>',
                },
                pageLength: 25,
                order: [[Number(table.dataset.dateColumn ?? 0), 'desc']],
                columnDefs: [{ orderable: false, targets: -1 }],
            });
        }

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
                agent.textContent = `Institución: ${record.institucion} · IP: ${record.ip_address ?? 'No disponible'} · ${record.user_agent ?? 'Sin agente de usuario'}`;
                modal.show();
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo abrir el detalle', error.message);
            } finally {
                button.disabled = false;
            }
        });
    });
})();
