(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-institution-config-form]');
        if (!form) return;

        const button = form.querySelector('[type="submit"]');
        const logoPreview = form.querySelector('[data-logo-preview]');
        const setBusy = (busy) => {
            if (!button) return;
            button.disabled = busy;
            button.innerHTML = busy
                ? '<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>'
                : '<i class="fa-solid fa-check"></i><span>Guardar configuración</span>';
        };

        const clearErrors = () => {
            form.querySelectorAll('[data-error-for]').forEach((control) => {
                control.classList.remove('is-invalid');
                const feedback = control.parentElement?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = '';
            });
        };

        const showErrors = (errors = {}) => {
            Object.entries(errors).forEach(([name, messages]) => {
                const control = form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);
                if (!control) return;
                control.classList.add('is-invalid');
                const feedback = control.parentElement?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages[0] ?? 'Revisa este dato.';
            });
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors();
            setBusy(true);

            try {
                const payload = new FormData(form);
                payload.set('_method', 'PUT');
                const result = await window.AppCore.request(form.dataset.endpoint, {
                    method: 'POST',
                    body: payload,
                });

                const institution = result.data;
                if (institution.logo_url && logoPreview) {
                    logoPreview.replaceChildren();
                    const image = document.createElement('img');
                    image.src = institution.logo_url;
                    image.alt = 'Logotipo institucional actual';
                    logoPreview.append(image);
                }
                const logoInput = form.querySelector('[name="logo"]');
                if (logoInput) logoInput.value = '';
                window.AppCore.notify('success', result.title, result.message);
            } catch (error) {
                if (error.status === 422) {
                    showErrors(error.payload?.errors);
                    window.AppCore.notify('warning', 'Revisa los datos', error.message);
                } else if (error.status === 403 && window.Swal) {
                    window.Swal.fire({ icon: 'info', title: error.payload?.title ?? 'Función del plan', text: error.message });
                } else {
                    window.AppCore.notify('error', 'No se pudo guardar', error.message);
                }
            } finally {
                setBusy(false);
            }
        });
    });
})();
