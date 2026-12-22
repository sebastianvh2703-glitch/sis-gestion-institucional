(() => {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const request = async (url, options = {}) => {
        const { method = 'GET', body, headers = {}, ...fetchOptions } = options;
        const requestHeaders = new Headers(headers);
        const isFormData = typeof window.FormData !== 'undefined' && body instanceof window.FormData;
        requestHeaders.set('Accept', 'application/json');
        requestHeaders.set('X-Requested-With', 'XMLHttpRequest');

        if (csrfToken) requestHeaders.set('X-CSRF-TOKEN', csrfToken);
        if (body !== undefined && !isFormData) requestHeaders.set('Content-Type', 'application/json');

        let response;
        try {
            response = await fetch(url, {
                ...fetchOptions,
                method,
                headers: requestHeaders,
                body: body === undefined ? undefined : (isFormData ? body : JSON.stringify(body)),
                credentials: 'same-origin',
            });
        } catch (error) {
            throw { status: 0, message: 'No se pudo conectar. Revisa tu conexión e inténtalo nuevamente.' };
        }

        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const validationMessage = payload.errors
                ? Object.values(payload.errors).flat()[0]
                : null;
            if ([401, 419].includes(response.status)) {
                notify('warning', 'La sesión venció', 'Vuelve a iniciar sesión para continuar.');
                if (!window.location.pathname.startsWith('/login')) {
                    window.setTimeout(() => { window.location.assign('/login'); }, 450);
                }
            }
            throw {
                status: response.status,
                message: validationMessage ?? payload.message ?? 'Ocurrió un error al procesar la solicitud.',
                payload,
            };
        }

        return payload;
    };

    const notify = (status = 'info', title = '', text = '') => {
        if (typeof window.Notify === 'function') {
            return new window.Notify({
                status,
                title,
                text,
                effect: 'slide',
                speed: 280,
                showIcon: true,
                showCloseButton: true,
                autoclose: true,
                autotimeout: 3600,
                type: 'outline',
                position: 'right top',
                gap: 12,
                distance: 18,
            });
        }

        if (text) window.console?.[status === 'error' ? 'error' : 'info'](`${title}: ${text}`);
        return null;
    };

    const confirm = async ({ title, text, confirmText = 'Continuar', cancelText = 'Cancelar' }) => {
        if (typeof window.Swal === 'undefined') {
            notify('error', 'No se pudo confirmar la operación', 'SweetAlert2 no está disponible. Actualiza la página e inténtalo nuevamente.');
            return false;
        }

        const result = await window.Swal.fire({
            title,
            text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            reverseButtons: true,
            focusCancel: true,
            customClass: {
                popup: 'app-swal-popup',
                confirmButton: 'btn app-swal-confirm',
                cancelButton: 'btn app-swal-cancel',
            },
            buttonsStyling: false,
        });

        return result.isConfirmed;
    };

    const themeNames = ['light', 'dark'];
    const paletteNames = ['indigo', 'emerald', 'ocean', 'amber', 'slate'];
    const root = document.documentElement;

    const syncAppearanceControls = () => {
        const theme = root.dataset.bsTheme ?? 'light';
        const palette = root.dataset.palette ?? 'indigo';

        document.querySelectorAll('[data-theme-choice]').forEach((button) => {
            const selected = button.dataset.themeChoice === theme;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });

        document.querySelectorAll('[data-palette-choice]').forEach((button) => {
            const selected = button.dataset.paletteChoice === palette;
            const disabled = theme === 'dark';
            button.disabled = disabled;
            button.classList.toggle('is-selected', selected);
            button.classList.toggle('is-disabled', disabled);
            button.setAttribute('aria-pressed', String(selected));
            button.setAttribute('aria-disabled', String(disabled));
        });

        document.querySelectorAll('[data-palette-note]').forEach((note) => {
            note.textContent = theme === 'dark'
                ? 'Las paletas claras se habilitan al cambiar al modo claro.'
                : 'Las paletas de color aplican al modo claro.';
        });
    };

    const applyTheme = (theme, { persist = true } = {}) => {
        if (!themeNames.includes(theme)) return;
        root.dataset.bsTheme = theme;

        if (persist) {
            try { window.localStorage.setItem('theme', theme); } catch { /* Storage puede estar deshabilitado. */ }
        }

        syncAppearanceControls();
    };

    const applyPalette = (palette, { persist = true } = {}) => {
        if (!paletteNames.includes(palette) || root.dataset.bsTheme === 'dark') return;
        root.dataset.palette = palette;

        if (persist) {
            try { window.localStorage.setItem('palette', palette); } catch { /* Storage puede estar deshabilitado. */ }
        }

        syncAppearanceControls();
    };

    window.AppCore = Object.freeze({ request, notify, confirm, applyTheme, applyPalette });

    document.addEventListener('DOMContentLoaded', () => {
        syncAppearanceControls();

        document.querySelectorAll('[data-theme-choice]').forEach((button) => {
            button.addEventListener('click', () => applyTheme(button.dataset.themeChoice));
        });

        document.querySelectorAll('[data-palette-choice]').forEach((button) => {
            button.addEventListener('click', () => applyPalette(button.dataset.paletteChoice));
        });

        window.addEventListener('storage', (event) => {
            if (event.key === 'theme' && themeNames.includes(event.newValue)) {
                applyTheme(event.newValue, { persist: false });
            }
            if (event.key === 'palette' && paletteNames.includes(event.newValue) && root.dataset.bsTheme !== 'dark') {
                applyPalette(event.newValue, { persist: false });
            }
        });

        const flash = document.querySelector('#flash-notify');
        if (flash) notify(flash.dataset.status, flash.dataset.title, flash.dataset.text);

        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const selector = button.dataset.target;
                const input = (selector ? document.querySelector(selector) : null)
                    ?? button.closest('.input-group')?.querySelector('input[type="password"], input[type="text"]')
                    ?? button.parentElement?.querySelector('input[type="password"], input[type="text"]');
                if (!input) return;

                const reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                button.setAttribute('aria-label', reveal ? 'Ocultar contraseña' : 'Mostrar contraseña');
                button.innerHTML = `<i class="fa-regular ${reveal ? 'fa-eye-slash' : 'fa-eye'}"></i>`;
            });
        });

        document.querySelector('[data-dashboard-refresh]')?.addEventListener('click', () => window.location.reload());

        document.querySelectorAll('[data-context-switch]').forEach((select) => {
            select.addEventListener('change', async (event) => {
                const control = event.currentTarget;
                const previousValue = control.dataset.previousValue ?? control.value;
                control.disabled = true;
                control.classList.add('is-processing');

                try {
                    const result = await request(control.dataset.endpoint, {
                        method: 'PATCH',
                        body: { [control.dataset.field]: control.value },
                    });
                    notify('success', result.title, result.message);
                    window.setTimeout(() => window.location.reload(), 420);
                } catch (error) {
                    control.value = previousValue;
                    notify('error', 'No se pudo cambiar el contexto', error.message);
                    control.disabled = false;
                } finally {
                    control.classList.remove('is-processing');
                }
            });

            select.dataset.previousValue = select.value;
        });

        document.querySelectorAll('[data-feature-locked]').forEach((link) => {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                notify('warning', 'Disponible en el plan superior', 'Solicita una mejora de plan para habilitar este módulo.');
            });
        });

        const sidebar = document.querySelector('#appSidebar');
        const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
        const closeSidebar = () => {
            document.body.classList.remove('sidebar-open');
            sidebarToggle?.setAttribute('aria-expanded', 'false');
        };

        sidebarToggle?.addEventListener('click', () => {
            const isOpen = document.body.classList.toggle('sidebar-open');
            sidebarToggle.setAttribute('aria-expanded', String(isOpen));
        });

        document.querySelectorAll('[data-sidebar-close]').forEach((element) => element.addEventListener('click', closeSidebar));
        sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 991.98px)').matches) closeSidebar();
        }));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeSidebar();
        });
    });
})();
