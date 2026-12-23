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
        const table = window.jQuery?.fn?.DataTable
            ? window.jQuery(tableElement).DataTable({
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
                columnDefs: [{ targets: 6, orderable: false, searchable: false }],
                dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
            })
            : null;

        const filters = [...document.querySelectorAll('[data-enrollment-filter]')];
        if (table) {
            window.jQuery.fn.dataTable.ext.search.push((settings, _data, index) => {
                if (settings.nTable.id !== 'enrollmentsTable') return true;
                const row = settings.aoData[index]?.nTr;
                return filters.every((filter) => !filter.value || row?.dataset[filter.dataset.enrollmentFilter] === filter.value);
            });
            filters.forEach((filter) => filter.addEventListener('change', () => table.draw()));
        }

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
                window.setTimeout(() => window.location.reload(), 430);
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

        const escapeHtml = (value = '') => String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[character]);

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
                window.setTimeout(() => window.location.reload(), 430);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) displayErrors(movementForm, error.payload.errors);
                else window.AppCore.notify('error', 'No se pudo registrar el movimiento', error.message);
            } finally {
                setBusy(button, false, idleLabel);
            }
        });
    });
})();
