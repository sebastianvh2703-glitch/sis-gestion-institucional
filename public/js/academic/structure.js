(() => {
    'use strict';

    const root = document.querySelector('[data-academic-structure]');
    if (!root || !window.AppCore) return;

    const base = root.dataset.resourceBase;
    const levelModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#levelModal'));
    const gradeModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#gradeModal'));
    const levelForm = document.querySelector('[data-level-form]');
    const gradeForm = document.querySelector('[data-grade-form]');
    let activeLevelId = null;
    let activeGradeId = null;

    const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);
    const formValues = (form) => {
        const values = {};
        for (const element of form.elements) {
            if (!element.name || ['_token', '_method'].includes(element.name)) continue;
            if (element.type === 'checkbox') values[element.name] = element.checked;
            else if (element.type !== 'file') values[element.name] = element.value;
        }
        return values;
    };
    const clearErrors = (form) => {
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
    };
    const showErrors = (form, errors = {}) => Object.entries(errors).forEach(([name, messages]) => {
        const field = form.elements[name] ?? form.querySelector(`[data-error-for="${name}"]`);
        if (!field) return;
        field.classList.add('is-invalid');
        const feedback = field.parentElement?.querySelector('.invalid-feedback') ?? field.closest('.col-12')?.querySelector('.invalid-feedback');
        if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este dato.';
    });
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
    const state = () => {
        const activeTab = root.querySelector('[data-level-tab].is-active');
        return activeTab?.dataset.levelTab ?? null;
    };
    const activateLevel = (id) => {
        root.querySelectorAll('[data-level-tab]').forEach((tab) => {
            const selected = tab.dataset.levelTab === String(id);
            tab.classList.toggle('is-active', selected);
            tab.setAttribute('aria-selected', String(selected));
        });
        root.querySelectorAll('[data-level-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.levelPanel === String(id)));
    };
    const updateCounts = () => {
        root.querySelector('[data-level-count]').textContent = String(root.querySelectorAll('[data-level-panel]').length);
        const gradeCount = [...root.querySelectorAll('.academic-grade-table')].reduce((total, table) => {
            const dataTable = window.jQuery?.fn?.DataTable?.isDataTable(table) ? window.jQuery(table).DataTable() : null;
            return total + (dataTable ? dataTable.rows().count() : table.querySelectorAll('[data-grade-id]').length);
        }, 0);
        root.querySelector('[data-grade-count]').textContent = String(gradeCount);
    };

    const initGradeTable = (table) => {
        if (!window.jQuery?.fn?.DataTable || window.jQuery.fn.DataTable.isDataTable(table)) return;
        window.AppCore.initDataTable(table, {
            pageLength: 5,
            lengthMenu: [5, 10, 25, 50],
            order: [[0, 'asc']],
            autoWidth: false,
            language: {
                url: document.querySelector('meta[name="datatable-language-url"]').content,
                search: '',
                searchPlaceholder: 'Buscar grado o código…',
                lengthMenu: 'Mostrar _MENU_ grados',
                info: '_START_–_END_ de _TOTAL_ grados',
                infoEmpty: 'Aún no hay grados definidos',
                emptyTable: 'Agrega grados para completar este nivel educativo.',
                paginate: { previous: 'Anterior', next: 'Siguiente' },
            },
            columnDefs: [{ targets: 4, orderable: false, searchable: false }],
            dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
        });
    };
    const initGradeTables = (scope = root) => scope.querySelectorAll('.academic-grade-table').forEach(initGradeTable);
    const destroyGradeTables = (scope) => scope.querySelectorAll('.academic-grade-table').forEach((table) => {
        if (window.jQuery?.fn?.DataTable?.isDataTable(table)) window.jQuery(table).DataTable().destroy();
    });
    const gradeRowNode = (table, gradeId) => {
        const dataTable = window.jQuery?.fn?.DataTable?.isDataTable(table) ? window.jQuery(table).DataTable() : null;
        const rows = dataTable ? dataTable.rows().nodes().toArray() : [...table.querySelectorAll('tbody tr')];
        return rows.find((row) => Number(row.dataset.gradeId) === Number(gradeId)) ?? null;
    };

    const gradeRow = (grade, levelId) => `<tr data-grade-id="${Number(grade.id)}"><td><span class="academic-order-chip">${String(grade.orden).padStart(2, '0')}</span></td><td><span class="table-code">${escape(grade.codigo_siagie)}</span></td><td><span class="table-primary-copy">${escape(grade.nombre)}</span></td><td>${Number(grade.edad_normativa)} años</td><td class="text-end"><div class="table-row-actions"><button class="table-action-button" type="button" data-grade-edit="${Number(grade.id)}" data-grade-level="${Number(levelId)}" aria-label="Editar ${escape(grade.nombre)}" title="Editar"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-grade-delete="${Number(grade.id)}" data-grade-level="${Number(levelId)}" data-grade-name="${escape(grade.nombre)}" aria-label="Eliminar ${escape(grade.nombre)}" title="Eliminar"><i class="fa-regular fa-trash-can"></i></button></div></td></tr>`;

    const levelTab = (level, active = false, index = 1) => `<button type="button" class="academic-level-tab ${active ? 'is-active' : ''}" role="tab" aria-selected="${String(active)}" data-level-tab="${Number(level.id)}"><span class="academic-tab-index">${String(index).padStart(2, '0')}</span><span>${escape(level.nombre)}</span><small>${level.grados?.length ?? 0} grados</small></button>`;

    const levelPanel = (level, active = false) => {
        const icon = level.nombre === 'Inicial' ? 'fa-shapes' : (level.nombre === 'Primaria' ? 'fa-book-open' : 'fa-graduation-cap');
        const grades = level.grados ?? [];
        const body = grades.map((grade) => gradeRow(grade, level.id)).join('');
        return `<article class="institutional-card academic-level-panel ${active ? 'is-active' : ''}" role="tabpanel" data-level-panel="${Number(level.id)}"><header class="academic-level-heading"><div class="academic-level-heading-main"><span class="academic-level-symbol rounded-circle"><i class="fa-solid ${icon}"></i></span><div><span class="section-kicker">NIVEL EDUCATIVO</span><h2>${escape(level.nombre)}</h2><div class="academic-level-meta"><span class="ac-badge ac-badge--${level.activo ? 'success' : 'neutral'}">${level.activo ? 'Activo' : 'Inactivo'}</span><span><i class="fa-solid fa-barcode"></i> <span class="tabular-nums">${escape(level.codigo_modular)}</span></span><span><i class="fa-solid fa-chart-simple"></i> ${escape(level.tipo_calificacion[0].toUpperCase() + level.tipo_calificacion.slice(1))}</span></div></div></div><div class="table-row-actions"><button class="table-action-button" type="button" data-level-edit="${Number(level.id)}" aria-label="Editar nivel ${escape(level.nombre)}" title="Editar nivel"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-level-delete="${Number(level.id)}" data-level-name="${escape(level.nombre)}" aria-label="Eliminar nivel ${escape(level.nombre)}" title="Eliminar nivel"><i class="fa-regular fa-trash-can"></i></button></div></header><div class="academic-subsection-heading"><div><h3>Grados normativos</h3><p>Orden y edades referenciales para el ciclo de Educación Básica Regular.</p></div><button class="btn btn-sm btn-outline-primary" type="button" data-grade-create="${Number(level.id)}"><i class="fa-solid fa-plus"></i> Agregar grado</button></div><div class="ac-table-shell academic-inner-table-shell" data-table-density="compact"><div class="table-responsive institutional-table-wrap academic-inner-table-wrap"><table class="table align-middle institutional-table academic-grade-table"><thead><tr><th>Orden</th><th>Código SIAGIE</th><th>Grado</th><th>Edad normativa</th><th class="text-end">Acciones</th></tr></thead><tbody data-grade-body="${Number(level.id)}">${body}</tbody></table></div></div>${grades.length ? '' : '<p class="academic-empty-inline">Todavía no hay grados definidos para este nivel.</p>'}</article>`;
    };

    const upsertLevel = (level, isNew) => {
        const nav = root.querySelector('.academic-level-tabs');
        const panels = root.querySelector('.academic-level-panels');
        const oldTab = nav.querySelector(`[data-level-tab="${level.id}"]`);
        const oldPanel = panels.querySelector(`[data-level-panel="${level.id}"]`);
        if (isNew) {
            const index = nav.querySelectorAll('[data-level-tab]').length + 1;
            nav.querySelector('.academic-tab-empty')?.remove();
            const wasEmpty = panels.querySelector('[data-level-panel]') === null;
            nav.insertAdjacentHTML('beforeend', levelTab(level, wasEmpty, index));
            panels.insertAdjacentHTML('beforeend', levelPanel(level, wasEmpty));
            activateLevel(level.id);
        } else if (oldTab && oldPanel) {
            const index = Array.from(nav.querySelectorAll('[data-level-tab]')).indexOf(oldTab) + 1;
            destroyGradeTables(oldPanel);
            oldTab.outerHTML = levelTab(level, oldTab.classList.contains('is-active'), index);
            oldPanel.outerHTML = levelPanel(level, oldPanel.classList.contains('is-active'));
            initGradeTables(panels.querySelector(`[data-level-panel="${level.id}"]`));
        }
        if (isNew) initGradeTables(panels.querySelector(`[data-level-panel="${level.id}"]`));
        updateCounts();
    };

    const resetLevelForm = () => {
        levelForm.reset(); clearErrors(levelForm); activeLevelId = null;
        levelForm.dataset.mode = 'create';
        levelForm.querySelector('[data-form-method]').value = 'POST';
        document.querySelector('#levelModalTitle').textContent = 'Agregar nivel';
        levelForm.querySelector('[data-submit] span').textContent = 'Guardar nivel';
    };
    const resetGradeForm = () => {
        gradeForm.reset(); clearErrors(gradeForm); activeGradeId = null;
        gradeForm.dataset.mode = 'create';
        gradeForm.querySelector('[data-form-method]').value = 'POST';
        document.querySelector('#gradeModalTitle').textContent = 'Agregar grado';
        gradeForm.querySelector('[data-submit] span').textContent = 'Guardar grado';
    };

    root.addEventListener('click', async (event) => {
        const tab = event.target.closest('[data-level-tab]');
        if (tab) return activateLevel(tab.dataset.levelTab);

        const levelEdit = event.target.closest('[data-level-edit]');
        if (levelEdit) {
            setBusy(levelEdit, true);
            try {
                const response = await window.AppCore.request(`${base}/niveles/${levelEdit.dataset.levelEdit}`);
                const record = response.data;
                resetLevelForm(); activeLevelId = Number(record.id); levelForm.dataset.mode = 'edit';
                levelForm.querySelector('[data-form-method]').value = 'PUT';
                levelForm.elements.nombre.value = record.nombre;
                levelForm.elements.codigo_modular.value = record.codigo_modular;
                levelForm.elements.tipo_calificacion.value = record.tipo_calificacion;
                levelForm.elements.activo.checked = Boolean(record.activo);
                document.querySelector('#levelModalTitle').textContent = `Editar ${record.nombre}`;
                levelForm.querySelector('[data-submit] span').textContent = 'Guardar cambios';
                levelModal.show();
            } catch (error) { window.AppCore.notify('error', 'No se pudo cargar el nivel', error.message); }
            finally { setBusy(levelEdit, false); }
            return;
        }

        const levelDelete = event.target.closest('[data-level-delete]');
        if (levelDelete) {
            const confirmed = await window.AppCore.confirm({ title: 'Eliminar nivel', text: `Se eliminará ${levelDelete.dataset.levelName} si todavía no tiene grados ni áreas vinculados.`, confirmText: 'Eliminar nivel' });
            if (!confirmed) return;
            setBusy(levelDelete, true);
            try {
                const response = await window.AppCore.request(`${base}/niveles/${levelDelete.dataset.levelDelete}`, { method: 'DELETE' });
                const id = levelDelete.dataset.levelDelete;
                root.querySelector(`[data-level-tab="${id}"]`)?.remove();
                root.querySelector(`[data-level-panel="${id}"]`)?.remove();
                const first = root.querySelector('[data-level-tab]');
                if (first) activateLevel(first.dataset.levelTab);
                else {
                    root.querySelector('.academic-level-tabs').innerHTML = '<div class="academic-tab-empty"><i class="fa-regular fa-compass"></i><span>Agrega el primer nivel para iniciar la estructura académica.</span></div>';
                    root.querySelector('.academic-level-panels').innerHTML = '';
                }
                updateCounts(); window.AppCore.notify('success', response.title, response.message);
            } catch (error) { window.AppCore.notify('error', 'No se pudo eliminar el nivel', error.message); }
            finally { setBusy(levelDelete, false); }
            return;
        }

        const gradeCreate = event.target.closest('[data-grade-create]');
        if (gradeCreate) {
            resetGradeForm(); activeLevelId = Number(gradeCreate.dataset.gradeCreate);
            document.querySelector('[data-grade-level-label]').textContent = `Nivel: ${root.querySelector(`[data-level-tab="${activeLevelId}"] > span:nth-child(2)`)?.textContent ?? ''}. Define código SIAGIE, orden y edad de referencia.`;
            gradeModal.show(); return;
        }

        const gradeEdit = event.target.closest('[data-grade-edit]');
        if (gradeEdit) {
            setBusy(gradeEdit, true);
            try {
                const response = await window.AppCore.request(`${base}/grados/${gradeEdit.dataset.gradeEdit}`);
                const record = response.data; activeLevelId = Number(gradeEdit.dataset.gradeLevel); activeGradeId = Number(record.id);
                resetGradeForm(); activeGradeId = Number(record.id); gradeForm.dataset.mode = 'edit';
                gradeForm.querySelector('[data-form-method]').value = 'PUT';
                ['codigo_siagie', 'nombre', 'orden', 'edad_normativa'].forEach((key) => { gradeForm.elements[key].value = record[key] ?? ''; });
                document.querySelector('#gradeModalTitle').textContent = `Editar ${record.nombre}`;
                gradeForm.querySelector('[data-submit] span').textContent = 'Guardar cambios';
                gradeModal.show();
            } catch (error) { window.AppCore.notify('error', 'No se pudo cargar el grado', error.message); }
            finally { setBusy(gradeEdit, false); }
            return;
        }

        const gradeDelete = event.target.closest('[data-grade-delete]');
        if (gradeDelete) {
            const confirmed = await window.AppCore.confirm({ title: 'Eliminar grado', text: `Se eliminará ${gradeDelete.dataset.gradeName} si no tiene secciones ni malla curricular asociadas.`, confirmText: 'Eliminar grado' });
            if (!confirmed) return;
            setBusy(gradeDelete, true);
            try {
                const response = await window.AppCore.request(`${base}/niveles/${gradeDelete.dataset.gradeLevel}/grados/${gradeDelete.dataset.gradeDelete}`, { method: 'DELETE' });
                const row = gradeDelete.closest('tr');
                const table = row?.closest('.academic-grade-table');
                const dataTable = table && window.jQuery?.fn?.DataTable?.isDataTable(table) ? window.jQuery(table).DataTable() : null;
                if (dataTable && row) dataTable.row(row).remove().draw(false);
                else row?.remove();
                if (table && !dataTable && !table.querySelector('[data-grade-id]')) {
                    table.closest('.ac-table-shell')?.insertAdjacentHTML('afterend', '<p class="academic-empty-inline">Todavía no hay grados definidos para este nivel.</p>');
                }
                updateCounts(); window.AppCore.notify('success', response.title, response.message);
            } catch (error) { window.AppCore.notify('error', 'No se pudo eliminar el grado', error.message); }
            finally { setBusy(gradeDelete, false); }
        }
    });

    root.querySelector('[data-level-create]')?.addEventListener('click', () => { resetLevelForm(); levelModal.show(); });

    levelForm.addEventListener('submit', async (event) => {
        event.preventDefault(); clearErrors(levelForm);
        const button = levelForm.querySelector('[data-submit]'); setBusy(button, true);
        const editing = levelForm.dataset.mode === 'edit';
        try {
            const response = await window.AppCore.request(editing ? `${base}/niveles/${activeLevelId}` : `${base}/niveles`, {
                method: editing ? 'PUT' : 'POST', body: formValues(levelForm),
            });
            upsertLevel(response.data, !editing); levelModal.hide(); window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            showErrors(levelForm, error.payload?.errors);
            window.AppCore.notify('error', 'No se pudo guardar el nivel', error.message);
        } finally { setBusy(button, false); }
    });

    gradeForm.addEventListener('submit', async (event) => {
        event.preventDefault(); clearErrors(gradeForm);
        const button = gradeForm.querySelector('[data-submit]'); setBusy(button, true);
        const editing = gradeForm.dataset.mode === 'edit';
        const url = editing ? `${base}/niveles/${activeLevelId}/grados/${activeGradeId}` : `${base}/niveles/${activeLevelId}/grados`;
        try {
            const response = await window.AppCore.request(url, { method: editing ? 'PUT' : 'POST', body: formValues(gradeForm) });
            const grade = response.data;
            const tbody = root.querySelector(`[data-grade-body="${activeLevelId}"]`);
            const table = tbody.closest('.academic-grade-table');
            const oldRow = gradeRowNode(table, grade.id);
            const dataTable = window.jQuery?.fn?.DataTable?.isDataTable(table) ? window.jQuery(table).DataTable() : null;
            table.closest('.ac-table-shell')?.nextElementSibling?.classList.contains('academic-empty-inline')
                && table.closest('.ac-table-shell').nextElementSibling.remove();
            if (dataTable) {
                const row = window.jQuery(gradeRow(grade, activeLevelId))[0];
                if (oldRow) dataTable.row(oldRow).data(row).draw(false);
                else dataTable.row.add(row).draw(false);
            } else if (oldRow) oldRow.outerHTML = gradeRow(grade, activeLevelId);
            else tbody.insertAdjacentHTML('beforeend', gradeRow(grade, activeLevelId));
            const tabSmall = root.querySelector(`[data-level-tab="${activeLevelId}"] small`);
            if (tabSmall) tabSmall.textContent = `${tbody.querySelectorAll('[data-grade-id]').length} grados`;
            updateCounts(); gradeModal.hide(); window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            showErrors(gradeForm, error.payload?.errors);
            window.AppCore.notify('error', 'No se pudo guardar el grado', error.message);
        } finally { setBusy(button, false); }
    });

    levelModal._element.addEventListener('hidden.bs.modal', resetLevelForm);
    gradeModal._element.addEventListener('hidden.bs.modal', resetGradeForm);
    initGradeTables();
    updateCounts();
})();
