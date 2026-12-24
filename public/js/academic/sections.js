(() => {
    'use strict';

    const root = document.querySelector('[data-academic-sections]');
    if (!root || !window.AppCore) return;

    const table = root.querySelector('[data-sections-table]');
    const form = document.querySelector('[data-section-form]');
    const modalElement = document.querySelector('#sectionModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    const base = root.dataset.resourceBase;
    const filters = {
        level: root.querySelector('[data-filter-level]'),
        grade: root.querySelector('[data-filter-grade]'),
        state: root.querySelector('[data-filter-state]'),
    };
    let editingId = null;
    let dataTable = null;

    const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    })[char]);
    const setBusy = (button, busy) => {
        if (!button) return;
        if (busy) {
            button.dataset.originalContent = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Procesando...';
        } else {
            button.disabled = false;
            button.innerHTML = button.dataset.originalContent ?? button.innerHTML;
            delete button.dataset.originalContent;
        }
    };
    const clearErrors = () => {
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((field) => { field.textContent = ''; });
    };
    const showErrors = (errors = {}) => Object.entries(errors).forEach(([name, messages]) => {
        const field = form.elements[name];
        if (!field) return;
        field.classList.add('is-invalid');
        const feedback = field.parentElement?.querySelector('.invalid-feedback');
        if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este dato.';
    });
    const values = () => {
        const payload = {};
        for (const field of form.elements) {
            if (!field.name || field.type === 'hidden' || field.type === 'submit') continue;
            if (field.type === 'checkbox') payload[field.name] = field.checked;
            else payload[field.name] = field.value || null;
        }
        return payload;
    };
    const siagieActionGroup = (base, sectionId, kind, label, icon) => {
        if (!base) return '';
        const printableUrl = `${base}/${sectionId}`;
        return `<div class="siagie-action-group" aria-label="${label}">
            <a class="siagie-action siagie-action--${kind}" href="${printableUrl}" title="Abrir ${label.toLowerCase()} imprimible"><i class="fa-solid ${icon}" aria-hidden="true"></i><span>${label}</span></a>
            <a class="siagie-action siagie-action--csv" href="${printableUrl}/csv" title="Descargar ${label.toLowerCase()} CSV"><i class="fa-solid fa-file-csv" aria-hidden="true"></i><span>CSV</span></a>
        </div>`;
    };
    const rowHtml = (section, occupied = 0) => {
        const capacity = Number(section.aforo_maximo ?? 0);
        const occupiedCount = Math.max(0, Number(occupied) || 0);
        const vacancies = Math.max(0, capacity - occupiedCount);
        const percent = capacity > 0 ? Math.min(100, Math.round(occupiedCount / capacity * 100)) : 0;
        const statusVariant = section.activo ? 'success' : 'neutral';
        const siagieActions = siagieActionGroup(root.dataset.siagieNominaBase, Number(section.id), 'nomina', 'Nómina SIAGIE', 'fa-list-ol')
            + siagieActionGroup(root.dataset.siagieActaBase, Number(section.id), 'acta', 'Acta SIAGIE', 'fa-file-signature');
        return `<tr data-section-id="${Number(section.id)}" data-level-id="${Number(section.grado?.nivel_id)}" data-grade-id="${Number(section.grado_id)}" data-state="${section.activo ? 'activo' : 'inactivo'}" data-occupied="${occupiedCount}" data-capacity="${capacity}">
        <td><span class="table-primary-copy">${escape(section.nombre)}</span><small class="academic-row-subtitle">${Number(section.asignaciones_count ?? 0)} cursos asignados</small></td>
        <td><span class="academic-level-pill">${escape(section.grado?.nivel)}</span></td>
        <td>${escape(section.grado?.nombre)}</td><td>${escape(section.tutor?.nombre ?? 'Sin tutor')}</td>
        <td><div class="section-capacity"><div><strong class="tabular-nums">${occupiedCount} / ${capacity}</strong><span class="tabular-nums">${vacancies} vacantes</span></div><span class="section-capacity-track"><span style="width: ${percent}%"></span></span></div></td>
        <td><span class="table-primary-copy">${section.turno === 'manana' ? 'Mañana' : 'Tarde'}</span><small class="academic-row-subtitle">${escape(section.aula_fisica || 'Aula por definir')}</small></td>
        <td><span class="ac-badge ac-badge--${statusVariant}">${section.activo ? 'Activa' : 'Inactiva'}</span></td>
        <td class="text-end"><div class="table-row-actions justify-content-end">
            ${siagieActions}
            <button class="table-action-button" type="button" data-section-edit="${Number(section.id)}" title="Editar sección" aria-label="Editar sección ${escape(section.nombre)}"><i class="fa-regular fa-pen-to-square"></i></button>
            <button class="table-action-button action-danger" type="button" data-section-delete="${Number(section.id)}" data-section-name="${escape(`${section.grado?.nombre ?? ''} ${section.nombre}`.trim())}" title="Eliminar sección" aria-label="Eliminar sección ${escape(section.nombre)}"><i class="fa-regular fa-trash-can"></i></button>
        </div></td>
    </tr>`;
    };
    const resetForm = () => {
        form.reset();
        clearErrors();
        editingId = null;
        form.dataset.mode = 'create';
        form.querySelector('[data-submit] span').textContent = 'Guardar sección';
        document.querySelector('#sectionModalTitle').textContent = 'Nueva sección';
        form.elements.activo.checked = true;
    };
    const refreshGradeOptions = () => {
        const levelId = filters.level.value;
        [...filters.grade.options].forEach((option, index) => {
            if (index > 0) option.disabled = Boolean(levelId && option.dataset.levelId !== levelId);
        });
        if (filters.grade.selectedOptions[0]?.disabled) filters.grade.value = '';
    };
    const initTable = () => {
        if (!window.jQuery?.fn?.DataTable) return;
        dataTable = window.AppCore.initDataTable(table, {
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [[1, 'asc'], [2, 'asc'], [0, 'asc']],
            columnDefs: [{ targets: 7, orderable: false, searchable: false }],
            language: {
                search: 'Buscar:', lengthMenu: 'Mostrar _MENU_', info: '_START_–_END_ de _TOTAL_',
                infoEmpty: 'Aún no hay secciones registradas',
                zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><strong>No encontramos secciones</strong><span>Revisa el nivel, grado o estado seleccionado.</span></div>',
                emptyTable: '<div class="dt-empty-state"><i class="fa-solid fa-people-roof" aria-hidden="true"></i><strong>Aún no hay secciones</strong><span>Crea una sección para organizar las aulas de este año escolar.</span></div>',
                paginate: { first: 'Primera', last: 'Última', next: 'Siguiente', previous: 'Anterior' },
            },
        });
        $.fn.dataTable.ext.search.push((settings, _data, index) => {
            if (settings.nTable !== table) return true;
            const row = dataTable.row(index).node();
            if (!row) return true;
            return (!filters.level.value || row.dataset.levelId === filters.level.value)
                && (!filters.grade.value || row.dataset.gradeId === filters.grade.value)
                && (!filters.state.value || row.dataset.state === filters.state.value);
        });
    };
    const addOrUpdateRow = (section, isNew) => {
        const emptyRow = table.querySelector('tbody tr td[colspan]');
        if (emptyRow && !dataTable) emptyRow.closest('tr').remove();
        const current = table.querySelector(`[data-section-id="${section.id}"]`);
        const occupied = isNew ? 0 : Number(current?.dataset.occupied ?? 0);
        const html = rowHtml(section, occupied);
        if (!dataTable) {
            if (current) current.outerHTML = html;
            else table.querySelector('tbody').insertAdjacentHTML('beforeend', html);
        } else {
            if (current && !isNew) {
                dataTable.row(current).data(window.jQuery(html)[0]).draw(false);
            }
            else dataTable.row.add(window.jQuery(html)[0]).draw(false);
        }
        updateCount();
    };
    const updateCount = () => {
        root.querySelector('[data-section-count]').textContent = String(dataTable
            ? dataTable.rows().count()
            : table.querySelectorAll('tbody tr[data-section-id]').length);
    };

    initTable();
    dataTable?.on('draw', updateCount);
    filters.level.addEventListener('change', () => { refreshGradeOptions(); dataTable?.draw(); });
    filters.grade.addEventListener('change', () => dataTable?.draw());
    filters.state.addEventListener('change', () => dataTable?.draw());

    root.addEventListener('click', async (event) => {
        const edit = event.target.closest('[data-section-edit]');
        if (edit) {
            setBusy(edit, true);
            try {
                const response = await window.AppCore.request(`${base}/${edit.dataset.sectionEdit}`);
                const record = response.data;
                resetForm();
                editingId = Number(record.id);
                form.dataset.mode = 'edit';
                ['grado_id', 'tutor_id', 'nombre', 'aforo_maximo', 'turno', 'aula_fisica', 'google_classroom_id'].forEach((key) => {
                    form.elements[key].value = record[key] ?? '';
                });
                form.elements.activo.checked = Boolean(record.activo);
                form.querySelector('[data-submit] span').textContent = 'Guardar cambios';
                document.querySelector('#sectionModalTitle').textContent = `Editar ${record.grado?.nombre ?? ''} ${record.nombre}`.trim();
                modal.show();
            } catch (error) {
                window.AppCore.notify('error', 'No se pudo cargar la sección', error.message);
            } finally { setBusy(edit, false); }
            return;
        }

        const remove = event.target.closest('[data-section-delete]');
        if (remove) {
            const confirmed = await window.AppCore.confirm({
                title: 'Eliminar sección',
                text: `Se eliminará ${remove.dataset.sectionName}. La acción se bloqueará si tiene asignaciones docentes.`,
                confirmText: 'Eliminar sección',
            });
            if (!confirmed) return;
            setBusy(remove, true);
            try {
                const response = await window.AppCore.request(`${base}/${remove.dataset.sectionDelete}`, { method: 'DELETE' });
                const row = remove.closest('tr');
                if (dataTable) dataTable.row(row).remove().draw(false);
                else row.remove();
                updateCount();
                window.AppCore.notify('success', response.title, response.message);
            } catch (error) {
                window.AppCore.notify('error', 'No se pudo eliminar la sección', error.message);
            } finally { setBusy(remove, false); }
        }
    });

    root.querySelector('[data-section-create]')?.addEventListener('click', () => { resetForm(); modal.show(); });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();
        const button = form.querySelector('[data-submit]');
        setBusy(button, true);
        const editing = form.dataset.mode === 'edit';
        try {
            const response = await window.AppCore.request(editing ? `${base}/${editingId}` : base, {
                method: editing ? 'PUT' : 'POST',
                body: values(),
            });
            addOrUpdateRow(response.data, !editing);
            modal.hide();
            window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            showErrors(error.payload?.errors);
            window.AppCore.notify('error', 'No se pudo guardar la sección', error.message);
        } finally { setBusy(button, false); }
    });

    modalElement.addEventListener('hidden.bs.modal', resetForm);
})();
