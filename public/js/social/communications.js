(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-publication-form]');
        if (!form || !window.AppCore) return;
        const modal = window.bootstrap.Modal.getOrCreateInstance(document.querySelector('#publicationModal'));
        const setBusy = (button, active, idle) => {
            button.disabled = active;
            button.innerHTML = active ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Publicando…' : idle;
        };
        const resetErrors = () => form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        const showErrors = (errors = {}) => {
            resetErrors();
            Object.entries(errors).forEach(([key, messages]) => {
                const field = form.elements.namedItem(key);
                if (!field) return;
                field.classList.add('is-invalid');
                const feedback = field.closest('.form-field')?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
            });
        };

        document.querySelector('[data-open-publication]')?.addEventListener('click', () => {
            form.reset();
            resetErrors();
            modal.show();
        });

        const siteField = form.elements.namedItem('sede_id');
        const levelField = form.elements.namedItem('nivel_id');
        const gradeField = form.elements.namedItem('grado_id');
        const sectionField = form.elements.namedItem('seccion_id');
        const filterOptions = (select, attribute, parentValue) => {
            [...select.options].forEach((option, index) => {
                if (index === 0) return;
                option.hidden = Boolean(parentValue) && option.dataset[attribute] !== parentValue;
            });
            if (select.selectedOptions[0]?.hidden) select.value = '';
        };
        const refreshSegments = () => {
            filterOptions(levelField, 'sede', siteField.value);
            filterOptions(gradeField, 'nivel', levelField.value);
            filterOptions(sectionField, 'grado', gradeField.value);
        };

        form.addEventListener('change', (event) => {
            const fields = form.elements;
            if (event.target.name === 'sede_id') {
                fields.namedItem('nivel_id').value = '';
                fields.namedItem('grado_id').value = '';
                fields.namedItem('seccion_id').value = '';
            } else if (event.target.name === 'nivel_id') {
                fields.namedItem('grado_id').value = '';
                fields.namedItem('seccion_id').value = '';
            } else if (event.target.name === 'grado_id') {
                fields.namedItem('seccion_id').value = '';
            }
            refreshSegments();
        });
        refreshSegments();

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            resetErrors();
            const button = form.querySelector('[data-publish-submit]');
            const idle = '<i class="fa-solid fa-paper-plane me-2"></i>Publicar';
            const payload = Object.fromEntries([...form.elements].filter((field) => field.name && field.type !== 'button')
                .map((field) => [field.name, field.type === 'checkbox' ? field.checked : (field.value.trim() || null)]));
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(form.dataset.endpoint, { method: 'POST', body: payload });
                window.AppCore.notify('success', result.title, result.message);
                modal.hide();
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(error.payload.errors);
                else if (error.status === 403) window.AppCore.notify('error', error.payload?.title ?? 'Publicación no permitida', error.message);
                else window.AppCore.notify('error', 'No se pudo publicar', error.message);
            } finally {
                setBusy(button, false, idle);
            }
        });
    });
})();
