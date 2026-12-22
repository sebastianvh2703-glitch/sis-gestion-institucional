(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-submit-on-change]').forEach((form) => {
            form.querySelectorAll('select').forEach((select) => {
                select.addEventListener('change', () => form.requestSubmit());
            });
        });

        document.querySelectorAll('[data-print-page]').forEach((button) => {
            button.addEventListener('click', () => window.print());
        });
    });
})();
