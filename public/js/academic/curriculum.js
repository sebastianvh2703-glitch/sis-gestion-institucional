(() => {
    'use strict';

    const root = document.querySelector('[data-academic-curriculum]');
    if (!root || !window.AppCore) return;

    const base = root.dataset.resourceBase;
    const forms = {
        area: document.querySelector('[data-area-form]'),
        competency: document.querySelector('[data-competency-form]'),
        mesh: document.querySelector('[data-mesh-form]'),
        assignment: document.querySelector('[data-assignment-form]'),
    };
    const modals = {
        area: bootstrap.Modal.getOrCreateInstance(document.querySelector('#areaModal')),
        competency: bootstrap.Modal.getOrCreateInstance(document.querySelector('#competencyModal')),
        mesh: bootstrap.Modal.getOrCreateInstance(document.querySelector('#meshModal')),
        assignment: bootstrap.Modal.getOrCreateInstance(document.querySelector('#assignmentModal')),
    };
    const modalTitles = {
        area: document.querySelector('#areaModalTitle'),
        competency: document.querySelector('#competencyModalTitle'),
        mesh: document.querySelector('#meshModalTitle'),
        assignment: document.querySelector('#assignmentModalTitle'),
    };
    const submitLabels = { area: 'Guardar área', competency: 'Guardar competencia', mesh: 'Guardar curso', assignment: 'Guardar asignación' };
    const edited = { area: null, competency: null, mesh: null, assignment: null };
    const compactTableApi = (table) => window.jQuery?.fn?.DataTable?.isDataTable(table) ? window.jQuery(table).DataTable() : null;
    const compactTableRows = (table) => {
        const dataTable = compactTableApi(table);
        return dataTable ? dataTable.rows().nodes().toArray() : [...table.querySelectorAll('tbody tr')];
    };
    const findCompactRow = (selector, tableSelector) => {
        for (const table of root.querySelectorAll(tableSelector)) {
            const row = compactTableRows(table).find((item) => item.matches(selector));
            if (row) return row;
        }
        return null;
    };
    const initCompactTables = (scope = root) => {
        if (!window.jQuery?.fn?.DataTable) return;
        scope.querySelectorAll('.academic-mesh-table, .academic-assignment-table').forEach((table) => {
            if (compactTableApi(table)) return;
            window.AppCore.initDataTable(table, {
                pageLength: 5,
                lengthMenu: [5, 10, 25, 50],
                autoWidth: false,
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    search: '',
                    searchPlaceholder: table.matches('.academic-mesh-table') ? 'Buscar grado o área…' : 'Buscar sección o docente…',
                    lengthMenu: 'Mostrar _MENU_',
                    info: '_START_–_END_ de _TOTAL_',
                    emptyTable: 'Todavía no hay registros en esta categoría.',
                    zeroRecords: 'No hay coincidencias con esta búsqueda.',
                    paginate: { previous: 'Anterior', next: 'Siguiente' },
                },
                columnDefs: [{ targets: 5, orderable: false, searchable: false }],
                dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
            });
        });
    };
    const removeCompactRow = (row) => {
        if (!row) return;
        const dataTable = compactTableApi(row.closest('table'));
        if (dataTable) dataTable.row(row).remove().draw(false);
        else row.remove();
    };
    const upsertCompactRow = (current, destination, html) => {
        if (!destination) return;
        const sourceTable = current?.closest('table');
        const destinationTable = destination.closest('table');
        const destinationApi = compactTableApi(destinationTable);
        const replacement = window.jQuery?.(html)?.[0] ?? (() => {
            const template = document.createElement('template');
            template.innerHTML = html.trim();
            return template.content.firstElementChild;
        })();
        if (current && sourceTable === destinationTable && destinationApi) {
            destinationApi.row(current).data(replacement).draw(false);
        } else if (current && sourceTable === destinationTable) {
            current.outerHTML = html;
        } else {
            removeCompactRow(current);
            if (destinationApi) destinationApi.row.add(replacement).draw(false);
            else destination.insertAdjacentHTML('beforeend', html);
        }
    };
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
    const clearErrors = (form) => {
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
    };
    const showErrors = (form, errors = {}) => Object.entries(errors).forEach(([name, messages]) => {
        const field = form.elements[name];
        if (!field) return;
        field.classList.add('is-invalid');
        const feedback = field.parentElement?.querySelector('.invalid-feedback');
        if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este dato.';
    });
    const values = (form) => {
        const payload = {};
        for (const field of form.elements) {
            if (!field.name || field.type === 'hidden' || field.type === 'submit') continue;
            payload[field.name] = field.type === 'checkbox' ? field.checked : (field.value || null);
        }
        return payload;
    };
    const resetForm = (kind) => {
        const form = forms[kind];
        form.reset();
        clearErrors(form);
        edited[kind] = null;
        form.dataset.mode = 'create';
        form.querySelector('[data-submit] span').textContent = submitLabels[kind];
        if (kind === 'area') form.elements.es_oficial_minedu.checked = true;
        if (kind === 'competency') form.elements.activo.checked = true;
        if (kind === 'mesh') {
            form.elements.se_promedia.checked = true;
            [...form.elements.area_id.options].forEach((option) => { option.disabled = false; });
        }
        if (kind === 'assignment') {
            form.elements.es_titular.checked = true;
            [form.elements.seccion_id, form.elements.malla_curricular_id].forEach((select) => {
                [...select.options].forEach((option) => { option.disabled = false; });
            });
        }
    };
    const startEdit = (kind, id, title) => {
        edited[kind] = Number(id);
        forms[kind].dataset.mode = 'edit';
        forms[kind].querySelector('[data-submit] span').textContent = 'Guardar cambios';
        modalTitles[kind].textContent = title;
    };
    const syncStats = () => {
        [
            ['area', root.querySelectorAll('[data-area-card]').length],
            ['competency', root.querySelectorAll('[data-competency-id]').length],
            ['mesh', [...root.querySelectorAll('.academic-mesh-table')].reduce((count, table) => count + compactTableRows(table).filter((row) => row.matches('[data-mesh-row]')).length, 0)],
            ['assignment', [...root.querySelectorAll('.academic-assignment-table')].reduce((count, table) => count + compactTableRows(table).filter((row) => row.matches('[data-assignment-row]')).length, 0)],
        ].forEach(([name, count]) => {
            const node = root.querySelector('[data-stat="' + name + '"]');
            if (node) node.textContent = String(count);
        });
    };
    const competencyHtml = (item) => '<div class="academic-competency-item" data-competency-id="' + Number(item.id) + '">' +
        '<span class="academic-competency-order">' + String(item.orden).padStart(2, '0') + '</span><span>' + escape(item.nombre) + '</span>' +
        '<div class="table-row-actions"><button class="table-action-button" type="button" data-competency-edit="' + Number(item.id) + '" title="Editar competencia"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-competency-delete="' + Number(item.id) + '" data-competency-name="' + escape(item.nombre) + '" title="Eliminar competencia"><i class="fa-regular fa-trash-can"></i></button></div></div>';
    const areaHtml = (area) => {
        const competencies = area.competencias ?? [];
        const competencyContent = competencies.length
            ? competencies.map(competencyHtml).join('')
            : '<p class="academic-empty-inline" data-no-competencies><i class="fa-regular fa-lightbulb"></i><span>Aún no hay competencias cargadas.</span></p>';
        return '<article class="academic-area-card" data-area-card="' + Number(area.id) + '" data-level-id="' + Number(area.nivel?.id ?? area.nivel_id) + '">' +
            '<header><span class="academic-area-icon"><i class="fa-solid fa-book"></i></span><div class="academic-area-title"><span class="table-code">' + escape(area.codigo_siagie) + '</span><h4>' + escape(area.nombre) + '</h4><small>' + escape(area.abreviatura) + ' · ' + competencies.length + ' competencias</small></div>' +
            '<div class="table-row-actions"><button class="table-action-button" type="button" data-area-edit="' + Number(area.id) + '" title="Editar área"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-area-delete="' + Number(area.id) + '" data-area-name="' + escape(area.nombre) + '" title="Eliminar área"><i class="fa-regular fa-trash-can"></i></button></div></header>' +
            '<div class="academic-competency-list" data-competency-list="' + Number(area.id) + '">' + competencyContent + '</div>' +
            '<button class="academic-add-competency" type="button" data-competency-create="' + Number(area.id) + '"><i class="fa-solid fa-plus"></i> Agregar competencia</button></article>';
    };
    const meshHtml = (mesh) => '<tr data-mesh-row="' + Number(mesh.id) + '" data-level-id="' + Number(mesh.grado?.nivel_id) + '" data-grade-id="' + Number(mesh.grado_id) + '">' +
        '<td><span class="table-primary-copy">' + escape(mesh.grado?.nombre) + '</span></td><td><span class="academic-level-pill">' + escape(mesh.area?.nombre) + '</span></td>' +
        '<td><span class="academic-hours-value">' + Number(mesh.horas_semanales) + ' h</span></td><td>' + Number(mesh.peso_area).toFixed(2) + '%</td>' +
        '<td><span class="ac-badge ac-badge--' + (mesh.se_promedia ? 'success' : 'neutral') + '">' + (mesh.se_promedia ? 'Sí' : 'No') + '</span></td>' +
        '<td class="text-end"><div class="table-row-actions justify-content-end"><button class="table-action-button" type="button" data-mesh-edit="' + Number(mesh.id) + '" title="Editar curso"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-mesh-delete="' + Number(mesh.id) + '" data-mesh-name="' + escape((mesh.grado?.nombre ?? '') + ' · ' + (mesh.area?.nombre ?? '')) + '" title="Retirar curso"><i class="fa-regular fa-trash-can"></i></button></div></td></tr>';
    const formatDate = (date) => date ? date.split('-').reverse().join('/') : '';
    const assignmentHtml = (assignment) => '<tr data-assignment-row="' + Number(assignment.id) + '" data-level-id="' + Number(assignment.malla?.nivel_id) + '" data-section-id="' + Number(assignment.seccion_id) + '" data-mesh-id="' + Number(assignment.malla_curricular_id) + '">' +
        '<td><span class="table-primary-copy">' + escape(assignment.seccion?.nombre ?? '—') + '</span></td>' +
        '<td>' + escape(assignment.malla?.grado ?? '') + ' · ' + escape(assignment.malla?.area ?? '') + '</td><td>' + escape(assignment.docente?.nombre ?? 'Docente') + '</td>' +
        '<td>' + formatDate(assignment.fecha_inicio) + (assignment.fecha_fin ? ' – ' + formatDate(assignment.fecha_fin) : ' – vigente') + '</td>' +
        '<td><span class="ac-badge academic-assignment-role ac-badge--' + (assignment.es_titular ? 'info' : 'neutral') + '">' + (assignment.es_titular ? 'Titular' : 'Apoyo') + '</span></td>' +
        '<td class="text-end"><div class="table-row-actions justify-content-end"><button class="table-action-button" type="button" data-assignment-edit="' + Number(assignment.id) + '" title="Editar asignación"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-assignment-delete="' + Number(assignment.id) + '" data-assignment-name="' + escape((assignment.malla?.grado ?? '') + ' · ' + (assignment.malla?.area ?? '')) + '" title="Retirar asignación"><i class="fa-regular fa-trash-can"></i></button></div></td></tr>';
    const selectOption = (select, value, label, attributes = {}) => {
        let option = [...select.options].find((item) => item.value === String(value));
        if (!option) {
            option = document.createElement('option');
            option.value = String(value);
            select.add(option);
        }
        option.textContent = label;
        Object.entries(attributes).forEach(([key, val]) => { option.dataset[key] = String(val); });
    };
    const refreshAreaOptions = (area) => {
        const levelId = area.nivel?.id ?? area.nivel_id;
        const levelName = area.nivel?.nombre ?? '';
        selectOption(forms.competency.elements.area_id, area.id, levelName + ' · ' + area.nombre, { levelId });
        selectOption(forms.mesh.elements.area_id, area.id, levelName + ' · ' + area.nombre, { levelId });
    };
    const constrainByLevel = (select, levelId) => {
        [...select.options].forEach((option) => {
            if (option.value) option.disabled = Boolean(levelId && option.dataset.levelId !== String(levelId));
        });
        if (select.selectedOptions[0]?.disabled) select.value = '';
    };
    const syncMeshAreaOptions = () => {
        constrainByLevel(forms.mesh.elements.area_id, forms.mesh.elements.grado_id.selectedOptions[0]?.dataset.levelId);
    };
    const syncAssignmentTargets = (source) => {
        const section = forms.assignment.elements.seccion_id;
        const mesh = forms.assignment.elements.malla_curricular_id;
        const selected = source === 'section' ? section : mesh;
        const other = source === 'section' ? mesh : section;
        [...selected.options].forEach((option) => { option.disabled = false; });
        const gradeId = selected.selectedOptions[0]?.dataset.gradeId;
        [...other.options].forEach((option) => {
            if (option.value) option.disabled = Boolean(gradeId && option.dataset.gradeId !== gradeId);
        });
        if (other.selectedOptions[0]?.disabled) other.value = '';
    };

    root.querySelectorAll('[data-curriculum-tab]').forEach((tab) => tab.addEventListener('click', () => {
        const id = tab.dataset.curriculumTab;
        root.querySelectorAll('[data-curriculum-tab]').forEach((item) => {
            const selected = item === tab;
            item.classList.toggle('is-active', selected);
            item.setAttribute('aria-selected', String(selected));
        });
        root.querySelectorAll('[data-curriculum-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.curriculumPanel === id));
        const activePanel = root.querySelector(`[data-curriculum-panel="${id}"]`);
        activePanel?.querySelectorAll('.academic-mesh-table, .academic-assignment-table').forEach((table) => {
            compactTableApi(table)?.columns.adjust().draw(false);
        });
    }));
    forms.mesh.elements.grado_id.addEventListener('change', syncMeshAreaOptions);
    forms.assignment.elements.seccion_id.addEventListener('change', () => syncAssignmentTargets('section'));
    forms.assignment.elements.malla_curricular_id.addEventListener('change', () => syncAssignmentTargets('mesh'));

    root.addEventListener('click', async (event) => {
        const areaCreate = event.target.closest('[data-area-create]');
        if (areaCreate) {
            resetForm('area');
            forms.area.elements.nivel_id.value = areaCreate.dataset.areaCreate;
            modalTitles.area.textContent = 'Agregar área';
            modals.area.show();
            return;
        }
        const competencyCreate = event.target.closest('[data-competency-create]');
        if (competencyCreate) {
            resetForm('competency');
            forms.competency.elements.area_id.value = competencyCreate.dataset.competencyCreate;
            modalTitles.competency.textContent = 'Agregar competencia';
            modals.competency.show();
            return;
        }
        const meshCreate = event.target.closest('[data-mesh-create]');
        if (meshCreate) {
            resetForm('mesh');
            const levelId = meshCreate.dataset.meshCreate;
            const grade = [...forms.mesh.elements.grado_id.options].find((option) => option.dataset.levelId === levelId);
            if (grade) forms.mesh.elements.grado_id.value = grade.value;
            syncMeshAreaOptions();
            const area = [...forms.mesh.elements.area_id.options].find((option) => option.dataset.levelId === levelId);
            if (area) forms.mesh.elements.area_id.value = area.value;
            modalTitles.mesh.textContent = 'Agregar curso';
            modals.mesh.show();
            return;
        }
        if (event.target.closest('[data-assignment-create]')) {
            resetForm('assignment');
            modalTitles.assignment.textContent = 'Asignar docente';
            modals.assignment.show();
            return;
        }

        const editArea = event.target.closest('[data-area-edit]');
        const editCompetency = event.target.closest('[data-competency-edit]');
        const editMesh = event.target.closest('[data-mesh-edit]');
        const editAssignment = event.target.closest('[data-assignment-edit]');
        const edit = editArea || editCompetency || editMesh || editAssignment;
        if (edit) {
            const kind = editArea ? 'area' : (editCompetency ? 'competency' : (editMesh ? 'mesh' : 'assignment'));
            const id = edit.dataset[kind + 'Edit'];
            const endpoint = kind === 'area' ? 'areas' : (kind === 'competency' ? 'competencias' : (kind === 'mesh' ? 'malla' : 'asignaciones-docentes'));
            setBusy(edit, true);
            try {
                const response = await window.AppCore.request(base + '/' + endpoint + '/' + id);
                const record = response.data;
                resetForm(kind);
                const form = forms[kind];
                if (kind === 'area') {
                    ['nivel_id', 'codigo_siagie', 'nombre', 'abreviatura', 'orden_libreta'].forEach((key) => { form.elements[key].value = record[key] ?? ''; });
                    form.elements.es_oficial_minedu.checked = Boolean(record.es_oficial_minedu);
                    startEdit(kind, record.id, 'Editar ' + record.nombre);
                } else if (kind === 'competency') {
                    ['area_id', 'codigo_siagie', 'nombre', 'descripcion', 'orden'].forEach((key) => { form.elements[key].value = record[key] ?? ''; });
                    form.elements.activo.checked = Boolean(record.activo);
                    startEdit(kind, record.id, 'Editar competencia');
                } else if (kind === 'mesh') {
                    ['grado_id', 'area_id', 'horas_semanales', 'peso_area'].forEach((key) => { form.elements[key].value = record[key] ?? ''; });
                    form.elements.se_promedia.checked = Boolean(record.se_promedia);
                    syncMeshAreaOptions();
                    startEdit(kind, record.id, 'Editar ' + (record.grado?.nombre ?? '') + ' · ' + (record.area?.nombre ?? ''));
                } else {
                    ['seccion_id', 'malla_curricular_id', 'docente_id', 'fecha_inicio', 'fecha_fin'].forEach((key) => { form.elements[key].value = record[key] ?? ''; });
                    form.elements.es_titular.checked = Boolean(record.es_titular);
                    syncAssignmentTargets('section');
                    startEdit(kind, record.id, 'Editar asignación docente');
                }
                modals[kind].show();
            } catch (error) {
                window.AppCore.notify('error', 'No se pudo cargar el registro', error.message);
            } finally { setBusy(edit, false); }
            return;
        }

        const deleteArea = event.target.closest('[data-area-delete]');
        const deleteCompetency = event.target.closest('[data-competency-delete]');
        const deleteMesh = event.target.closest('[data-mesh-delete]');
        const deleteAssignment = event.target.closest('[data-assignment-delete]');
        const remove = deleteArea || deleteCompetency || deleteMesh || deleteAssignment;
        if (!remove) return;
        const kind = deleteArea ? 'area' : (deleteCompetency ? 'competency' : (deleteMesh ? 'mesh' : 'assignment'));
        const id = remove.dataset[kind + 'Delete'];
        const endpoint = kind === 'area' ? 'areas' : (kind === 'competency' ? 'competencias' : (kind === 'mesh' ? 'malla' : 'asignaciones-docentes'));
        const label = remove.dataset.areaName ?? remove.dataset.competencyName ?? remove.dataset.meshName ?? remove.dataset.assignmentName ?? 'el registro seleccionado';
        const confirmed = await window.AppCore.confirm({
            title: kind === 'assignment' ? 'Retirar asignación' : 'Eliminar registro',
            text: 'Se eliminará ' + label + '. Si existen datos académicos relacionados, el sistema conservará el historial y rechazará la operación.',
            confirmText: kind === 'assignment' ? 'Retirar asignación' : 'Eliminar',
        });
        if (!confirmed) return;
        setBusy(remove, true);
        try {
            const response = await window.AppCore.request(base + '/' + endpoint + '/' + id, { method: 'DELETE' });
            if (kind === 'area') {
                const card = root.querySelector('[data-area-card="' + id + '"]');
                const levelId = card?.dataset.levelId;
                card?.remove();
                [forms.competency.elements.area_id, forms.mesh.elements.area_id].forEach((select) => {
                    [...select.options].forEach((option) => { if (option.value === String(id)) option.remove(); });
                });
                const list = root.querySelector('[data-area-list="' + levelId + '"]');
                if (list && !list.querySelector('[data-area-card]')) list.innerHTML = '<p class="academic-empty-inline"><i class="fa-regular fa-folder-open"></i><span>Este nivel aún no tiene áreas curriculares.</span></p>';
            } else if (kind === 'competency') {
                const row = root.querySelector('[data-competency-id="' + id + '"]');
                const list = row?.parentElement;
                row?.remove();
                if (list && !list.querySelector('[data-competency-id]')) list.innerHTML = '<p class="academic-empty-inline" data-no-competencies><i class="fa-regular fa-lightbulb"></i><span>Aún no hay competencias cargadas.</span></p>';
                const count = list?.closest('[data-area-card]')?.querySelector('.academic-area-title small');
                if (count) count.textContent = list.querySelectorAll('[data-competency-id]').length + ' competencias';
            } else if (kind === 'mesh') removeCompactRow(findCompactRow(`[data-mesh-row="${id}"]`, '.academic-mesh-table'));
            else removeCompactRow(findCompactRow(`[data-assignment-row="${id}"]`, '.academic-assignment-table'));
            syncStats();
            window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            window.AppCore.notify('error', 'No se pudo completar la operación', error.message);
        } finally { setBusy(remove, false); }
    });

    const save = (kind, endpoint, render) => {
        const form = forms[kind];
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors(form);
            const button = form.querySelector('[data-submit]');
            setBusy(button, true);
            const isEdit = form.dataset.mode === 'edit';
            try {
                const url = isEdit ? base + '/' + endpoint + '/' + edited[kind] : base + '/' + endpoint;
                const response = await window.AppCore.request(url, { method: isEdit ? 'PUT' : 'POST', body: values(form) });
                render(response.data, !isEdit);
                modals[kind].hide();
                syncStats();
                window.AppCore.notify('success', response.title, response.message);
            } catch (error) {
                showErrors(form, error.payload?.errors);
                window.AppCore.notify('error', 'No se pudo guardar', error.message);
            } finally { setBusy(button, false); }
        });
        modals[kind]._element.addEventListener('hidden.bs.modal', () => resetForm(kind));
    };

    save('area', 'areas', (area, isNew) => {
        const levelId = Number(area.nivel?.id ?? area.nivel_id);
        const list = root.querySelector('[data-area-list="' + levelId + '"]');
        const current = root.querySelector('[data-area-card="' + area.id + '"]');
        const previousLevel = Number(current?.dataset.levelId);
        if (current && previousLevel !== levelId) {
            const previousList = current.parentElement;
            current.remove();
            if (previousList && !previousList.querySelector('[data-area-card]')) {
                previousList.innerHTML = '<p class="academic-empty-inline"><i class="fa-regular fa-folder-open"></i><span>Este nivel aún no tiene áreas curriculares.</span></p>';
            }
        }
        list?.querySelector('.academic-empty-inline')?.remove();
        if (current && previousLevel === levelId) current.outerHTML = areaHtml(area);
        else if (isNew || !current) list?.insertAdjacentHTML('beforeend', areaHtml(area));
        refreshAreaOptions(area);
    });
    save('competency', 'competencias', (item, isNew) => {
        const list = root.querySelector('[data-competency-list="' + item.area_id + '"]');
        const current = root.querySelector('[data-competency-id="' + item.id + '"]');
        const oldList = current?.parentElement;
        if (current && oldList !== list) current.remove();
        list?.querySelector('[data-no-competencies]')?.remove();
        if (current && oldList === list) current.outerHTML = competencyHtml(item);
        else if (isNew) list?.insertAdjacentHTML('beforeend', competencyHtml(item));
        else if (current && oldList !== list) list?.insertAdjacentHTML('beforeend', competencyHtml(item));
        [oldList, list].filter(Boolean).forEach((targetList) => {
            const count = targetList.closest('[data-area-card]')?.querySelector('.academic-area-title small');
            if (count) count.textContent = targetList.querySelectorAll('[data-competency-id]').length + ' competencias';
            if (!targetList.querySelector('[data-competency-id]')) {
                targetList.innerHTML = '<p class="academic-empty-inline" data-no-competencies><i class="fa-regular fa-lightbulb"></i><span>Aún no hay competencias cargadas.</span></p>';
            }
        });
    });
    save('mesh', 'malla', (mesh, isNew) => {
        const current = findCompactRow(`[data-mesh-row="${mesh.id}"]`, '.academic-mesh-table');
        const destination = root.querySelector('[data-mesh-body="' + mesh.grado?.nivel_id + '"]');
        if (current || isNew) upsertCompactRow(current, destination, meshHtml(mesh));
    });
    save('assignment', 'asignaciones-docentes', (assignment, isNew) => {
        const current = findCompactRow(`[data-assignment-row="${assignment.id}"]`, '.academic-assignment-table');
        const destination = root.querySelector('[data-assignment-body="' + assignment.malla?.nivel_id + '"]');
        if (assignment.es_titular) {
            root.querySelectorAll('.academic-assignment-table').forEach((table) => {
                compactTableRows(table)
                    .filter((row) => row.dataset.sectionId === String(assignment.seccion_id)
                        && row.dataset.meshId === String(assignment.malla_curricular_id))
                    .forEach((row) => {
                        const badge = row.querySelector('.academic-assignment-role');
                        if (!badge) return;
                        badge.classList.replace('ac-badge--info', 'ac-badge--neutral');
                        badge.textContent = 'Apoyo';
                    });
            });
        }
        if (current || isNew) upsertCompactRow(current, destination, assignmentHtml(assignment));
    });

    initCompactTables();
    syncStats();
})();
