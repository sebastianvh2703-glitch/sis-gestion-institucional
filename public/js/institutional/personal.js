(() => {
    'use strict';

    const root = document.querySelector('[data-personal-module]');
    if (!root || !window.AppCore) return;

    const baseUrl = root.dataset.resourceBase;
    const tableElement = root.querySelector('[data-personal-table]');
    const form = document.querySelector('[data-personal-form]');
    const trainingForm = document.querySelector('[data-training-form]');
    const personalModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#personalModal'));
    const trainingModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#trainingModal'));
    let activeRecordId = null;
    let initialState = 'activo';
    let table = null;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    })[character]);

    const titleCase = (value) => String(value ?? '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());

    const setBusy = (button, busy, label) => {
        if (!button) return;
        if (busy) {
            button.dataset.originalContent = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Procesando...';
        } else {
            button.disabled = false;
            if (button.dataset.originalContent) button.innerHTML = button.dataset.originalContent;
            else if (label) button.innerHTML = label;
            delete button.dataset.originalContent;
        }
    };

    const clearErrors = (targetForm) => {
        targetForm.querySelectorAll('.is-invalid').forEach((input) => input.classList.remove('is-invalid'));
        targetForm.querySelectorAll('[data-error-for] + .invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
    };

    const showErrors = (targetForm, errors = {}) => {
        Object.entries(errors).forEach(([name, messages]) => {
            const selectorName = name.replaceAll('.', '\\.').replaceAll('[', '\\[').replaceAll(']', '\\]');
            const field = targetForm.querySelector(`[name="${selectorName}"]`) ?? targetForm.querySelector(`[data-error-for="${name}"]`);
            if (!field) return;
            field.classList.add('is-invalid');
            const feedback = field.parentElement?.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este dato.';
        });
    };

    const formObject = (targetForm) => {
        const payload = {};
        for (const [key, value] of new FormData(targetForm).entries()) {
            if (key === '_token' || key === '_method' || value instanceof File) continue;
            const nested = key.match(/^([^[]+)\[([^\]]+)\]$/);
            if (nested) {
                payload[nested[1]] ??= {};
                payload[nested[1]][nested[2]] = value;
            } else {
                payload[key] = value;
            }
        }
        return payload;
    };

    const roleLabel = (record) => titleCase(record.user?.role?.name ?? '');
    const stateBadge = (state) => {
        const variant = state === 'activo' ? 'success' : (state === 'licencia' ? 'warning' : 'neutral');
        return `<span class="ac-badge ac-badge--${variant} staff-state-badge state-${escapeHtml(state)}">${escapeHtml(titleCase(state))}</span>`;
    };

    const cellsFor = (record) => {
        const user = record.user ?? {};
        const firsts = `${user.nombres ?? ''}`.trim().split(/\s+/).map((part) => part[0] ?? '').join('').slice(0, 2).toUpperCase();
        return [
            {
                display: `<span class="table-code tabular-nums">${escapeHtml(record.codigo_empleado)}</span>`,
                '@data-order': record.codigo_empleado ?? '',
            },
            `<div class="personal-identity"><span class="personal-avatar rounded-circle">${escapeHtml(firsts || '?')}</span><div><div class="table-primary-copy">${escapeHtml(user.name)}</div><div class="table-secondary-copy">${escapeHtml(user.email)} · ${escapeHtml(user.tipo_documento)} <span class="tabular-nums">${escapeHtml(user.numero_documento)}</span></div></div></div>`,
            escapeHtml(record.sede?.nombre ?? ''),
            `<span class="ac-badge ac-badge--info">${escapeHtml(roleLabel(record) || 'Sin rol')}</span>`,
            `<span class="ac-badge ac-badge--neutral">${escapeHtml(record.cargo)}</span><div class="table-secondary-copy">${escapeHtml(titleCase(record.tipo_contrato))}</div>`,
            stateBadge(record.estado_laboral),
            `<div class="table-row-actions"><button class="table-action-button" type="button" data-personal-training="${Number(record.id)}" aria-label="Capacitaciones" title="Capacitaciones"><i class="fa-solid fa-award"></i></button><button class="table-action-button" type="button" data-personal-edit="${Number(record.id)}" aria-label="Editar" title="Editar"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-personal-delete="${Number(record.id)}" data-personal-name="${escapeHtml(user.name)}" ${Number(user.id) === Number(root.dataset.currentUserId) ? 'disabled title="No puedes archivar tu propia cuenta"' : 'title="Archivar"'} aria-label="Archivar"><i class="fa-regular fa-trash-can"></i></button></div>`,
        ];
    };

    const syncStats = () => {
        if (!table) return;
        const rows = table.rows().nodes();
        const activeCount = Array.from(rows).filter((row) => row.cells[5]?.textContent.trim() === 'Activo').length;
        document.querySelector('[data-personal-total]').textContent = String(rows.length);
        document.querySelector('[data-personal-active]').textContent = String(activeCount);
    };

    const upsertRow = (record) => {
        const existingNode = Array.from(table.rows().nodes()).find((row) => Number(row.dataset.personalId) === Number(record.id));
        if (existingNode) {
            table.row(existingNode).data(cellsFor(record)).draw(false);
        } else {
            const row = table.row.add(cellsFor(record));
            row.draw(false);
            row.node().dataset.personalId = record.id;
        }
        syncStats();
    };

    const initTable = () => {
        if (!window.jQuery?.fn?.DataTable || !tableElement) return;
        table = window.AppCore.initDataTable(tableElement, {
            language: {
                url: document.querySelector('meta[name="datatable-language-url"]').content,
                emptyTable: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-people-group"></i></span><strong class="ac-empty-state__title">Aún no hay personal registrado</strong><span class="ac-empty-state__description">Agrega colaboradores para asignar roles y responsabilidades.</span></div>',
                zeroRecords: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span><strong class="ac-empty-state__title">No encontramos colaboradores</strong><span class="ac-empty-state__description">Prueba otro nombre, sede, rol o estado laboral.</span></div>',
            },
            pageLength: 10,
            order: [[0, 'asc']],
            columnDefs: [{ targets: [6], orderable: false, searchable: false }],
            layout: { topStart: 'pageLength', topEnd: 'search', bottomStart: 'info', bottomEnd: 'paging' },
        });
        const filters = [
            [root.querySelector('[data-filter-sede]'), 2],
            [root.querySelector('[data-filter-role]'), 3],
            [root.querySelector('[data-filter-state]'), 5],
        ];
        filters.forEach(([select, column]) => select?.addEventListener('change', () => {
            const value = select.value;
            table.column(column).search(value ? `^${window.jQuery.fn.dataTable.util.escapeRegex(value)}$` : '', true, false).draw();
        }));
    };

    const resetForm = () => {
        form.reset();
        clearErrors(form);
        activeRecordId = null;
        initialState = 'activo';
        form.dataset.mode = 'create';
        form.querySelector('[data-personal-method]').value = 'POST';
        form.elements.password_inicial.required = true;
        form.elements.password_inicial.value = '';
        form.querySelector('[data-password-required]').hidden = false;
        form.elements.estado_laboral.querySelectorAll('option').forEach((option) => { option.disabled = false; });
        document.querySelector('#personalModalTitle').textContent = 'Nuevo colaborador';
        document.querySelector('[data-personal-submit] span').textContent = 'Crear colaborador';
    };

    const fillForm = (record) => {
        const user = record.user ?? {};
        const fields = {
            tipo_documento: user.tipo_documento,
            numero_documento: user.numero_documento,
            nombres: user.nombres,
            apellido_paterno: user.apellido_paterno,
            apellido_materno: user.apellido_materno,
            email: user.email,
            telefono_movil: user.telefono_movil,
            sede_id: record.sede?.id,
            role_id: user.role?.id,
            codigo_empleado: record.codigo_empleado,
            cargo: record.cargo,
            especialidad_pedagogica: record.especialidad_pedagogica,
            numero_colegiatura: record.numero_colegiatura,
            tipo_contrato: record.tipo_contrato,
            fecha_ingreso: record.fecha_ingreso,
            estado_laboral: record.estado_laboral,
        };
        Object.entries(fields).forEach(([name, value]) => { if (form.elements[name]) form.elements[name].value = value ?? ''; });
        initialState = record.estado_laboral;
        if (Number(user.id) === Number(root.dataset.currentUserId)) {
            form.elements.estado_laboral.querySelectorAll('option').forEach((option) => {
                option.disabled = ['licencia', 'cesado'].includes(option.value);
            });
        }
        Object.entries(record.ficha_medica_json ?? {}).forEach(([name, value]) => {
            const field = form.querySelector(`[name="ficha_medica_json[${name}]"]`);
            if (field) field.value = value ?? '';
        });
    };

    const openEdit = async (id, button) => {
        setBusy(button, true);
        try {
            const response = await window.AppCore.request(`${baseUrl}/${id}`);
            const record = response.data;
            resetForm();
            activeRecordId = Number(id);
            form.dataset.mode = 'edit';
            form.querySelector('[data-personal-method]').value = 'PUT';
            form.elements.password_inicial.required = false;
            form.querySelector('[data-password-required]').hidden = true;
            fillForm(record);
            document.querySelector('#personalModalTitle').textContent = `Editar ${record.user?.name ?? 'colaborador'}`;
            document.querySelector('[data-personal-submit] span').textContent = 'Guardar cambios';
            personalModal.show();
        } catch (error) {
            window.AppCore.notify('error', 'No se pudo cargar la ficha', error.message);
        } finally {
            setBusy(button, false);
        }
    };

    const trainingItem = (item, personalId) => `<article class="training-item"><span class="training-item-icon rounded-circle"><i class="fa-solid fa-certificate"></i></span><div class="training-item-copy"><strong>${escapeHtml(item.titulo)}</strong><small>${escapeHtml(item.institucion_emisora || 'Institución emisora no indicada')} · <span class="tabular-nums">${item.horas_lectivas ? `${Number(item.horas_lectivas)} horas` : 'Horas no indicadas'}</span> · <span class="tabular-nums">${escapeHtml(item.fecha_obtencion || 'Fecha no indicada')}</span></small></div><div class="training-item-actions">${item.certificado_url ? `<a class="table-action-button" href="${escapeHtml(item.certificado_url)}" target="_blank" rel="noopener" aria-label="Abrir certificado" title="Abrir certificado"><i class="fa-regular fa-file-lines"></i></a>` : ''}<button class="table-action-button action-danger" type="button" data-training-delete="${Number(item.id)}" data-training-person="${Number(personalId)}" aria-label="Eliminar capacitación" title="Eliminar"><i class="fa-regular fa-trash-can"></i></button></div></article>`;

    const loadTraining = async (personalId) => {
        const list = document.querySelector('[data-training-list]');
        list.innerHTML = '<div class="table-loading-cell"><i class="fa-solid fa-spinner fa-spin"></i> Cargando historial...</div>';
        try {
            const response = await window.AppCore.request(`${baseUrl}/${personalId}/capacitaciones`);
            const items = response.data.items ?? [];
            list.innerHTML = items.length
                ? items.map((item) => trainingItem(item, personalId)).join('')
                : '<div class="ac-empty-state training-empty" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-regular fa-folder-open"></i></span><strong class="ac-empty-state__title">Sin capacitaciones</strong><span class="ac-empty-state__description">Agrega cursos y certificaciones para completar el historial profesional.</span></div>';
        } catch (error) {
            list.innerHTML = '<div class="training-empty is-error"><i class="fa-solid fa-triangle-exclamation"></i><span>No se pudo cargar el historial.</span></div>';
            window.AppCore.notify('error', 'Error al cargar capacitaciones', error.message);
        }
    };

    const openTraining = async (id, button) => {
        setBusy(button, true);
        activeRecordId = Number(id);
        trainingForm.reset();
        clearErrors(trainingForm);
        try {
            const response = await window.AppCore.request(`${baseUrl}/${id}`);
            document.querySelector('[data-training-person-name]').textContent = `${response.data.user?.name ?? 'Colaborador'} · ${response.data.cargo}`;
            await loadTraining(id);
            trainingModal.show();
        } catch (error) {
            window.AppCore.notify('error', 'No se pudo cargar la ficha', error.message);
        } finally {
            setBusy(button, false);
        }
    };

    document.querySelector('[data-personal-create]')?.addEventListener('click', () => {
        resetForm();
        personalModal.show();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors(form);
        const button = form.querySelector('[data-personal-submit]');
        const editing = form.dataset.mode === 'edit';
        const nextState = form.elements.estado_laboral.value;
        if (editing && nextState !== initialState && nextState !== 'activo') {
            const stateName = nextState === 'licencia' ? 'licencia y suspenderá el acceso' : 'cese y desactivará el acceso';
            const confirmed = await window.AppCore.confirm({
                title: nextState === 'licencia' ? 'Confirmar licencia' : 'Confirmar cese laboral',
                text: `El cambio registrará ${stateName} para este colaborador.`,
                confirmText: nextState === 'licencia' ? 'Confirmar licencia' : 'Confirmar cese',
            });
            if (!confirmed) return;
        }
        setBusy(button, true);
        try {
            const response = await window.AppCore.request(editing ? `${baseUrl}/${activeRecordId}` : baseUrl, {
                method: editing ? 'PUT' : 'POST',
                body: formObject(form),
            });
            upsertRow(response.data);
            personalModal.hide();
            window.AppCore.notify('success', response.title, response.message);
            initialState = response.data.estado_laboral;
        } catch (error) {
            showErrors(form, error.payload?.errors);
            window.AppCore.notify('error', error.status === 403 ? 'Acceso o límite denegado' : 'No se pudo guardar', error.message);
        } finally {
            setBusy(button, false);
        }
    });

    tableElement.addEventListener('click', async (event) => {
        const editButton = event.target.closest('[data-personal-edit]');
        const trainingButton = event.target.closest('[data-personal-training]');
        const deleteButton = event.target.closest('[data-personal-delete]');

        if (editButton) return openEdit(editButton.dataset.personalEdit, editButton);
        if (trainingButton) return openTraining(trainingButton.dataset.personalTraining, trainingButton);
        if (!deleteButton) return;

        const confirmed = await window.AppCore.confirm({
            title: 'Archivar colaborador',
            text: `Se desactivará el acceso de ${deleteButton.dataset.personalName} y se archivará su ficha laboral.`,
            confirmText: 'Archivar',
        });
        if (!confirmed) return;
        setBusy(deleteButton, true);
        try {
            const response = await window.AppCore.request(`${baseUrl}/${deleteButton.dataset.personalDelete}`, { method: 'DELETE' });
            const row = deleteButton.closest('tr');
            if (table) table.row(row).remove().draw(false);
            syncStats();
            window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            window.AppCore.notify('error', 'No se pudo archivar', error.message);
        } finally {
            setBusy(deleteButton, false);
        }
    });

    trainingForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors(trainingForm);
        const button = trainingForm.querySelector('[data-training-submit]');
        const body = new FormData(trainingForm);
        setBusy(button, true);
        try {
            const response = await window.AppCore.request(`${baseUrl}/${activeRecordId}/capacitaciones`, { method: 'POST', body });
            trainingForm.reset();
            await loadTraining(activeRecordId);
            window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            showErrors(trainingForm, error.payload?.errors);
            window.AppCore.notify('error', 'No se pudo registrar', error.message);
        } finally {
            setBusy(button, false);
        }
    });

    document.querySelector('[data-training-list]').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-training-delete]');
        if (!button) return;
        const confirmed = await window.AppCore.confirm({
            title: 'Eliminar capacitación',
            text: 'Se eliminará el registro y el archivo de certificado asociado.',
            confirmText: 'Eliminar',
        });
        if (!confirmed) return;
        setBusy(button, true);
        try {
            const response = await window.AppCore.request(`${baseUrl}/${button.dataset.trainingPerson}/capacitaciones/${button.dataset.trainingDelete}`, { method: 'DELETE' });
            await loadTraining(button.dataset.trainingPerson);
            window.AppCore.notify('success', response.title, response.message);
        } catch (error) {
            window.AppCore.notify('error', 'No se pudo eliminar', error.message);
        } finally {
            setBusy(button, false);
        }
    });

    document.querySelector('#personalModal').addEventListener('hidden.bs.modal', resetForm);
    initTable();
})();
