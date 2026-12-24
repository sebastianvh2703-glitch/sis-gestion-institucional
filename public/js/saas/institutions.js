(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        if (!window.AppCore) return;
        const table = document.querySelector('#saasInstitutionsTable');
        if (table && window.jQuery?.fn?.DataTable) {
            window.AppCore.initDataTable(table, {
                language: {
                    url: document.querySelector('meta[name="datatable-language-url"]').content,
                    emptyTable: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-school"></i></span><strong class="ac-empty-state__title">Aún no hay colegios registrados</strong><span class="ac-empty-state__description">Usa Nuevo colegio para iniciar un onboarding institucional.</span></div>',
                    zeroRecords: '<div class="ac-empty-state dt-empty-state" role="status"><span class="ac-empty-state__icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span><strong class="ac-empty-state__title">No encontramos instituciones</strong><span class="ac-empty-state__description">Prueba con otro nombre comercial o RUC.</span></div>',
                },
                pageLength: 10,
                order: [[0, 'asc']],
                columnDefs: [{ orderable: false, targets: -1 }],
            });
        }

        const onboardingForm = document.querySelector('[data-onboarding-form]');
        const onboardingModalElement = document.querySelector('#onboardingModal');
        const onboardingModal = onboardingModalElement ? bootstrap.Modal.getOrCreateInstance(onboardingModalElement) : null;
        const subscriptionForm = document.querySelector('[data-subscription-form]');
        const subscriptionModalElement = document.querySelector('#subscriptionModal');
        const subscriptionModal = subscriptionModalElement ? bootstrap.Modal.getOrCreateInstance(subscriptionModalElement) : null;
        const setBusy = (button, busy, idle) => {
            button.disabled = busy;
            button.innerHTML = busy ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando…' : idle;
        };
        const clearErrors = (form) => {
            if (!form) return;
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach((feedback) => { feedback.textContent = ''; });
        };
        const showErrors = (form, errors = {}) => {
            clearErrors(form);
            Object.entries(errors).forEach(([name, messages]) => {
                const field = form.elements.namedItem(name);
                if (!field) return;
                field.classList.add('is-invalid');
                const feedback = field.closest('.form-field')?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
            });
        };

        onboardingModalElement?.addEventListener('hidden.bs.modal', () => {
            onboardingForm?.reset();
            clearErrors(onboardingForm);
        });
        subscriptionModalElement?.addEventListener('hidden.bs.modal', () => {
            subscriptionForm?.reset();
            if (subscriptionForm) delete subscriptionForm.dataset.institutionId;
            const institutionLabel = subscriptionModalElement.querySelector('[data-subscription-institution]');
            if (institutionLabel) institutionLabel.textContent = '';
            clearErrors(subscriptionForm);
        });

        document.querySelector('[data-open-onboarding]')?.addEventListener('click', () => {
            onboardingForm?.reset();
            clearErrors(onboardingForm);
            onboardingModal?.show();
        });

        onboardingForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors(onboardingForm);
            const button = onboardingForm.querySelector('[data-onboard-submit]');
            const idle = '<i class="fa-solid fa-building-circle-check me-2"></i>Crear institución';
            const body = Object.fromEntries(new FormData(onboardingForm).entries());
            for (const [key, value] of Object.entries(body)) if (typeof value === 'string' && value.trim() === '') body[key] = null;
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(onboardingForm.dataset.endpoint, { method: 'POST', body });
                window.AppCore.notify('success', result.title, result.message);
                onboardingModal.hide();
                window.setTimeout(() => window.location.reload(), 550);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(onboardingForm, error.payload.errors);
                else window.AppCore.notify('error', error.payload?.title ?? 'No se pudo crear el colegio', error.message);
            } finally { setBusy(button, false, idle); }
        });

        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-edit-subscription]');
            if (!button || !subscriptionForm || !subscriptionModal) return;
            subscriptionForm.dataset.institutionId = button.dataset.id;
            subscriptionModalElement.querySelector('[data-subscription-institution]').textContent = button.dataset.name;
            subscriptionForm.elements.namedItem('plan_id').value = button.dataset.plan || '';
            subscriptionForm.elements.namedItem('ciclo').value = button.dataset.cycle || 'mensual';
            subscriptionForm.elements.namedItem('estado').value = button.dataset.state || 'trial';
            subscriptionForm.elements.namedItem('fecha_inicio').value = button.dataset.start || '';
            subscriptionForm.elements.namedItem('fecha_fin').value = button.dataset.end || '';
            try {
                const overrides = JSON.parse(button.dataset.overrides || '{}');
                subscriptionForm.elements.namedItem('limites_override_json').value = Object.keys(overrides).length ? JSON.stringify(overrides, null, 2) : '';
            } catch { subscriptionForm.elements.namedItem('limites_override_json').value = ''; }
            clearErrors(subscriptionForm);
            subscriptionModal.show();
        });

        subscriptionForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors(subscriptionForm);
            const button = subscriptionForm.querySelector('[data-subscription-submit]');
            const idle = '<i class="fa-solid fa-floppy-disk me-2"></i>Guardar suscripción';
            const body = Object.fromEntries(new FormData(subscriptionForm).entries());
            body.limites_override_json = body.limites_override_json?.trim() || null;
            setBusy(button, true, idle);
            try {
                const endpoint = `${subscriptionForm.dataset.base}/${subscriptionForm.dataset.institutionId}/suscripcion`;
                const result = await window.AppCore.request(endpoint, { method: 'PUT', body });
                window.AppCore.notify('success', result.title, result.message);
                subscriptionModal.hide();
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(subscriptionForm, error.payload.errors);
                else window.AppCore.notify('error', error.payload?.title ?? 'No se pudo actualizar la suscripción', error.message);
            } finally { setBusy(button, false, idle); }
        });
    });
})();
