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

    const modeNames = ['light', 'dark'];
    const paletteNames = ['petroleo', 'azul', 'esmeralda', 'terracota', 'grafito'];
    const root = document.documentElement;
    const paletteAliases = {
        indigo: 'petroleo', ocean: 'azul', blue: 'azul', azul: 'azul', azulinstitucional: 'azul',
        emerald: 'esmeralda', green: 'esmeralda', esmeralda: 'esmeralda',
        amber: 'terracota', terracotta: 'terracota', terracota: 'terracota',
        slate: 'grafito', graphite: 'grafito', grafito: 'grafito', oscuragrafito: 'grafito',
        claroinstitucional: 'petroleo', petroleo: 'petroleo',
    };
    const cleanPreference = (value) => String(value ?? '').toLowerCase().normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '').replace(/[^a-z]/g, '');
    const migratedPalette = (value) => {
        const cleaned = cleanPreference(value);
        return paletteNames.includes(cleaned) ? cleaned : paletteAliases[cleaned];
    };

    const syncAppearanceControls = () => {
        const mode = root.dataset.mode ?? root.dataset.bsTheme ?? 'light';
        const palette = root.dataset.palette ?? 'petroleo';

        document.querySelectorAll('[data-palette-choice]').forEach((button) => {
            const selected = button.dataset.paletteChoice === palette;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });

        document.querySelectorAll('[data-mode-toggle]').forEach((button) => {
            const isDark = mode === 'dark';
            const icon = button.querySelector('i');
            button.setAttribute('aria-pressed', String(isDark));
            button.setAttribute('aria-label', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
            button.title = isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';
            if (icon) icon.className = `fa-solid ${isDark ? 'fa-sun' : 'fa-moon'}`;
        });

        const themeColor = document.querySelector('meta[name="theme-color"]');
        if (themeColor) themeColor.content = window.getComputedStyle(root).getPropertyValue('--ac-bg').trim() || themeColor.content;
    };

    const applyMode = (mode, { persist = true } = {}) => {
        if (!modeNames.includes(mode)) return;
        root.dataset.mode = mode;
        root.dataset.bsTheme = mode;

        if (persist) {
            try {
                window.localStorage.setItem('mode', mode);
                window.localStorage.setItem('theme', mode);
            } catch { /* Storage puede estar deshabilitado. */ }
        }

        syncAppearanceControls();
        root.dispatchEvent(new CustomEvent('aulacore:appearance-change', { detail: { mode, palette: root.dataset.palette } }));
    };

    const applyPalette = (palette, { persist = true } = {}) => {
        if (!paletteNames.includes(palette)) return;
        root.dataset.palette = palette;

        if (persist) {
            try { window.localStorage.setItem('palette', palette); } catch { /* Storage puede estar deshabilitado. */ }
        }

        syncAppearanceControls();
        root.dispatchEvent(new CustomEvent('aulacore:appearance-change', { detail: { mode: root.dataset.mode, palette } }));
    };

    const initDataTable = (table, options = {}) => {
        if (!window.jQuery?.fn?.DataTable) {
            throw new Error('DataTables no está disponible para inicializar esta tabla.');
        }

        const compact = options.density === 'compact'
            || table?.dataset?.tableDensity === 'compact'
            || table?.closest?.('[data-table-density="compact"]');
        const defaults = compact
            ? { pageLength: 5, lengthMenu: [5, 10, 25, 50] }
            : { pageLength: 10, lengthMenu: [10, 25, 50, 100] };
        const settings = { ...defaults, ...options };
        delete settings.density;
        const afterInit = settings.initComplete;
        settings.initComplete = function (...args) {
            const searchInput = this.api().table().container().querySelector('.dt-search input');
            if (searchInput && !searchInput.placeholder) searchInput.placeholder = 'Buscar…';
            if (typeof afterInit === 'function') afterInit.apply(this, args);
        };

        return window.jQuery(table).DataTable(settings);
    };

    const getThemeTokens = () => {
        const style = window.getComputedStyle(root);
        return Object.freeze({
            mode: root.dataset.mode ?? 'light',
            palette: root.dataset.palette ?? 'petroleo',
            background: style.getPropertyValue('--ac-bg').trim(),
            surface: style.getPropertyValue('--ac-surface').trim(),
            surfaceElevated: style.getPropertyValue('--ac-surface-elevated').trim(),
            border: style.getPropertyValue('--ac-border').trim(),
            text: style.getPropertyValue('--ac-text').trim(),
            textMuted: style.getPropertyValue('--ac-text-muted').trim(),
            accent: style.getPropertyValue('--ac-accent').trim(),
            accentSoft: style.getPropertyValue('--ac-accent-soft').trim(),
            accentHover: style.getPropertyValue('--ac-accent-hover').trim(),
            ring: style.getPropertyValue('--ac-ring').trim(),
            success: style.getPropertyValue('--ac-success').trim(),
            warning: style.getPropertyValue('--ac-warning').trim(),
            danger: style.getPropertyValue('--ac-danger').trim(),
            info: style.getPropertyValue('--ac-info').trim(),
        });
    };

    window.AppCore = Object.freeze({
        request, notify, confirm, applyMode, applyTheme: applyMode, applyPalette, initDataTable, getThemeTokens,
    });

    document.addEventListener('DOMContentLoaded', () => {
        syncAppearanceControls();

        document.querySelectorAll('[data-palette-choice]').forEach((button) => {
            button.addEventListener('click', () => applyPalette(button.dataset.paletteChoice));
        });

        document.querySelectorAll('[data-mode-toggle]').forEach((button) => {
            button.addEventListener('click', () => applyMode((root.dataset.mode ?? 'light') === 'dark' ? 'light' : 'dark'));
        });

        window.addEventListener('storage', (event) => {
            if ((event.key === 'mode' || event.key === 'theme') && event.newValue) {
                const legacyValue = cleanPreference(event.newValue);
                const mode = modeNames.includes(event.newValue) ? event.newValue
                    : legacyValue.startsWith('oscuro') ? 'dark'
                        : legacyValue.startsWith('claro') ? 'light' : null;
                if (mode) applyMode(mode, { persist: false });
                const oldPalette = migratedPalette(event.newValue);
                if (oldPalette) applyPalette(oldPalette, { persist: false });
            }
            if (event.key === 'palette' && event.newValue) {
                const palette = migratedPalette(event.newValue);
                if (palette) applyPalette(palette, { persist: false });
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
