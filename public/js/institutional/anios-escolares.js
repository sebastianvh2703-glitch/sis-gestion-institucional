(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const tableElement = document.querySelector('#schoolYearsTable');
        const yearForm = document.querySelector('[data-year-form]');
        const yearModalElement = document.querySelector('#schoolYearModal');
        const periodsModalElement = document.querySelector('#periodsModal');
        const periodForm = document.querySelector('[data-period-form]');
        if (!tableElement || !yearForm || !yearModalElement || !periodsModalElement || !periodForm || !window.jQuery?.fn?.DataTable) return;

        const table = window.AppCore.initDataTable(tableElement, {
            language: {
                url: document.querySelector('meta[name="datatable-language-url"]').content,
                emptyTable: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-regular fa-calendar"></i></span><strong class="ac-empty-state__title">Aún no hay años escolares</strong><span class="ac-empty-state__description">Crea el año para planificar períodos y matrículas.</span></div>',
                zeroRecords: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span><strong class="ac-empty-state__title">No encontramos años escolares</strong><span class="ac-empty-state__description">Cambia la búsqueda o revisa los filtros activos.</span></div>',
            },
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [[0, 'desc']],
            autoWidth: false,
            scrollX: true,
            columnDefs: [{ targets: 5, orderable: false, searchable: false }],
        });
        const yearModal = window.bootstrap.Modal.getOrCreateInstance(yearModalElement);
        const periodsModal = window.bootstrap.Modal.getOrCreateInstance(periodsModalElement);
        const baseUrl = tableElement.dataset.resourceBase;
        const yearSubmit = yearForm.querySelector('[type="submit"]');
        const periodSubmit = periodForm.querySelector('[type="submit"]');
        const yearOvertime = yearForm.querySelector('[data-year-overtime]');
        const periodOverview = periodsModalElement.querySelector('[data-period-overview]');
        const periodFormView = periodsModalElement.querySelector('[data-period-form-view]');
        const periodBody = periodsModalElement.querySelector('[data-periods-body]');
        const periodType = periodForm.querySelector('[name="tipo_periodo"]');
        const periodOrder = periodForm.querySelector('[name="numero_orden"]');
        const periodName = periodForm.querySelector('[name="nombre"]');
        let editingYearId = null;
        let currentYearId = null;
        let currentYearName = '';
        let currentYearState = 'planificacion';
        let currentYearStart = '';
        let currentYearEnd = '';
        let editingPeriodId = null;
        let periods = [];

        const escapeHtml = (value) => {
            const element = document.createElement('span');
            element.textContent = value ?? '';
            return element.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };
        const dateLabel = (value) => {
            if (!value) return '—';
            const [year, month, day] = value.slice(0, 10).split('-');
            return `${day}/${month}/${year}`;
        };
        const stateLabel = (state) => ({ planificacion: 'Planificación', activo: 'Activo', cerrado: 'Cerrado' })[state] ?? state;
        const periodStateLabel = (state) => ({ pendiente: 'Pendiente', abierto: 'Abierto', cerrado: 'Cerrado' })[state] ?? state;
        const stateClass = (state) => state === 'activo' ? 'success' : (state === 'cerrado' ? 'neutral' : 'info');
        const stateBadge = (label, variant, extraClass = '') => `<span class="ac-badge ac-badge--${variant} ${extraClass}">${label}</span>`;

        const renderYear = (year) => {
            const canEdit = year.estado !== 'cerrado';
            const activate = year.estado === 'planificacion'
                ? `<button class="table-action-button action-success" type="button" data-year-activate="${Number(year.id)}" data-year-name="${escapeHtml(year.nombre)}" title="Activar" aria-label="Activar ${escapeHtml(year.nombre)}"><i class="fa-solid fa-play"></i></button>`
                : '';
            const close = year.estado !== 'cerrado'
                ? `<button class="table-action-button action-danger" type="button" data-year-close="${Number(year.id)}" data-year-name="${escapeHtml(year.nombre)}" title="Cerrar año escolar" aria-label="Cerrar ${escapeHtml(year.nombre)}"><i class="fa-solid fa-lock"></i></button>`
                : '';
            return [
                `<div class="table-primary-copy">${escapeHtml(year.nombre)}</div><div class="table-secondary-copy">Ciclo ${Number(year.anio)}</div>`,
                {
                    display: `${dateLabel(year.fecha_inicio)} <span class="date-range-separator">—</span> ${dateLabel(year.fecha_fin)}`,
                    '@data-order': year.fecha_inicio?.slice(0, 10) ?? '',
                },
                `<span class="table-count"><i class="fa-regular fa-calendar"></i>${Number(year.periodos_count || 0)} ${Number(year.periodos_count || 0) === 1 ? 'período' : 'períodos'}</span>`,
                stateBadge(year.permitir_notas_extemporaneas ? 'Permitida' : 'No permitida', year.permitir_notas_extemporaneas ? 'warning' : 'neutral'),
                stateBadge(stateLabel(year.estado), stateClass(year.estado), 'year-state-badge'),
                `<div class="table-row-actions year-row-actions"><button class="table-action-button" type="button" data-year-periods="${Number(year.id)}" data-year-name="${escapeHtml(year.nombre)}" title="Gestionar períodos" aria-label="Gestionar períodos de ${escapeHtml(year.nombre)}"><i class="fa-regular fa-calendar-days"></i></button><button class="table-action-button" type="button" data-year-edit="${Number(year.id)}" ${canEdit ? '' : 'disabled'} title="Editar" aria-label="Editar ${escapeHtml(year.nombre)}"><i class="fa-regular fa-pen-to-square"></i></button>${activate}${close}</div>`,
            ];
        };

        const setBusy = (button, busy, idleLabel) => {
            if (!button) return;
            button.disabled = busy;
            button.innerHTML = busy
                ? '<i class="fa-solid fa-spinner fa-spin"></i><span>Procesando...</span>'
                : `<i class="fa-solid fa-check"></i><span>${idleLabel}</span>`;
        };

        const clearErrors = (form) => form.querySelectorAll('[data-error-for]').forEach((control) => {
            control.classList.remove('is-invalid');
            const feedback = control.parentElement?.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = '';
        });
        const showErrors = (form, errors = {}) => Object.entries(errors).forEach(([name, messages]) => {
            const control = form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);
            if (!control) return;
            control.classList.add('is-invalid');
            const feedback = control.parentElement?.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = messages[0] ?? 'Revisa este dato.';
        });

        const updateYearStats = () => {
            const data = table.rows().data().toArray();
            const yearCount = document.querySelector('[data-year-count]');
            const activeYear = document.querySelector('[data-active-year]');
            const planningCount = document.querySelector('[data-planning-count]');
            const closedCount = document.querySelector('[data-closed-count]');
            if (yearCount) yearCount.textContent = String(data.length);
            const getText = (markup, selector) => {
                const container = document.createElement('div');
                container.innerHTML = markup;
                return container.querySelector(selector)?.textContent.trim() ?? '';
            };
            const activeRow = data.find((row) => row[4].includes('Activo'));
            if (activeYear) activeYear.textContent = activeRow ? getText(activeRow[0], '.table-secondary-copy').replace('Ciclo ', '') : 'Sin activar';
            if (planningCount) planningCount.textContent = String(data.filter((row) => row[4].includes('Planificación')).length);
            if (closedCount) closedCount.textContent = String(data.filter((row) => row[4].includes('Cerrado')).length);
        };

        table.on('draw', updateYearStats);

        const newYearForm = () => {
            yearForm.reset();
            editingYearId = null;
            yearForm.dataset.editId = '';
            const year = new Date().getFullYear();
            yearForm.elements.namedItem('anio').value = String(year);
            yearForm.elements.namedItem('nombre').value = `Año Escolar ${year}`;
            yearForm.elements.namedItem('fecha_inicio').value = `${year}-01-01`;
            yearForm.elements.namedItem('fecha_fin').value = `${year}-12-31`;
            yearOvertime.checked = false;
            yearModalElement.querySelector('.modal-title').textContent = 'Nuevo año escolar';
            clearErrors(yearForm);
            setBusy(yearSubmit, false, 'Guardar año');
        };

        const loadPeriods = async () => {
            periodBody.innerHTML = '<tr><td colspan="6" class="table-loading-cell"><i class="fa-solid fa-spinner fa-spin"></i> Cargando períodos...</td></tr>';
            const result = await window.AppCore.request(`${baseUrl}/${currentYearId}/periodos`);
            periods = result.data ?? [];
            renderPeriods();
        };

        const renderPeriods = () => {
            const addButton = periodsModalElement.querySelector('[data-period-create]');
            const generateButton = periodsModalElement.querySelector('[data-period-generate]');
            const typeSelect = periodsModalElement.querySelector('#period_type_generate');
            const generatorNote = periodsModalElement.querySelector('[data-period-generator-note]');
            const readOnly = currentYearState === 'cerrado';
            if (addButton) addButton.disabled = readOnly;
            if (generateButton) generateButton.disabled = readOnly || periods.length > 0;
            if (typeSelect) typeSelect.disabled = readOnly || periods.length > 0;
            if (generatorNote) {
                generatorNote.textContent = readOnly
                    ? 'El año escolar está cerrado; su calendario conserva el historial.'
                    : (periods.length > 0
                        ? 'Ya existen períodos para este año. Ajusta cada período desde la tabla; la generación masiva queda bloqueada para evitar duplicados.'
                        : 'La distribución se calcula dentro de las fechas del año escolar.');
            }

            if (periods.length === 0) {
                periodBody.innerHTML = '<tr><td colspan="6" class="p-0"><section class="ac-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-regular fa-calendar"></i></span><h2 class="ac-empty-state__title">Aún no hay períodos</h2><p class="ac-empty-state__description">Genera una distribución automática o agrega uno manualmente.</p></section></td></tr>';
                return;
            }

            periodBody.innerHTML = periods.map((period) => {
                const stateTone = period.estado === 'abierto' ? 'success' : (period.estado === 'cerrado' ? 'secondary' : 'primary');
                const canEdit = period.estado !== 'cerrado' && !readOnly;
                const periodActions = period.estado === 'pendiente'
                    ? `<button class="table-action-button action-success" type="button" data-period-open="${Number(period.id)}" ${currentYearState !== 'activo' ? 'disabled title="Activa el año escolar primero"' : 'title="Abrir captura de notas"'} aria-label="Abrir ${escapeHtml(period.nombre)}"><i class="fa-solid fa-play"></i></button>`
                    : (period.estado === 'abierto'
                        ? `<button class="table-action-button action-danger" type="button" data-period-close="${Number(period.id)}" data-period-name="${escapeHtml(period.nombre)}" title="Cerrar y bloquear notas" aria-label="Cerrar ${escapeHtml(period.nombre)}"><i class="fa-solid fa-lock"></i></button>`
                        : '');
                const editButton = `<button class="table-action-button" type="button" data-period-edit="${Number(period.id)}" ${canEdit ? '' : 'disabled'} title="Editar período" aria-label="Editar ${escapeHtml(period.nombre)}"><i class="fa-regular fa-pen-to-square"></i></button>`;
                const closedAt = period.fecha_cierre_notas ? dateLabel(period.fecha_cierre_notas) : 'Sin cierre';
                const typeLabel = escapeHtml(period.tipo_periodo.charAt(0).toUpperCase() + period.tipo_periodo.slice(1));
                return `<tr><td><div class="table-primary-copy">${escapeHtml(period.nombre)}</div><div class="table-secondary-copy">Orden ${Number(period.numero_orden)}</div></td><td>${stateBadge(typeLabel, 'neutral')}</td><td><span class="tabular-nums">${dateLabel(period.fecha_inicio)}</span> <span class="date-range-separator">—</span> <span class="tabular-nums">${dateLabel(period.fecha_fin)}</span></td><td><span class="table-secondary-copy tabular-nums">${closedAt}</span></td><td>${stateBadge(periodStateLabel(period.estado), stateTone === 'success' ? 'success' : (stateTone === 'secondary' ? 'neutral' : 'info'))}</td><td class="text-end"><div class="table-row-actions">${editButton}${periodActions}</div></td></tr>`;
            }).join('');
        };

        const showPeriodForm = (period = null) => {
            periodForm.reset();
            editingPeriodId = period?.id ?? null;
            periodForm.dataset.editId = editingPeriodId ? String(editingPeriodId) : '';
            const ordered = [...periods].sort((a, b) => a.numero_orden - b.numero_orden);
            const lastPeriod = ordered.at(-1);
            const nextStart = lastPeriod ? new Date(`${lastPeriod.fecha_fin}T00:00:00`) : null;
            if (nextStart) nextStart.setDate(nextStart.getDate() + 1);
            const nextStartValue = nextStart ? nextStart.toISOString().slice(0, 10) : currentYearStart;

            periodType.value = period?.tipo_periodo ?? 'bimestre';
            periodOrder.value = String(period?.numero_orden ?? (ordered.length + 1));
            periodName.value = period?.nombre ?? `${['I', 'II', 'III', 'IV'][ordered.length] ?? ordered.length + 1} ${periodType.value.charAt(0).toUpperCase() + periodType.value.slice(1)}`;
            periodForm.elements.namedItem('fecha_inicio').value = period?.fecha_inicio ?? nextStartValue;
            periodForm.elements.namedItem('fecha_fin').value = period?.fecha_fin ?? currentYearEnd;
            periodsModalElement.querySelector('[data-period-overview]').hidden = true;
            periodFormView.hidden = false;
            clearErrors(periodForm);
            setBusy(periodSubmit, false, 'Guardar período');
        };

        const backToPeriodList = () => {
            periodFormView.hidden = true;
            periodOverview.hidden = false;
            clearErrors(periodForm);
        };

        document.querySelector('[data-year-create]')?.addEventListener('click', () => {
            newYearForm();
            yearModal.show();
        });

        tableElement.addEventListener('click', async (event) => {
            const editButton = event.target.closest('[data-year-edit]');
            const periodsButton = event.target.closest('[data-year-periods]');
            const activateButton = event.target.closest('[data-year-activate]');
            const closeButton = event.target.closest('[data-year-close]');

            if (editButton && !editButton.disabled) {
                editingYearId = editButton.dataset.yearEdit;
                yearForm.dataset.editId = editingYearId;
                const row = editButton.closest('tr');
                const data = row?.dataset;
                const name = row?.querySelector('.table-primary-copy')?.textContent.trim() ?? '';
                const yearNumber = row?.querySelector('.table-secondary-copy')?.textContent.replace('Ciclo ', '').trim() ?? '';
                const [startDay, startMonth, startYear] = row?.children[1]?.textContent.trim().split('—')[0].trim().split('/') ?? [];
                const [endDay, endMonth, endYear] = row?.children[1]?.textContent.trim().split('—')[1]?.trim().split('/') ?? [];
                yearForm.elements.namedItem('anio').value = yearNumber;
                yearForm.elements.namedItem('nombre').value = name;
                yearForm.elements.namedItem('fecha_inicio').value = `${startYear}-${startMonth}-${startDay}`;
                yearForm.elements.namedItem('fecha_fin').value = `${endYear}-${endMonth}-${endDay}`;
                yearOvertime.checked = row?.children[3]?.textContent.includes('Permitida') && !row?.children[3]?.textContent.includes('No permitida');
                yearModalElement.querySelector('.modal-title').textContent = 'Editar año escolar';
                clearErrors(yearForm);
                setBusy(yearSubmit, false, 'Guardar cambios');
                yearModal.show();
                return;
            }

            if (periodsButton) {
                const row = periodsButton.closest('tr');
                currentYearId = periodsButton.dataset.yearPeriods;
                currentYearName = periodsButton.dataset.yearName;
                currentYearState = row?.querySelector('.year-state-badge')?.textContent.trim() === 'Activo'
                    ? 'activo'
                    : (row?.querySelector('.year-state-badge')?.textContent.trim() === 'Cerrado' ? 'cerrado' : 'planificacion');
                const displayedDates = row?.children[1]?.textContent.trim().split('—') ?? [];
                const startParts = displayedDates[0]?.trim().split('/') ?? [];
                const endParts = displayedDates[1]?.trim().split('/') ?? [];
                currentYearStart = `${startParts[2]}-${startParts[1]}-${startParts[0]}`;
                currentYearEnd = `${endParts[2]}-${endParts[1]}-${endParts[0]}`;
                periodsModalElement.querySelector('.modal-title').textContent = `Períodos · ${currentYearName}`;
                periodOverview.hidden = false;
                periodFormView.hidden = true;
                periodsModal.show();
                try {
                    await loadPeriods();
                } catch (error) {
                    periodBody.innerHTML = `<tr><td colspan="6" class="table-empty-cell">${escapeHtml(error.message)}</td></tr>`;
                    window.AppCore.notify('error', 'No se pudieron cargar los períodos', error.message);
                }
                return;
            }

            if (activateButton) {
                activateButton.disabled = true;
                try {
                    const result = await window.AppCore.request(`${baseUrl}/${activateButton.dataset.yearActivate}/activar`, { method: 'PATCH' });
                    window.AppCore.notify('success', result.title, result.message);
                    window.setTimeout(() => window.location.reload(), 450);
                } catch (error) {
                    activateButton.disabled = false;
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo activar el año', error.message);
                }
                return;
            }

            if (closeButton) {
                const confirmed = await window.AppCore.confirm({
                    title: `¿Cerrar ${closeButton.dataset.yearName}?`,
                    text: 'Se cerrarán también sus períodos y se bloqueará la edición ordinaria de notas. Esta acción conserva el historial.',
                    confirmText: 'Sí, cerrar año',
                });
                if (!confirmed) return;
                closeButton.disabled = true;
                try {
                    const result = await window.AppCore.request(`${baseUrl}/${closeButton.dataset.yearClose}/cerrar`, { method: 'PATCH' });
                    window.AppCore.notify('success', result.title, result.message);
                    window.setTimeout(() => window.location.reload(), 450);
                } catch (error) {
                    closeButton.disabled = false;
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo cerrar el año', error.message);
                }
            }
        });

        yearForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors(yearForm);
            setBusy(yearSubmit, true, editingYearId ? 'Guardar cambios' : 'Guardar año');
            const payload = Object.fromEntries(new FormData(yearForm).entries());
            payload.permitir_notas_extemporaneas = yearOvertime.checked;

            try {
                const result = await window.AppCore.request(editingYearId ? `${baseUrl}/${editingYearId}` : baseUrl, {
                    method: editingYearId ? 'PUT' : 'POST',
                    body: payload,
                });
                const year = result.data;
                const rowData = renderYear(year);
                if (editingYearId) {
                    const oldRow = tableElement.querySelector(`[data-year-edit="${CSS.escape(editingYearId)}"]`)?.closest('tr');
                    if (oldRow) {
                        const tr = table.row(oldRow).node();
                        table.row(oldRow).data(rowData).draw(false);
                        if (tr) {
                            tr.dataset.yearStart = year.fecha_inicio;
                            tr.dataset.yearEnd = year.fecha_fin;
                            tr.dataset.yearState = year.estado;
                        }
                    }
                } else {
                    table.row.add(rowData).draw(false);
                }
                updateYearStats();
                yearModal.hide();
                window.AppCore.notify('success', result.title, result.message);
            } catch (error) {
                if (error.status === 422) {
                    showErrors(yearForm, error.payload?.errors);
                    window.AppCore.notify('warning', 'Revisa los datos', error.message);
                } else {
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo guardar el año', error.message);
                }
            } finally {
                setBusy(yearSubmit, false, editingYearId ? 'Guardar cambios' : 'Guardar año');
            }
        });

        periodsModalElement.querySelector('[data-period-create]')?.addEventListener('click', () => showPeriodForm());
        periodsModalElement.querySelectorAll('[data-period-back]').forEach((button) => button.addEventListener('click', backToPeriodList));

        periodsModalElement.querySelector('[data-period-generate]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Generando...</span>';
            try {
                const result = await window.AppCore.request(`${baseUrl}/${currentYearId}/periodos/generar`, {
                    method: 'POST',
                    body: { tipo_periodo: periodsModalElement.querySelector('#period_type_generate').value },
                });
                periods = result.data ?? [];
                renderPeriods();
                window.AppCore.notify('success', result.title, result.message);
                const yearRow = tableElement.querySelector(`[data-year-periods="${CSS.escape(currentYearId)}"]`)?.closest('tr');
                if (yearRow) {
                    const rowIndex = table.row(yearRow);
                    const values = rowIndex.data();
                    values[2] = `<span class="table-count"><i class="fa-regular fa-calendar"></i>${periods.length} períodos</span>`;
                    rowIndex.data(values).draw(false);
                }
            } catch (error) {
                button.disabled = false;
                button.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i><span>Generar</span>';
                window.AppCore.notify('error', error.payload?.title ?? 'No se generaron los períodos', error.message);
            } finally {
                if (periods.length > 0) {
                    button.disabled = true;
                    button.innerHTML = '<i class="fa-solid fa-check"></i><span>Generados</span>';
                }
            }
        });

        periodType.addEventListener('change', () => {
            if (!editingPeriodId) {
                periodName.value = `${['I', 'II', 'III', 'IV'][Number(periodOrder.value) - 1] ?? periodOrder.value} ${periodType.value.charAt(0).toUpperCase() + periodType.value.slice(1)}`;
            }
        });
        periodOrder.addEventListener('input', () => {
            if (!editingPeriodId) {
                periodName.value = `${['I', 'II', 'III', 'IV'][Number(periodOrder.value) - 1] ?? periodOrder.value} ${periodType.value.charAt(0).toUpperCase() + periodType.value.slice(1)}`;
            }
        });

        periodForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors(periodForm);
            setBusy(periodSubmit, true, 'Guardar período');
            try {
                const result = await window.AppCore.request(
                    editingPeriodId ? `${baseUrl}/periodos/${editingPeriodId}` : `${baseUrl}/${currentYearId}/periodos`,
                    { method: editingPeriodId ? 'PUT' : 'POST', body: Object.fromEntries(new FormData(periodForm).entries()) },
                );
                backToPeriodList();
                await loadPeriods();
                const yearRow = tableElement.querySelector(`[data-year-periods="${CSS.escape(currentYearId)}"]`)?.closest('tr');
                if (yearRow) {
                    const rowIndex = table.row(yearRow);
                    const values = rowIndex.data();
                    values[2] = `<span class="table-count"><i class="fa-regular fa-calendar"></i>${periods.length} ${periods.length === 1 ? 'período' : 'períodos'}</span>`;
                    rowIndex.data(values).draw(false);
                }
                window.AppCore.notify('success', result.title, result.message);
            } catch (error) {
                if (error.status === 422) {
                    showErrors(periodForm, error.payload?.errors);
                    window.AppCore.notify('warning', 'Revisa los datos', error.message);
                } else {
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo guardar el período', error.message);
                }
            } finally {
                setBusy(periodSubmit, false, 'Guardar período');
            }
        });

        periodBody.addEventListener('click', async (event) => {
            const editButton = event.target.closest('[data-period-edit]');
            const openButton = event.target.closest('[data-period-open]');
            const closeButton = event.target.closest('[data-period-close]');
            if (editButton && !editButton.disabled) {
                const period = periods.find((item) => String(item.id) === editButton.dataset.periodEdit);
                if (period) showPeriodForm(period);
                return;
            }

            if (openButton && !openButton.disabled) {
                openButton.disabled = true;
                try {
                    const result = await window.AppCore.request(`${baseUrl}/periodos/${openButton.dataset.periodOpen}/abrir`, { method: 'PATCH' });
                    await loadPeriods();
                    window.AppCore.notify('success', result.title, result.message);
                } catch (error) {
                    openButton.disabled = false;
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo abrir el período', error.message);
                }
                return;
            }

            if (closeButton) {
                const confirmed = await window.AppCore.confirm({
                    title: `¿Cerrar ${closeButton.dataset.periodName}?`,
                    text: 'Los docentes ya no podrán editar notas ordinarias de este período. El cierre queda fechado para auditoría.',
                    confirmText: 'Sí, cerrar período',
                });
                if (!confirmed) return;
                closeButton.disabled = true;
                try {
                    const result = await window.AppCore.request(`${baseUrl}/periodos/${closeButton.dataset.periodClose}/cerrar`, { method: 'PATCH' });
                    await loadPeriods();
                    window.AppCore.notify('success', result.title, result.message);
                } catch (error) {
                    closeButton.disabled = false;
                    window.AppCore.notify('error', error.payload?.title ?? 'No se pudo cerrar el período', error.message);
                }
            }
        });

        yearModalElement.addEventListener('hidden.bs.modal', newYearForm);
        periodsModalElement.addEventListener('hidden.bs.modal', backToPeriodList);
        updateYearStats();
    });
})();
