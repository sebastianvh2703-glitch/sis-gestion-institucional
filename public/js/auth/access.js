(() => {
    'use strict';

    document.querySelectorAll('[data-auth-login]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-auth-submit]');
            if (!button) return;

            button.setAttribute('aria-busy', 'true');
            const label = button.querySelector('[data-submit-label]');
            if (label) label.textContent = 'Verificando acceso…';

            const icon = button.querySelector('[data-submit-icon]');
            if (icon) icon.className = 'fa-solid fa-spinner fa-spin';
        });
    });
})();
