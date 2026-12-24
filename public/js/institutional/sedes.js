(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const tableElement = document.querySelector('[data-sedes-table]');
        const form = document.querySelector('[data-sede-form]');
        const modalElement = document.querySelector('#sedeModal');
        if (!tableElement || !form || !modalElement || !window.jQuery?.fn?.DataTable) return;

        const table = window.AppCore.initDataTable(tableElement, {
            language: {
                url: document.querySelector('meta[name="datatable-language-url"]').content,
                emptyTable: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span><strong class="ac-empty-state__title">Aún no hay sedes</strong><span class="ac-empty-state__description">Registra una sede para organizar el servicio educativo.</span></div>',
                zeroRecords: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span><strong class="ac-empty-state__title">No encontramos sedes</strong><span class="ac-empty-state__description">Prueba con otro nombre, código local o dirección.</span></div>',
            },
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [[1, 'asc']],
            autoWidth: false,
            scrollX: true,
            columnDefs: [{ targets: 5, orderable: false, searchable: false }],
        });
        const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
        const baseUrl = form.dataset.resourceBase;
        const principal = form.querySelector('[data-sede-principal]');
        const active = form.querySelector('[data-sede-active]');
        const submitButton = form.querySelector('[type="submit"]');
        let editingId = null;
        form.querySelectorAll('input[name^="serie_"]').forEach((input) => {
            input.addEventListener('input', () => { input.value = input.value.toUpperCase(); });
        });

        const escapeHtml = (value) => {
            const element = document.createElement('span');
            element.textContent = value ?? '';
            return element.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };

        const badge = (text, kind) => `<span class="ac-badge ac-badge--${kind}">${text}</span>`;
        const renderSede = (sede) => {
            const status = sede.activo ? badge('Activa', 'success') : badge('Inactiva', 'neutral');
            const main = sede.es_principal ? badge('Principal', 'info') : '';
            const row = [
                `<span class="table-code tabular-nums">${escapeHtml(sede.codigo_local || '—')}</span>`,
                `<div class="table-primary-copy">${escapeHtml(sede.nombre)}</div><div class="table-secondary-copy">${escapeHtml(sede.institucion?.nombre_comercial || 'Institución activa')}</div>`,
                `<div class="table-location-copy">${escapeHtml(sede.direccion || 'Dirección no registrada')}</div><div class="table-secondary-copy"><span class="tabular-nums">${escapeHtml(sede.ubigeo || 'UBIGEO pendiente')}</span> · <span class="tabular-nums">${escapeHtml(sede.telefono || 'Sin teléfono')}</span></div><div class="sunat-series-grid"><span>Boleta <strong class="tabular-nums">${escapeHtml(sede.serie_boleta)}</strong></span><span>Factura <strong class="tabular-nums">${escapeHtml(sede.serie_factura)}</strong></span><span>NC boleta <strong class="tabular-nums">${escapeHtml(sede.serie_nota_credito_boleta)}</strong></span><span>NC factura <strong class="tabular-nums">${escapeHtml(sede.serie_nota_credito_factura)}</strong></span></div>`,
                `<div class="table-badge-stack">${main}${status}</div>`,
                `<span class="table-count"><i class="fa-solid fa-users"></i>${Number(sede.personal_count || 0)}</span>`,
                `<div class="table-row-actions"><button class="table-action-button" type="button" data-sede-edit="${Number(sede.id)}" aria-label="Editar ${escapeHtml(sede.nombre)}" title="Editar"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-sede-delete="${Number(sede.id)}" data-sede-name="${escapeHtml(sede.nombre)}" ${sede.es_principal ? 'disabled title="La sede principal no se puede archivar"' : 'title="Archivar sede"'} aria-label="Archivar ${escapeHtml(sede.nombre)}"><i class="fa-regular fa-trash-can"></i></button></div>`,
            ];
            row[0] = { display: row[0], '@data-order': sede.codigo_local ?? '' };
            return row;
        };

        const setBusy = (busy) => {
            if (!submitButton) return;
            submitButton.disabled = busy;
            submitButton.innerHTML = busy
                ? '<i class="fa-solid fa-spinner fa-spin"></i><span>Procesando...</span>'
                : `<i class="fa-solid fa-check"></i><span>${editingId ? 'Guardar cambios' : 'Guardar sede'}</span>`;
        };

        const clearErrors = () => form.querySelectorAll('[data-error-for]').forEach((control) => {
            control.classList.remove('is-invalid');
            const feedback = control.parentElement?.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = '';
        });

        const showErrors = (errors = {}) => Object.entries(errors).forEach(([name, messages]) => {
            const control = form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);
            if (!control) return;
            control.classList.add('is-invalid');
            const feedback = control.parentElement?.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = messages[0] ?? 'Revisa este dato.';
        });

        const resetForm = () => {
            form.reset();
            editingId = null;
            form.dataset.editId = '';
            principal.checked = false;
            active.checked = true;
            clearErrors();
            modalElement.querySelector('.modal-title').textContent = 'Nueva sede';
            setBusy(false);
        };

        const updateStats = () => {
            const rows = table.rows({ search: 'none' }).nodes().toArray();
            const used = rows.length;
            const activeCount = rows.filter((row) => [...row.querySelectorAll('.ac-badge')]
                .some((item) => item.textContent.trim() === 'Activa')).length;
            const usedElement = document.querySelector('[data-sede-used-count]');
            const activeElement = document.querySelector('[data-sede-active-count]');
            const remainingElement = document.querySelector('[data-sede-remaining]');
            const principalElement = document.querySelector('[data-sede-principal-name]');
            if (usedElement) usedElement.textContent = String(used);
            if (activeElement) activeElement.textContent = String(activeCount);
            if (remainingElement && usedElement?.dataset.limit) {
                const remaining = Math.max(0, Number(usedElement.dataset.limit) - used);
                remainingElement.textContent = String(remaining);
                const hint = document.querySelector('[data-sede-plan-hint]');
                if (hint) hint.lastChild.textContent = ` ${remaining === 1 ? 'sede disponible' : 'sedes disponibles'}.`;
            }
            if (principalElement) {
                const row = rows.find((item) => [...item.querySelectorAll('.ac-badge')]
                    .some((badgeElement) => badgeElement.textContent.trim() === 'Principal'));
                principalElement.textContent = row?.querySelector('.table-primary-copy')?.textContent ?? 'Sin asignar';
            }
        };

        const syncContextOption = (sede, deleted = false) => {
            const selector = document.querySelector('#sedeSwitcher');
            if (!selector) return;
            const id = String(sede?.id ?? '');
            const wasSelected = id !== '' && selector.value === id;
            let option = id ? [...selector.options].find((item) => item.value === id) : null;

            if (deleted || (sede && !sede.activo)) {
                option?.remove();
            } else if (sede?.activo) {
                if (!option) {
                    option = new Option(sede.nombre, id);
                    selector.add(option);
                }
                option.textContent = sede.nombre;
                selector.disabled = false;
            }

            if (wasSelected && (deleted || !sede?.activo)) {
                const principalRow = table.rows().data().toArray().find((row) => row[3].includes('Principal') && row[3].includes('Activa'));
                const actionMarkup = document.createElement('div');
                actionMarkup.innerHTML = principalRow?.[5] ?? '';
                const nextSedeId = actionMarkup.querySelector('[data-sede-edit]')?.dataset.sedeEdit;
                if (nextSedeId) {
                    selector.value = nextSedeId;
                    selector.dispatchEvent(new Event('change', { bubbles: true }));
                } else {
                    window.location.reload();
                }
            }
        };

        const applyPrincipalState = (sede) => {
            if (!sede.es_principal) return;
            table.rows().every(function () {
                const row = this.data();
                const actions = document.createElement('div');
                actions.innerHTML = row[5];
                const rowId = actions.querySelector('[data-sede-edit]')?.dataset.sedeEdit;
                if (String(rowId) === String(sede.id)) return;

                const status = document.createElement('div');
                status.innerHTML = row[3];
                [...status.querySelectorAll('.ac-badge')].find((item) => item.textContent.trim() === 'Principal')?.remove();
                row[3] = status.innerHTML;
                const deleteButton = actions.querySelector('[data-sede-delete]');
                if (deleteButton) {
                    deleteButton.disabled = false;
                    deleteButton.title = 'Archivar sede';
                }
                row[5] = actions.innerHTML;
                this.data(row);
            });
            table.draw(false);
        };

        document.querySelector('[data-sede-create]')?.addEventListener('click', () => {
            resetForm();
            modal.show();
        });

        tableElement.addEventListener('click', async (event) => {
            const editButton = event.target.closest('[data-sede-edit]');
            const deleteButton = event.target.closest('[data-sede-delete]');

            if (editButton) {
                resetForm();
                editingId = editButton.dataset.sedeEdit;
                form.dataset.editId = editingId;
                setBusy(true);
                modalElement.querySelector('.modal-title').textContent = 'Editar sede';
                modal.show();
                try {
                    const response = await window.AppCore.request(`${baseUrl}/${editingId}`);
                    const sede = response.data;
                    for (const key of [
                        'codigo_local', 'nombre', 'direccion', 'ubigeo', 'telefono', 'serie_boleta',
                        'serie_factura', 'serie_nota_credito_boleta', 'serie_nota_credito_factura',
                    ]) {
                        form.elements.namedItem(key).value = sede[key] ?? '';
                    }
                    principal.checked = Boolean(sede.es_principal);
                    active.checked = Boolean(sede.activo);
                } catch (error) {
                    modal.hide();
                    window.AppCore.notify('error', 'No se pudo cargar la sede', error.message);
                } finally {
                    setBusy(false);
                }
                return;
            }

            if (deleteButton && !deleteButton.disabled) {
                const confirmed = await window.AppCore.confirm({
                    title: '¿Archivar esta sede?',
                    text: `${deleteButton.dataset.sedeName} dejará de aparecer en la lista activa.`,
                    confirmText: 'Sí, archivar',
                });
                if (!confirmed) return;

                deleteButton.disabled = true;
                try {
                    const response = await window.AppCore.request(`${baseUrl}/${deleteButton.dataset.sedeDelete}`, { method: 'DELETE' });
                    const removedId = deleteButton.dataset.sedeDelete;
                    table.row(deleteButton.closest('tr')).remove().draw(false);
                    syncContextOption({ id: removedId, activo: false }, true);
                    updateStats();
                    window.AppCore.notify('success', response.title, response.message);
                } catch (error) {
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo archivar', error.message);
                    deleteButton.disabled = false;
                }
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors();
            setBusy(true);
            const id = editingId;
            const payload = Object.fromEntries(new FormData(form).entries());
            payload.es_principal = principal.checked;
            payload.activo = active.checked;

            try {
                const response = await window.AppCore.request(id ? `${baseUrl}/${id}` : baseUrl, {
                    method: id ? 'PUT' : 'POST',
                    body: payload,
                });
                const rowData = renderSede(response.data);
                if (id) {
                    const oldRow = tableElement.querySelector(`[data-sede-edit="${CSS.escape(id)}"]`)?.closest('tr');
                    if (oldRow) table.row(oldRow).data(rowData).draw(false);
                } else {
                    table.row.add(rowData).draw(false);
                }
                applyPrincipalState(response.data);
                syncContextOption(response.data);
                updateStats();
                modal.hide();
                window.AppCore.notify('success', response.title, response.message);
            } catch (error) {
                if (error.status === 422) {
                    showErrors(error.payload?.errors);
                    window.AppCore.notify('warning', 'Revisa los datos', error.message);
                } else if (error.status === 403 && window.Swal) {
                    window.Swal.fire({
                        icon: 'warning',
                        title: error.payload?.title ?? 'Límite del plan alcanzado',
                        text: error.message,
                        confirmButtonText: 'Entendido',
                    });
                } else {
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo guardar la sede', error.message);
                }
            } finally {
                setBusy(false);
            }
        });

        modalElement.addEventListener('hidden.bs.modal', resetForm);
        table.on('draw', updateStats);
        updateStats();
    });
})();
