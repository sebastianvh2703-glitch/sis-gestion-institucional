(() => {
    'use strict';

    document.querySelectorAll('[data-password-recovery-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (!window.AppCore) return;

            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const feedback = form.parentElement.querySelector('[data-password-recovery-feedback]');
            const buttonLabel = button?.querySelector('span');
            const originalLabel = buttonLabel?.textContent ?? '';

            form.querySelectorAll('.is-invalid').forEach((input) => {
                input.classList.remove('is-invalid');
                input.closest('.login-input-wrap')?.classList.remove('has-error');
            });
            form.querySelectorAll('.invalid-feedback').forEach((message) => { message.textContent = ''; });
            if (feedback) {
                feedback.hidden = true;
                feedback.querySelector('p').textContent = '';
            }
            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                if (buttonLabel) buttonLabel.textContent = 'Procesando...';
            }

            try {
                const result = await window.AppCore.request(form.action, {
                    method: form.method,
                    body: new FormData(form),
                });

                if (feedback) {
                    feedback.querySelector('p').textContent = result.message;
                    feedback.hidden = false;
                } else {
                    window.AppCore.notify('success', result.title, result.message);
                }

                if (form.dataset.redirectUrl) {
                    window.setTimeout(() => window.location.assign(form.dataset.redirectUrl), 700);
                }
            } catch (error) {
                const errors = error.payload?.errors ?? {};
                Object.entries(errors).forEach(([field, messages]) => {
                    const input = form.elements.namedItem(field);
                    if (!(input instanceof HTMLInputElement)) return;

                    input.classList.add('is-invalid');
                    input.closest('.login-input-wrap')?.classList.add('has-error');
                    const container = input.closest('.mb-3, .mb-4');
                    let message = container?.querySelector('.invalid-feedback');
                    if (!message && container) {
                        message = document.createElement('div');
                        message.className = 'invalid-feedback d-block';
                        container.append(message);
                    }
                    if (message) message.textContent = messages[0] ?? error.message;
                });

                if (Object.keys(errors).length === 0 && feedback) {
                    feedback.querySelector('p').textContent = error.message;
                    feedback.hidden = false;
                } else if (Object.keys(errors).length === 0) {
                    window.AppCore.notify('error', 'No se pudo completar la solicitud', error.message);
                }
            } finally {
                if (button) {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                    if (buttonLabel) buttonLabel.textContent = originalLabel;
                }
            }
        });
    });
})();
