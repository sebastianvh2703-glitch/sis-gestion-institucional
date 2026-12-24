(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const tableElement = document.querySelector('#studentsTable');
        const form = document.querySelector('[data-student-form]');
        const modalElement = document.querySelector('#studentModal');
        const list = document.querySelector('[data-guardian-list]');
        if (!tableElement || !form || !modalElement || !list || !window.AppCore) return;

        const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
        const stateFilter = document.querySelector('[data-student-state-filter]');
        if (stateFilter) stateFilter.value = stateFilter.dataset.selected ?? '';
        const escapeHtml = (value = '') => String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[character]);
        const studentStates = {
            activo: 'Activo', retirado: 'Retirado', trasladado: 'Trasladado', egresado: 'Egresado',
        };
        const studentStatusVariants = {
            activo: 'success', retirado: 'neutral', trasladado: 'warning', egresado: 'info',
        };
        const table = window.jQuery?.fn?.DataTable
            ? window.AppCore.initDataTable(tableElement, {
                serverSide: true,
                processing: true,
                ajax: {
                    url: tableElement.dataset.source,
                    data: (parameters) => { parameters.estado = stateFilter?.value ?? ''; },
                },
                columns: [
                    { data: null, render: (_value, type, row) => {
                        if (type !== 'display') return row.nombres;
                        return `<div class="person-cell"><span class="person-avatar rounded-circle">${escapeHtml(row.iniciales)}</span><span><strong>${escapeHtml(row.nombres)}</strong><small>${row.edad === null ? 'Edad no registrada' : `${escapeHtml(row.edad)} años`} · ${escapeHtml(row.sexo)}</small><small>${escapeHtml(row.tipo_documento)} <span class="tabular-nums">${escapeHtml(row.numero_documento)}</span> · SIAGIE <span class="tabular-nums">${escapeHtml(row.codigo_siagie)}</span></small></span></div>`;
                    } },
                    { data: 'apoderados_count', render: (value, type) => type === 'display'
                        ? `<span class="family-count"><i class="fa-solid fa-user-group"></i>${escapeHtml(value)} apoderado(s)</span>` : value },
                    { data: null, render: (_value, type, row) => {
                        if (type !== 'display') return row.grado ?? '';
                        return row.grado
                            ? `<span class="cell-primary">${escapeHtml(row.nivel)} · ${escapeHtml(row.grado)}</span><small class="cell-muted">Sección ${escapeHtml(row.seccion)} · ${escapeHtml(studentStates[row.matricula_estado] ?? row.matricula_estado)}</small>`
                            : '<span class="cell-muted">Sin matrícula para el año activo</span>';
                    } },
                    { data: 'estado', render: (value, type) => type === 'display'
                        ? `<span class="ac-badge ac-badge--${studentStatusVariants[value] ?? 'neutral'}">${escapeHtml(studentStates[value] ?? value)}</span>` : value },
                    { data: null, orderable: false, searchable: false, render: (_value, type, row) => type === 'display'
                        ? `<div class="row-actions"><button class="table-action" type="button" title="Editar ficha" aria-label="Editar ficha" data-student-edit data-endpoint="/administracion/estudiantes/${row.id}"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action action-danger" type="button" title="Archivar ficha" aria-label="Archivar ficha" data-student-delete data-endpoint="/administracion/estudiantes/${row.id}" data-name="${escapeHtml(row.nombres)}"><i class="fa-regular fa-trash-can"></i></button></div>` : '' },
                ],
                pageLength: 10,
                order: [[0, 'asc']],
                autoWidth: false,
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    search: '',
                    searchPlaceholder: 'Buscar por DNI, SIAGIE o apellidos…',
                    lengthMenu: 'Mostrar _MENU_ fichas',
                    info: '_START_–_END_ de _TOTAL_ estudiantes',
                    infoEmpty: 'Sin estudiantes registrados',
                    emptyTable: '<div class="dt-empty-state"><i class="fa-solid fa-children" aria-hidden="true"></i><strong>Aún no hay fichas de estudiantes</strong><span>Registra al primer estudiante para iniciar el padrón escolar.</span></div>',
                    zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><strong>No encontramos estudiantes</strong><span>Prueba con otro nombre, DNI o código SIAGIE.</span></div>',
                    paginate: { previous: 'Anterior', next: 'Siguiente' },
                },
                lengthMenu: [10, 25, 50, 100],
                dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
            })
            : null;

        const resetErrors = () => {
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach((feedback) => {
                feedback.textContent = '';
                if (feedback.hasAttribute('data-guardian-error')) feedback.hidden = true;
            });
        };

        const clearForm = () => {
            form.reset();
            form.dataset.studentId = '';
            form.querySelector('[name="tiene_discapacidad"]').checked = false;
            list.replaceChildren();
            resetErrors();
            const firstTab = modalElement.querySelector('[data-bs-target="#studentTabPersonal"]');
            if (firstTab) window.bootstrap.Tab.getOrCreateInstance(firstTab).show();
        };

        modalElement.addEventListener('hidden.bs.modal', () => {
            clearForm();
            document.querySelector('#studentModalTitle').textContent = 'Nuevo estudiante';
            form.querySelector('[data-submit-button]').innerHTML = '<i class="fa-solid fa-check me-2"></i>Guardar ficha';
        });

        const guardianRow = (data = null) => {
            const template = document.querySelector('#guardianTemplate');
            const row = template.content.firstElementChild.cloneNode(true);
            const index = list.children.length;
            row.querySelectorAll('[data-link-field]').forEach((field) => {
                field.name = `apoderados[${index}][${field.dataset.linkField}]`;
            });
            row.querySelector('[data-guardian-id]').name = `apoderados[${index}][apoderado_id]`;
            row.querySelectorAll('[data-new-field]').forEach((field) => {
                field.name = `apoderados[${index}][nuevo][${field.dataset.newField}]`;
            });
            row.querySelector('[data-guardian-mode]').addEventListener('change', (event) => {
                const isNew = event.currentTarget.value === 'new';
                row.querySelector('[data-existing-wrap]').hidden = isNew;
                row.querySelector('[data-new-fields]').hidden = !isNew;
                row.querySelector('[data-guardian-id]').disabled = isNew;
                row.querySelector('[data-guardian-search]').disabled = isNew;
                row.querySelector('[data-new-fields]').querySelectorAll('input, select').forEach((field) => {
                    field.disabled = !isNew;
                });
            });
            const guardianSearch = row.querySelector('[data-guardian-search]');
            const guardianSelect = row.querySelector('[data-guardian-id]');
            let guardianSearchTimer;
            const loadGuardianOptions = async (search) => {
                try {
                    const url = new URL(form.dataset.guardianOptionsUrl, window.location.origin);
                    if (search) url.searchParams.set('q', search);
                    const result = await window.AppCore.request(url.toString());
                    const selected = guardianSelect.value;
                    guardianSelect.replaceChildren(new Option('Selecciona apoderado', ''));
                    result.data.items.forEach((item) => guardianSelect.add(new Option(item.label, String(item.id))));
                    if (selected && [...guardianSelect.options].some((option) => option.value === selected)) guardianSelect.value = selected;
                } catch (error) {
                    window.AppCore.notify('error', 'No se pudieron buscar apoderados', error.message);
                }
            };
            guardianSearch.addEventListener('input', () => {
                window.clearTimeout(guardianSearchTimer);
                guardianSearchTimer = window.setTimeout(() => loadGuardianOptions(guardianSearch.value.trim()), 250);
            });
            guardianSearch.addEventListener('focus', () => {
                if (guardianSelect.options.length === 1) loadGuardianOptions(guardianSearch.value.trim());
            });
            row.querySelector('[data-guardian-remove]').addEventListener('click', () => {
                row.remove();
                reindexGuardianRows();
            });
            row.querySelector('[data-guardian-mode]').dispatchEvent(new Event('change'));
            if (data) {
                if (data.id) {
                    const label = `${data.apellido_paterno ?? ''} ${data.apellido_materno ?? ''} ${data.nombres ?? ''} · ${data.numero_documento ?? ''}`.trim();
                    guardianSelect.add(new Option(label, String(data.id)));
                    row.querySelector('[data-guardian-id]').value = String(data.id);
                } else {
                    const mode = row.querySelector('[data-guardian-mode]');
                    mode.value = 'new';
                    mode.dispatchEvent(new Event('change'));
                    Object.entries(data).forEach(([key, value]) => {
                        const field = row.querySelector(`[data-new-field="${CSS.escape(key)}"]`);
                        if (field) field.value = value ?? '';
                    });
                }
                const link = data.vinculo ?? data.pivot ?? {};
                row.querySelector('[data-link-field="parentesco"]').value = link.parentesco ?? data.parentesco_principal ?? 'madre';
                ['es_responsable_economico', 'autorizado_recojo', 'es_contacto_emergencia', 'vive_con_estudiante'].forEach((key) => {
                    row.querySelector(`[data-link-field="${key}"]`).checked = Boolean(link[key]);
                });
            }
            list.append(row);
            return row;
        };

        const reindexGuardianRows = () => list.querySelectorAll('[data-guardian-card]').forEach((row, index) => {
            row.querySelectorAll('[data-link-field]').forEach((field) => {
                field.name = `apoderados[${index}][${field.dataset.linkField}]`;
            });
            row.querySelector('[data-guardian-id]').name = `apoderados[${index}][apoderado_id]`;
            row.querySelectorAll('[data-new-field]').forEach((field) => {
                field.name = `apoderados[${index}][nuevo][${field.dataset.newField}]`;
            });
        });

        const showFieldErrors = (errors = {}) => {
            resetErrors();
            Object.entries(errors).forEach(([key, messages]) => {
                const fieldName = key.split('.').map((part, index) => index === 0 ? part : `[${part}]`).join('');
                const field = Array.from(form.elements).find((element) => element.name === fieldName);
                if (field) {
                    field.classList.add('is-invalid');
                    const feedback = field.parentElement?.querySelector('.invalid-feedback');
                    if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
                    return;
                }
                if (key.startsWith('apoderados')) {
                    const feedback = form.querySelector('[data-guardian-error]');
                    feedback.textContent = messages?.[0] ?? 'Revisa los vínculos familiares.';
                    feedback.hidden = false;
                }
            });
            const firstInvalidTab = form.querySelector('.is-invalid')?.closest('.tab-pane');
            if (firstInvalidTab) {
                const tabButton = modalElement.querySelector(`[data-bs-target="#${firstInvalidTab.id}"]`);
                if (tabButton) window.bootstrap.Tab.getOrCreateInstance(tabButton).show();
            }
        };

        const fillStudent = (student) => {
            Object.entries(student).forEach(([key, value]) => {
                if (['apoderados', 'matriculas', 'ficha_medica_json'].includes(key)) return;
                const field = form.elements.namedItem(key);
                if (field && field.type !== 'checkbox') field.value = value ?? '';
            });
            form.elements.namedItem('tiene_discapacidad').checked = Boolean(student.tiene_discapacidad);
            const health = student.ficha_medica_json ?? {};
            Object.entries(health).forEach(([key, value]) => {
                const field = form.elements.namedItem(`ficha_medica_json[${key}]`);
                if (field) field.value = value ?? '';
            });
            (student.apoderados ?? []).forEach((guardian) => guardianRow(guardian));
        };

        const startCreate = () => {
            clearForm();
            document.querySelector('#studentModalTitle').textContent = 'Nuevo estudiante';
            form.querySelector('[data-submit-button]').innerHTML = '<i class="fa-solid fa-check me-2"></i>Guardar ficha';
            guardianRow();
            modal.show();
        };

        document.querySelector('[data-student-create]')?.addEventListener('click', startCreate);
        document.querySelector('[data-guardian-add]')?.addEventListener('click', () => guardianRow());

        document.addEventListener('click', async (event) => {
            const editButton = event.target.closest('[data-student-edit]');
            if (editButton) {
                clearForm();
                resetErrors();
                const buttonLabel = editButton.innerHTML;
                editButton.disabled = true;
                editButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                try {
                    const response = await window.AppCore.request(editButton.dataset.endpoint);
                    form.dataset.studentId = response.data.id;
                    fillStudent(response.data);
                    document.querySelector('#studentModalTitle').textContent = 'Editar ficha';
                    form.querySelector('[data-submit-button]').innerHTML = '<i class="fa-solid fa-check me-2"></i>Guardar cambios';
                    modal.show();
                } catch (error) {
                    window.AppCore.notify('error', 'No se pudo cargar la ficha', error.message);
                } finally {
                    editButton.disabled = false;
                    editButton.innerHTML = buttonLabel;
                }
            }

            const deleteButton = event.target.closest('[data-student-delete]');
            if (deleteButton) {
                const confirmed = await window.AppCore.confirm({
                    title: '¿Archivar esta ficha?',
                    text: `${deleteButton.dataset.name} dejará de aparecer en el padrón activo. La matrícula histórica se conservará.`,
                    confirmText: 'Archivar ficha',
                });
                if (!confirmed) return;
                deleteButton.disabled = true;
                try {
                    const response = await window.AppCore.request(deleteButton.dataset.endpoint, { method: 'DELETE' });
                    window.AppCore.notify('success', response.title, response.message);
                    if (table) table.ajax.reload(null, false);
                } catch (error) {
                    window.AppCore.notify('error', 'No se pudo archivar la ficha', error.message);
                    deleteButton.disabled = false;
                }
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            resetErrors();
            const button = form.querySelector('[data-submit-button]');
            const original = button.innerHTML;
            const payload = {};
            Array.from(form.elements).forEach((field) => {
                if (!field.name || field.disabled || ['submit', 'button'].includes(field.type)) return;
                if (field.name.startsWith('apoderados[')) return;
                if (field.name.startsWith('ficha_medica_json[')) {
                    payload.ficha_medica_json ??= {};
                    payload.ficha_medica_json[field.name.match(/\[(.+)\]/)?.[1]] = field.value.trim() || null;
                    return;
                }
                if (field.type === 'checkbox') payload[field.name] = field.checked;
                else payload[field.name] = field.value.trim() || null;
            });
            payload.apoderados = Array.from(list.querySelectorAll('[data-guardian-card]')).map((row) => {
                const mode = row.querySelector('[data-guardian-mode]').value;
                const link = { parentesco: row.querySelector('[data-link-field="parentesco"]').value };
                ['es_responsable_economico', 'autorizado_recojo', 'es_contacto_emergencia', 'vive_con_estudiante'].forEach((key) => {
                    link[key] = row.querySelector(`[data-link-field="${key}"]`).checked;
                });
                if (mode === 'existing') link.apoderado_id = row.querySelector('[data-guardian-id]').value || null;
                else {
                    link.nuevo = {};
                    row.querySelectorAll('[data-new-field]').forEach((field) => {
                        link.nuevo[field.dataset.newField] = field.value.trim() || null;
                    });
                }
                return link;
            });

            if (payload.apoderados.length === 0) {
                const guardianError = form.querySelector('[data-guardian-error]');
                guardianError.textContent = 'Vincula al menos un apoderado para guardar la ficha.';
                guardianError.hidden = false;
                window.bootstrap.Tab.getOrCreateInstance(modalElement.querySelector('[data-bs-target="#studentTabGuardians"]')).show();
                return;
            }

            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Guardando…';
            try {
                const studentId = form.dataset.studentId;
                const response = await window.AppCore.request(studentId ? `${form.dataset.resourceBase}/${studentId}` : form.dataset.resourceBase, {
                    method: studentId ? 'PUT' : 'POST',
                    body: payload,
                });
                window.AppCore.notify('success', response.title, response.message);
                modal.hide();
                if (table) table.ajax.reload(null, false);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showFieldErrors(error.payload.errors);
                else window.AppCore.notify('error', error.status === 403 ? 'Acceso denegado' : 'No se pudo guardar', error.message);
            } finally {
                button.disabled = false;
                button.innerHTML = original;
            }
        });

        stateFilter?.addEventListener('change', () => table?.ajax.reload());
    });
})();
