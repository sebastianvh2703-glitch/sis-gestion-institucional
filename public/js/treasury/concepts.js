(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const tableElement = document.querySelector('#treasuryConceptsTable');
        const form = document.querySelector('[data-concept-form]');
        const feeForm = document.querySelector('[data-fee-form]');
        if (!form || !feeForm || !window.AppCore) return;

        if (tableElement && window.jQuery?.fn?.DataTable) {
            window.AppCore.initDataTable(tableElement, {
                pageLength: 10,
                autoWidth: false,
                order: [[1, 'asc']],
                columnDefs: [{ targets: 8, orderable: false, searchable: false }],
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    search: '',
                    searchPlaceholder: 'Buscar concepto…',
                    lengthMenu: 'Mostrar _MENU_ conceptos',
                    info: '_START_–_END_ de _TOTAL_ conceptos',
                    emptyTable: '<div class="dt-empty-state"><i class="fa-solid fa-receipt" aria-hidden="true"></i><strong>Aún no hay conceptos de cobro</strong><span>Crea un concepto para preparar las cuotas del año escolar.</span></div>',
                    zeroRecords: '<div class="dt-empty-state"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><strong>No encontramos conceptos</strong><span>Prueba otro código o nombre de cobro.</span></div>',
                },
                dom: '<"records-datatable-top"f>rt<"records-datatable-bottom"lip>',
            });
        }

        const conceptModal = window.bootstrap.Modal.getOrCreateInstance(document.querySelector('#conceptModal'));
        const feeModal = window.bootstrap.Modal.getOrCreateInstance(document.querySelector('#feeGenerationModal'));
        const conceptTitle = document.querySelector('#conceptModalTitle');
        const resetErrors = (target) => {
            target.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            target.querySelectorAll('.invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
        };
        const showErrors = (target, errors = {}) => {
            resetErrors(target);
            Object.entries(errors).forEach(([key, messages]) => {
                const field = target.elements.namedItem(key);
                if (!field) return;
                field.classList.add('is-invalid');
                const feedback = field.closest('.form-field')?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
            });
        };
        const busy = (button, active, label) => {
            button.disabled = active;
            button.innerHTML = active ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando…' : label;
        };
        const todayLocal = () => {
            const now = new Date();
            return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        };

        document.querySelector('#conceptModal')?.addEventListener('hidden.bs.modal', () => {
            form.reset();
            form.elements.namedItem('id').value = '';
            resetErrors(form);
        });
        document.querySelector('#feeGenerationModal')?.addEventListener('hidden.bs.modal', () => {
            feeForm.reset();
            resetErrors(feeForm);
        });

        document.querySelector('[data-open-concept]')?.addEventListener('click', () => {
            form.reset();
            form.elements.namedItem('id').value = '';
            form.elements.namedItem('afecto_mora').checked = true;
            form.elements.namedItem('activo').value = '1';
            form.elements.namedItem('mora_diaria').value = '0.00';
            form.elements.namedItem('tipo_afectacion_igv').value = '20';
            conceptTitle.textContent = 'Nuevo concepto';
            resetErrors(form);
            conceptModal.show();
        });

        document.querySelector('[data-open-generation]')?.addEventListener('click', () => {
            feeForm.reset();
            feeForm.elements.namedItem('fecha_emision').value = todayLocal();
            feeForm.elements.namedItem('fecha_vencimiento').value = todayLocal();
            resetErrors(feeForm);
            feeModal.show();
        });

        document.addEventListener('click', async (event) => {
            const editButton = event.target.closest('[data-edit-concept]');
            if (editButton) {
                const concept = JSON.parse(editButton.dataset.concept);
                form.reset();
                Object.entries(concept).forEach(([key, value]) => {
                    const field = form.elements.namedItem(key);
                    if (!field) return;
                    if (field.type === 'checkbox') field.checked = Boolean(value);
                    else if (key === 'activo') field.value = value ? '1' : '0';
                    else field.value = value ?? '';
                });
                conceptTitle.textContent = 'Editar concepto';
                resetErrors(form);
                conceptModal.show();
                return;
            }

            const deactivateButton = event.target.closest('[data-deactivate-concept]');
            if (!deactivateButton) return;
            const confirmed = await window.AppCore.confirm({
                title: '¿Desactivar el concepto?',
                text: 'No aparecerá para nuevas cuotas. El historial existente se conservará.',
                confirmText: 'Desactivar',
            });
            if (!confirmed) return;
            const label = deactivateButton.innerHTML;
            busy(deactivateButton, true, label);
            try {
                const result = await window.AppCore.request(deactivateButton.dataset.endpoint, { method: 'DELETE', body: {} });
                window.AppCore.notify('success', result.title, result.message);
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                if (error.status === 403 && window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Plan Pro', text: error.message });
                else window.AppCore.notify('error', 'No se pudo desactivar', error.message);
            } finally {
                busy(deactivateButton, false, label);
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            resetErrors(form);
            const id = form.elements.namedItem('id').value;
            const button = form.querySelector('[data-concept-submit]');
            const idle = '<i class="fa-solid fa-check me-2"></i>Guardar concepto';
            const payload = Object.fromEntries([...form.elements].filter((field) => field.name && field.name !== 'id' && field.type !== 'button')
                .map((field) => [field.name, field.type === 'checkbox' ? field.checked : (field.value.trim() || null)]));
            payload.afecto_mora = form.elements.namedItem('afecto_mora').checked;
            payload.activo = form.elements.namedItem('activo').value === '1';
            busy(button, true, idle);
            try {
                const result = await window.AppCore.request(`${form.dataset.resourceBase}${id ? `/${id}` : ''}`, {
                    method: id ? 'PUT' : 'POST', body: payload,
                });
                window.AppCore.notify('success', result.title, result.message);
                conceptModal.hide();
                window.setTimeout(() => window.location.reload(), 420);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(form, error.payload.errors);
                else if (error.status === 403 && window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Tesorería requiere Pro', text: error.message });
                else window.AppCore.notify('error', 'No se pudo guardar el concepto', error.message);
            } finally {
                busy(button, false, idle);
            }
        });

        const sectionField = feeForm.elements.namedItem('seccion_id');
        const gradeField = feeForm.elements.namedItem('grado_id');
        sectionField.addEventListener('change', () => { if (sectionField.value) gradeField.value = ''; });
        gradeField.addEventListener('change', () => { if (gradeField.value) sectionField.value = ''; });
        feeForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            resetErrors(feeForm);
            const button = feeForm.querySelector('[data-fee-submit]');
            const idle = '<i class="fa-solid fa-layer-group me-2"></i>Emitir cuotas';
            const payload = Object.fromEntries([...feeForm.elements].filter((field) => field.name && field.type !== 'button')
                .map((field) => [field.name, field.value.trim() || null]));
            busy(button, true, idle);
            try {
                const result = await window.AppCore.request(feeForm.dataset.endpoint, { method: 'POST', body: payload });
                window.AppCore.notify('success', result.title, `${result.data.emitidas} cuotas emitidas · ${result.data.omitidas} ya existían.`);
                feeModal.hide();
                window.setTimeout(() => window.location.reload(), 500);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(feeForm, error.payload.errors);
                else if (error.status === 403 && window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Tesorería requiere Pro', text: error.message });
                else window.AppCore.notify('error', 'No se pudieron emitir las cuotas', error.message);
            } finally {
                busy(button, false, idle);
            }
        });
    });
})();
