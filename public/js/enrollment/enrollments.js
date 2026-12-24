(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const tableElement = document.querySelector('#enrollmentsTable');
        const createForm = document.querySelector('[data-enrollment-form]');
        const movementForm = document.querySelector('[data-movement-form]');
        const createModalElement = document.querySelector('#enrollmentCreateModal');
        const movementModalElement = document.querySelector('#enrollmentMoveModal');
        const historyModalElement = document.querySelector('#enrollmentHistoryModal');
        if (!tableElement || !createForm || !movementForm || !window.AppCore) return;

        const todayLocal = () => {
            const date = new Date();
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        const createModal = window.bootstrap.Modal.getOrCreateInstance(createModalElement);
        const movementModal = window.bootstrap.Modal.getOrCreateInstance(movementModalElement);
        const historyModal = window.bootstrap.Modal.getOrCreateInstance(historyModalElement);
        const filters = [...document.querySelectorAll('[data-enrollment-filter]')];
        const escapeHtml = (value = '') => String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[character]);
        const enrollmentStates = {
            pre_matriculado: 'Pre-matrícula', matriculado: 'Matriculado',
            retirado: 'Retirado', trasladado_salida: 'Traslado externo',
        };
        const enrollmentTypes = {
            regular: 'Regular', traslado_ingreso: 'Traslado de ingreso', reincorporacion: 'Reincorporación',
        };
        const table = window.jQuery?.fn?.DataTable
            ? window.AppCore.initDataTable(tableElement, {
                serverSide: true,
                processing: true,
                ajax: {
                    url: tableElement.dataset.source,
                    data: (parameters) => {
                        filters.forEach((filter) => {
                            const key = filter.dataset.enrollmentFilter;
                            parameters[{ level: 'nivel', grade: 'grado', section: 'seccion', state: 'estado' }[key]] = filter.value;
                        });
                    },
                },
                columns: [
                    { data: null, render: (_value, type, row) => {
                        if (type !== 'display') return row.estudiante;
                        const debt = Number(row.cuotas_impagas_count) > 0;
                        return `<div class="person-cell"><span class="person-avatar person-avatar-blue rounded-circle">${escapeHtml(row.iniciales)}</span><span><strong>${escapeHtml(row.estudiante)}</strong><small>${escapeHtml(row.tipo_documento)} <span class="tabular-nums">${escapeHtml(row.numero_documento)}</span> · <span class="tabular-nums">${escapeHtml(row.codigo)}</span></small><span class="ac-badge ac-badge--${debt ? 'warning' : 'success'} mt-1">${debt ? 'Con deuda' : 'Al día'}</span></span></div>`;
                    } },
                    { data: null, render: (_value, type, row) => type === 'display'
                        ? `<span class="cell-primary">${escapeHtml(row.nivel ?? '—')}</span><small class="cell-muted">${escapeHtml(row.grado ?? 'Sin grado')}</small>`
                        : `${row.nivel ?? ''} ${row.grado ?? ''}` },
                    { data: null, render: (_value, type, row) => {
                        if (type !== 'display') return row.seccion ?? '';
                        const percent = row.aforo ? Math.min(100, Math.round(row.ocupadas / row.aforo * 100)) : 0;
                        return `<div class="occupancy-cell"><div><strong>${escapeHtml(row.seccion ?? 'Sin sección')}</strong><span class="tabular-nums">${escapeHtml(row.ocupadas)} / ${escapeHtml(row.aforo)} · ${Math.max(0, Number(row.aforo) - Number(row.ocupadas))} vacantes</span></div><div class="occupancy-track"><span style="width: ${percent}%"></span></div></div>`;
                    } },
                    { data: 'fecha_matricula', render: (value, type, row) => {
                        if (type !== 'display') return value ?? '';
                        const date = value ? value.split('-').reverse().join('/') : '—';
                        return `<span class="cell-primary tabular-nums">${escapeHtml(date)}</span><small class="cell-muted">${escapeHtml(enrollmentTypes[row.tipo_matricula] ?? row.tipo_matricula)}</small>`;
                    } },
                    { data: 'estado', render: (value, type) => type === 'display'
                        ? `<span class="ac-badge ac-badge--${value === 'matriculado' ? 'success' : value === 'pre_matriculado' ? 'warning' : 'neutral'}">${escapeHtml(enrollmentStates[value] ?? value)}</span>` : value },
                    { data: 'movimientos_count', render: (value, type) => type === 'display'
                        ? `<span class="movement-count"><i class="fa-solid fa-arrow-right-arrow-left"></i>${escapeHtml(value)}</span>` : value },
                    { data: null, orderable: false, searchable: false, render: (_value, type, row) => {
                        if (type !== 'display') return '';
                        const history = `<button class="table-action" type="button" title="Ver historial" aria-label="Ver historial" data-enrollment-history data-endpoint="/administracion/matriculas/${row.id}"><i class="fa-solid fa-clock-rotate-left"></i></button>`;
                        const move = ['pre_matriculado', 'matriculado'].includes(row.estado)
                            ? `<button class="table-action" type="button" title="Registrar movimiento" aria-label="Registrar movimiento" data-enrollment-move data-endpoint="/administracion/matriculas/${row.id}/movimientos" data-name="${escapeHtml(row.estudiante)}" data-grade="${escapeHtml(row.grado_id)}" data-section="${escapeHtml(row.seccion_id)}"><i class="fa-solid fa-arrow-right-arrow-left"></i></button>`
                            : '';
                        return `<div class="row-actions">${history}${move}</div>`;
                    } },
                ],
                pageLength: 10,
                order: [[0, 'asc']],
                autoWidth: false,
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    search: '',
                    searchPlaceholder: 'Buscar por nombre, documento o código…',
                    lengthMenu: 'Mostrar _MENU_ matrículas',
                    info: '_START_–_END_ de _TOTAL_ matrículas',
                    infoEmpty: 'Sin matrículas registradas',
                    zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i><strong>No hay matrículas con estos filtros</strong><span>Amplía la búsqueda o limpia los filtros para ver más resultados.</span></div>',
                    emptyTable: '<div class="dt-empty-state"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i><strong>Aún no hay matrículas este año</strong><span>Selecciona Nueva matrícula para asignar estudiantes a una sección.</span></div>',
                    paginate: { previous: 'Anterior', next: 'Siguiente' },
                },
                lengthMenu: [10, 25, 50, 100],
                dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
            })
            : null;

        filters.forEach((filter) => filter.addEventListener('change', () => table?.ajax.reload()));

        const availableStudentSearch = document.querySelector('[data-available-student-search]');
        const availableStudentSelect = createForm.elements.namedItem('estudiante_id');
        let studentSearchTimer;
        const loadAvailableStudents = async (search = '') => {
            try {
                const url = new URL(tableElement.dataset.studentsSource, window.location.origin);
                if (search) url.searchParams.set('q', search);
                const result = await window.AppCore.request(url.toString());
                const selected = availableStudentSelect.value;
                const selectedLabel = availableStudentSelect.selectedOptions[0]?.textContent;
                availableStudentSelect.replaceChildren(new Option('Selecciona estudiante disponible', ''));
                result.data.items.forEach((student) => availableStudentSelect.add(new Option(student.label, String(student.id))));
                if (selected && ![...availableStudentSelect.options].some((option) => option.value === selected)) {
                    availableStudentSelect.add(new Option(selectedLabel ?? 'Estudiante seleccionado', selected));
                }
                if (selected) availableStudentSelect.value = selected;
            } catch (error) {
                window.AppCore.notify('error', 'No se pudieron buscar estudiantes', error.message);
            }
        };
        availableStudentSearch?.addEventListener('input', () => {
            window.clearTimeout(studentSearchTimer);
            studentSearchTimer = window.setTimeout(() => loadAvailableStudents(availableStudentSearch.value.trim()), 250);
        });

        const resetErrors = (form) => {
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
        };
        const displayErrors = (form, errors = {}) => {
            resetErrors(form);
            Object.entries(errors).forEach(([key, messages]) => {
                const name = key.split('.').map((part, index) => index === 0 ? part : `[${part}]`).join('');
                const field = Array.from(form.elements).find((element) => element.name === name);
                if (!field) return;
                field.classList.add('is-invalid');
                const feedback = field.parentElement?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
            });
        };
        const serialize = (form) => Object.fromEntries(Array.from(form.elements)
            .filter((field) => field.name && !field.disabled && !['submit', 'button'].includes(field.type))
            .map((field) => [field.name, field.value.trim() || null]));
        const setBusy = (button, busy, idleLabel) => {
            button.disabled = busy;
            button.innerHTML = busy
                ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando…'
                : idleLabel;
        };

        const createButton = document.querySelector('[data-enrollment-create]');
        createButton?.addEventListener('click', () => {
            createForm.reset();
            resetErrors(createForm);
            createForm.querySelector('[name="fecha_matricula"]').value = todayLocal();
            loadAvailableStudents(availableStudentSearch?.value.trim() ?? '');
            createModal.show();
        });

        const sectionSelect = createForm.querySelector('[name="seccion_id"]');
        sectionSelect?.addEventListener('change', () => {
            const option = sectionSelect.selectedOptions[0];
            if (option?.value && Number(option.dataset.occupied) >= Number(option.dataset.capacity)) {
                window.AppCore.notify('warning', 'Sección completa', 'Selecciona otra sección con vacantes disponibles.');
                sectionSelect.value = '';
            }
        });

        createForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            resetErrors(createForm);
            const button = createForm.querySelector('[data-enrollment-submit]');
            const idleLabel = '<i class="fa-solid fa-check me-2"></i>Confirmar matrícula';
            setBusy(button, true, idleLabel);
            try {
                const response = await window.AppCore.request(createForm.dataset.resourceBase, {
                    method: 'POST',
                    body: serialize(createForm),
                });
                window.AppCore.notify('success', response.title, response.message);
                createModal.hide();
                if (table) table.ajax.reload(null, false);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) displayErrors(createForm, error.payload.errors);
                else if (error.status === 403) {
                    const title = error.payload?.title ?? 'Cupo del plan no disponible';
                    if (window.Swal) {
                        await window.Swal.fire({
                            icon: 'warning',
                            title,
                            text: error.message,
                            confirmButtonText: 'Entendido',
                            buttonsStyling: false,
                            customClass: { popup: 'app-swal-popup', confirmButton: 'btn app-swal-confirm' },
                        });
                    } else window.AppCore.notify('warning', title, error.message);
                } else window.AppCore.notify('error', 'No se pudo registrar la matrícula', error.message);
            } finally {
                setBusy(button, false, idleLabel);
            }
        });

        const destinationWrap = movementForm.querySelector('[data-destination-wrap]');
        const movementType = movementForm.elements.namedItem('tipo_movimiento');
        const destination = movementForm.elements.namedItem('seccion_destino_id');
        let movementEndpoint = '';
        let currentSectionId = '';
        const syncMovementFields = () => {
            const changeSection = movementType.value === 'cambio_seccion';
            destinationWrap.hidden = !changeSection;
            destination.disabled = !changeSection;
            destination.required = changeSection;
            if (!changeSection) destination.value = '';
        };
        movementType.addEventListener('change', syncMovementFields);
        syncMovementFields();

        document.addEventListener('click', async (event) => {
            const moveButton = event.target.closest('[data-enrollment-move]');
            if (moveButton) {
                movementForm.reset();
                resetErrors(movementForm);
                movementEndpoint = moveButton.dataset.endpoint;
                currentSectionId = moveButton.dataset.section;
                movementForm.dataset.grade = moveButton.dataset.grade;
                movementForm.querySelector('[data-movement-student]').textContent = moveButton.dataset.name;
                movementForm.elements.namedItem('fecha_efectiva').value = todayLocal();
                destination.value = '';
                Array.from(destination.options).forEach((option) => {
                    const isCurrent = option.value === currentSectionId;
                    const sameGrade = option.dataset.grade === movementForm.dataset.grade;
                    const hasVacancy = Number(option.dataset.occupied) < Number(option.dataset.capacity);
                    option.hidden = option.value !== '' && (!sameGrade || isCurrent || !hasVacancy);
                    option.disabled = option.hidden;
                });
                syncMovementFields();
                movementModal.show();
                return;
            }

            const historyButton = event.target.closest('[data-enrollment-history]');
            if (historyButton) {
                const content = historyModalElement.querySelector('[data-history-content]');
                content.innerHTML = '<div class="history-loading"><i class="fa-solid fa-spinner fa-spin"></i> Cargando trazabilidad…</div>';
                historyModal.show();
                try {
                    const response = await window.AppCore.request(historyButton.dataset.endpoint);
                    renderHistory(content, response.data);
                } catch (error) {
                    content.innerHTML = '';
                    const message = document.createElement('p');
                    message.className = 'history-empty';
                    message.textContent = error.message;
                    content.append(message);
                    window.AppCore.notify('error', 'No se pudo cargar el historial', error.message);
                }
            }
        });

        const renderHistory = (content, enrollment) => {
            const movements = enrollment.movimientos ?? [];
            content.replaceChildren();
            const header = document.createElement('div');
            header.className = 'history-enrollment-head';
            header.innerHTML = `<span class="history-code">${escapeHtml(enrollment.codigo_matricula)}</span><strong>${escapeHtml(enrollment.estudiante?.nombre ?? 'Estudiante')}</strong><small>${escapeHtml(enrollment.seccion?.nivel ?? '')} · ${escapeHtml(enrollment.seccion?.grado ?? '')} · Sección ${escapeHtml(enrollment.seccion?.nombre ?? '')}</small>`;
            content.append(header);
            if (movements.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'history-empty';
                empty.innerHTML = '<i class="fa-regular fa-circle-check"></i> Esta matrícula aún no tiene movimientos.';
                content.append(empty);
                return;
            }
            const list = document.createElement('ol');
            list.className = 'timeline-list';
            movements.forEach((movement) => {
                const item = document.createElement('li');
                item.className = 'timeline-item';
                const origin = movement.seccion_origen?.nombre ? `Desde ${movement.seccion_origen.nombre}` : '';
                const target = movement.seccion_destino?.nombre ? ` hacia ${movement.seccion_destino.nombre}` : '';
                item.innerHTML = `<span class="timeline-marker"><i class="fa-solid fa-arrow-right-arrow-left"></i></span><div><div class="timeline-heading"><strong>${escapeHtml(movement.tipo_movimiento.replaceAll('_', ' '))}</strong><time>${escapeHtml(movement.fecha_efectiva ?? '')}</time></div><p>${escapeHtml(movement.motivo)}</p><small>${escapeHtml(origin + target)}${movement.usuario?.nombre ? ` · Registrado por ${escapeHtml(movement.usuario.nombre)}` : ''}</small></div>`;
                list.append(item);
            });
            content.append(list);
        };

        movementForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            resetErrors(movementForm);
            const typeLabel = movementType.selectedOptions[0].textContent.trim();
            const warning = movementType.value === 'cambio_seccion'
                ? `Se moverá a ${destination.selectedOptions[0]?.textContent.trim()}.`
                : 'Esta acción cerrará la matrícula y liberará su vacante.';
            const confirmed = await window.AppCore.confirm({
                title: `¿Confirmar ${typeLabel.toLowerCase()}?`,
                text: `${warning} El movimiento quedará en el historial institucional.`,
                confirmText: 'Registrar movimiento',
            });
            if (!confirmed) return;

            const button = movementForm.querySelector('[data-movement-submit]');
            const idleLabel = '<i class="fa-solid fa-arrow-right-arrow-left me-2"></i>Registrar movimiento';
            setBusy(button, true, idleLabel);
            try {
                const response = await window.AppCore.request(movementEndpoint, {
                    method: 'POST',
                    body: serialize(movementForm),
                });
                window.AppCore.notify('success', response.title, response.message);
                movementModal.hide();
                if (table) table.ajax.reload(null, false);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) displayErrors(movementForm, error.payload.errors);
                else window.AppCore.notify('error', 'No se pudo registrar el movimiento', error.message);
            } finally {
                setBusy(button, false, idleLabel);
            }
        });
    });
})();
