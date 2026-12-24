(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const tableElement = document.querySelector('#criteriaTable');
        const form = document.querySelector('[data-criterion-form]');
        const modalElement = document.querySelector('#criterionModal');
        if (!tableElement || !form || !modalElement || !window.AppCore) return;

        const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
        const filters = [...document.querySelectorAll('[data-criteria-filter]')];
        const table = window.jQuery?.fn?.DataTable
            ? window.AppCore.initDataTable(tableElement, {
                pageLength: 10,
                order: [[0, 'asc'], [1, 'asc']],
                autoWidth: false,
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    search: '', searchPlaceholder: 'Buscar criterio o competencia…',
                    lengthMenu: 'Mostrar _MENU_ criterios', info: '_START_–_END_ de _TOTAL_ criterios',
                    zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><strong>No encontramos criterios</strong><span>Cambia la búsqueda o los filtros del período y área.</span></div>',
                    emptyTable: '<div class="dt-empty-state"><i class="fa-solid fa-list-check" aria-hidden="true"></i><strong>Aún no hay criterios</strong><span>Agrega criterios para preparar el registro de logros del período.</span></div>',
                    paginate: { previous: 'Anterior', next: 'Siguiente' },
                },
                columnDefs: [{ targets: 8, orderable: false, searchable: false }],
                dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
            })
            : null;

        if (table) {
            window.jQuery.fn.dataTable.ext.search.push((settings, _data, index) => {
                if (settings.nTable.id !== 'criteriaTable') return true;
                const row = settings.aoData[index]?.nTr;
                return filters.every((filter) => !filter.value || row?.dataset[filter.dataset.criteriaFilter] === filter.value);
            });
            filters.forEach((filter) => filter.addEventListener('change', () => table.draw()));
        }

        const meshSelect = form.elements.namedItem('malla_curricular_id');
        const competencySelect = form.elements.namedItem('competencia_id');
        const resetErrors = () => form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        const filterCompetencies = (selectedId = '') => {
            const areaId = meshSelect.selectedOptions[0]?.dataset.areaId ?? '';
            Array.from(competencySelect.options).forEach((option) => {
                option.hidden = option.value !== '' && option.dataset.areaId !== areaId;
                option.disabled = option.hidden;
            });
            if (selectedId) competencySelect.value = String(selectedId);
            else if (competencySelect.selectedOptions[0]?.hidden) competencySelect.value = '';
        };
        meshSelect.addEventListener('change', () => filterCompetencies());

        const clearForm = () => {
            form.reset();
            form.dataset.criterionId = '';
            form.dataset.endpoint = '';
            resetErrors();
            filterCompetencies();
            document.querySelector('#criterionModalTitle').textContent = 'Nuevo criterio';
            form.querySelector('[data-criterion-submit]').innerHTML = '<i class="fa-solid fa-check me-2"></i>Guardar criterio';
        };

        const showErrors = (errors = {}) => {
            resetErrors();
            Object.entries(errors).forEach(([name, messages]) => {
                const field = form.elements.namedItem(name);
                if (!field) return;
                field.classList.add('is-invalid');
                field.parentElement?.querySelector('.invalid-feedback')?.replaceChildren(document.createTextNode(messages?.[0] ?? 'Revisa este campo.'));
            });
        };

        document.querySelector('[data-criterion-create]')?.addEventListener('click', () => {
            clearForm();
            modal.show();
        });

        document.addEventListener('click', async (event) => {
            const edit = event.target.closest('[data-criterion-edit]');
            if (edit) {
                clearForm();
                try {
                    const data = JSON.parse(edit.dataset.criterion);
                    Object.entries(data).forEach(([key, value]) => {
                        if (form.elements.namedItem(key)) form.elements.namedItem(key).value = value;
                    });
                    filterCompetencies(data.competencia_id);
                    form.dataset.criterionId = edit.dataset.endpoint.split('/').pop();
                    form.dataset.endpoint = edit.dataset.endpoint;
                    document.querySelector('#criterionModalTitle').textContent = 'Editar criterio';
                    form.querySelector('[data-criterion-submit]').innerHTML = '<i class="fa-solid fa-check me-2"></i>Guardar cambios';
                    modal.show();
                } catch {
                    window.AppCore.notify('error', 'No se pudo abrir el criterio', 'Actualiza la página y vuelve a intentar.');
                }
            }

            const remove = event.target.closest('[data-criterion-delete]');
            if (remove) {
                const confirmed = await window.AppCore.confirm({
                    title: '¿Eliminar este criterio?',
                    text: `${remove.dataset.name} se quitará si todavía no tiene calificaciones registradas.`,
                    confirmText: 'Eliminar criterio',
                });
                if (!confirmed) return;
                remove.disabled = true;
                try {
                    const response = await window.AppCore.request(remove.dataset.endpoint, { method: 'DELETE' });
                    window.AppCore.notify('success', response.title, response.message);
                    window.setTimeout(() => window.location.reload(), 400);
                } catch (error) {
                    window.AppCore.notify('error', 'No se pudo eliminar el criterio', error.message);
                    remove.disabled = false;
                }
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            resetErrors();
            const button = form.querySelector('[data-criterion-submit]');
            const idleLabel = form.dataset.criterionId
                ? '<i class="fa-solid fa-check me-2"></i>Guardar cambios'
                : '<i class="fa-solid fa-check me-2"></i>Guardar criterio';
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Guardando…';
            const body = Object.fromEntries([...new FormData(form).entries()].map(([key, value]) => [key, value || null]));
            try {
                const response = await window.AppCore.request(form.dataset.endpoint || form.dataset.resourceBase, {
                    method: form.dataset.criterionId ? 'PUT' : 'POST', body,
                });
                window.AppCore.notify('success', response.title, response.message);
                modal.hide();
                window.setTimeout(() => window.location.reload(), 400);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(error.payload.errors);
                else window.AppCore.notify('error', 'No se pudo guardar', error.message);
            } finally {
                button.disabled = false;
                button.innerHTML = idleLabel;
            }
        });
    });
})();
