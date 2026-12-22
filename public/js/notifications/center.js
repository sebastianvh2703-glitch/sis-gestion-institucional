(() => {
    'use strict';

    const request = (...args) => window.AppCore.request(...args);
    const notify = (...args) => window.AppCore.notify(...args);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const publicKey = document.querySelector('meta[name="vapid-public-key"]')?.content ?? '';
    const centers = [...document.querySelectorAll('[data-notification-center]')];
    const preference = document.querySelector('[data-notification-preferences]');
    const inbox = document.querySelector('[data-notification-inbox]');
    let registrationPromise = null;
    let notificationPermission = null;

    const isIos = () => /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isStandalone = () => window.navigator.standalone === true
        || window.matchMedia('(display-mode: standalone)').matches;
    const isIosSafariOutsidePwa = () => isIos() && !isStandalone();
    const deviceType = () => {
        if (isIos()) return 'ios';
        if (/Android/i.test(navigator.userAgent)) return 'android';
        if (/Windows|Linux|Macintosh/i.test(navigator.userAgent)) return 'desktop';
        return 'desconocido';
    };

    const safeActionUrl = (value) => {
        try {
            const url = new URL(value || '/notificaciones', window.location.origin);
            return url.origin === window.location.origin ? `${url.pathname}${url.search}${url.hash}` : '/notificaciones';
        } catch {
            return '/notificaciones';
        }
    };

    const setPermissionText = (element, message, state = 'neutral') => {
        if (!element) return;
        element.textContent = message;
        element.dataset.permissionState = state;
        element.closest('.notification-preference-status')?.querySelector('[data-push-status-dot]')?.setAttribute('data-state', state);
    };

    const permissionMessage = () => {
        if (!('Notification' in window)) return ['Este navegador no admite notificaciones nativas.', 'blocked'];
        if (Notification.permission === 'granted') return ['Permiso concedido en este navegador.', 'granted'];
        if (Notification.permission === 'denied') return ['Permiso bloqueado. Ábrelo desde el candado o los ajustes del sitio.', 'blocked'];
        return ['Permiso pendiente. Se solicitará solo cuando pulses Activar.', 'pending'];
    };

    const syncPermission = () => {
        const [message, state] = permissionMessage();
        document.querySelectorAll('[data-push-permission]').forEach((element) => setPermissionText(element, message, state));
        document.querySelectorAll('[data-ios-pwa-guide]').forEach((element) => {
            element.hidden = !isIosSafariOutsidePwa();
        });
        document.querySelectorAll('[data-push-enable]').forEach((button) => {
            const configured = preference?.dataset.pushEnabled !== '0';
            const hasKey = Boolean(preference?.dataset.pushPublicKey || publicKey);
            button.disabled = button.dataset.forceDisabled === '1'
                || (Boolean(preference) && (!configured || !hasKey))
                || isIosSafariOutsidePwa();
        });
    };

    const registerServiceWorker = () => {
        if (!('serviceWorker' in navigator)) return Promise.reject(new Error('Este navegador no tiene soporte para Service Worker.'));
        registrationPromise ??= navigator.serviceWorker.register('/sw.js', { scope: '/' });
        return registrationPromise;
    };

    const decodePublicKey = (key) => {
        const normalized = key.replace(/-/g, '+').replace(/_/g, '/');
        const raw = window.atob(normalized.padEnd(Math.ceil(normalized.length / 4) * 4, '='));
        return Uint8Array.from(raw, (character) => character.charCodeAt(0));
    };

    const createNotificationItem = (item) => {
        const article = document.createElement('article');
        article.className = `notification-panel-item${item.leida_at ? '' : ' is-unread'}`;
        article.dataset.notificationId = String(item.id);

        const icon = document.createElement('span');
        icon.className = 'notification-item-icon';
        const iconElement = document.createElement('i');
        iconElement.className = item.prioridad === 'critica' || item.prioridad === 'alta'
            ? 'fa-solid fa-triangle-exclamation'
            : 'fa-regular fa-bell';
        iconElement.setAttribute('aria-hidden', 'true');
        icon.append(iconElement);

        const copy = document.createElement('span');
        copy.className = 'notification-item-copy';
        const title = document.createElement('strong');
        title.textContent = item.titulo ?? 'Notificación';
        const message = document.createElement('span');
        message.textContent = item.mensaje ?? '';
        const meta = document.createElement('small');
        meta.textContent = `${item.modulo ?? 'Sistema'} · ${item.fecha_relativa ?? ''}`;
        copy.append(title, message, meta);

        const open = document.createElement('button');
        open.type = 'button';
        open.className = 'notification-item-open';
        open.dataset.notificationReadItem = String(item.id);
        open.dataset.actionUrl = safeActionUrl(item.url_accion);
        open.setAttribute('aria-label', `Marcar como leída y abrir ${item.titulo ?? 'notificación'}`);
        const openIcon = document.createElement('i');
        openIcon.className = 'fa-solid fa-arrow-up-right-from-square';
        open.append(openIcon);
        article.append(icon, copy, open);
        return article;
    };

    const renderSummary = (center, result) => {
        const badge = center.querySelector('[data-notification-count]');
        const items = center.querySelector('[data-notification-items]');
        const summary = center.querySelector('[data-notification-summary]');
        const markAll = center.querySelector('[data-notification-read-all]');
        const unread = Number(result?.unread_count ?? 0);
        if (badge) {
            badge.hidden = unread < 1;
            badge.textContent = unread > 99 ? '99+' : String(unread);
        }
        center.querySelector('[data-notification-toggle]')?.setAttribute('aria-label', unread ? `Notificaciones, ${unread} sin leer` : 'Abrir notificaciones');
        if (summary) summary.textContent = unread ? `${unread} sin leer` : 'Estás al día';
        if (markAll) markAll.hidden = unread === 0;
        if (!items) return;
        items.replaceChildren();
        const notifications = result?.items ?? [];
        if (notifications.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'notification-panel-empty';
            empty.textContent = 'Aún no tienes notificaciones.';
            items.append(empty);
            return;
        }
        notifications.forEach((item) => items.append(createNotificationItem(item)));
    };

    const refreshCenter = async (center) => {
        try {
            const response = await request(center.dataset.summaryUrl);
            renderSummary(center, response.data);
        } catch (error) {
            const summary = center.querySelector('[data-notification-summary]');
            if (summary) summary.textContent = 'No se pudo actualizar la bandeja. Vuelve a intentarlo.';
        }
    };

    const markAllRead = async (center) => {
        try {
            await request(center.dataset.readAllUrl, { method: 'POST', body: {} });
            await refreshCenter(center);
            notify('success', 'Bandeja actualizada', 'Todas tus notificaciones quedaron como leídas.');
        } catch (error) {
            notify('error', 'No se pudo actualizar', error.message);
        }
    };

    const markNotificationAndNavigate = async (button, baseUrl) => {
        const id = button.dataset.notificationReadItem;
        if (!id) return;
        button.disabled = true;
        try {
            const response = await request(`${baseUrl}/${encodeURIComponent(id)}/leer`, { method: 'PATCH', body: {} });
            const destination = safeActionUrl(response.data?.url_accion || button.dataset.actionUrl || '/notificaciones');
            window.location.assign(destination);
        } catch (error) {
            button.disabled = false;
            notify('error', 'No se pudo abrir el aviso', error.message);
        }
    };

    const enablePush = async (button) => {
        if (isIosSafariOutsidePwa()) {
            document.querySelectorAll('[data-ios-pwa-guide]').forEach((guide) => { guide.hidden = false; });
            notify('info', 'Instala AulaCore en inicio', 'En iOS, Web Push requiere abrir AulaCore como app desde la pantalla de inicio.');
            return;
        }
        if (!('Notification' in window) || !('PushManager' in window) || !('serviceWorker' in navigator)) {
            notify('warning', 'Push no disponible', 'Este navegador no admite notificaciones web en este contexto.');
            return;
        }

        const key = preference?.dataset.pushPublicKey || publicKey;
        const endpoint = preference?.dataset.subscribeUrl || centers[0]?.dataset.subscribeUrl;
        if (!key || !endpoint || preference?.dataset.pushEnabled === '0') {
            notify('warning', 'Falta configurar Web Push', 'El administrador debe configurar las llaves VAPID del servidor.');
            return;
        }

        button.disabled = true;
        try {
            const permission = Notification.permission === 'default'
                ? await Notification.requestPermission()
                : Notification.permission;
            syncPermission();
            if (permission !== 'granted') {
                if (permission === 'denied') notify('warning', 'Permiso bloqueado', 'Permite las notificaciones desde el candado o los ajustes de este sitio.');
                return;
            }

            const registration = await registerServiceWorker();
            let subscription = await registration.pushManager.getSubscription();
            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: decodePublicKey(key),
                });
            }

            const details = subscription.toJSON();
            await request(endpoint, {
                method: 'POST',
                body: {
                    endpoint: subscription.endpoint,
                    keys: details.keys,
                    content_encoding: 'aes128gcm',
                    dispositivo_tipo: deviceType(),
                },
            });
            notify('success', 'Dispositivo activado', 'Este dispositivo recibirá alertas de AulaCore.');
            syncPermission();
            document.querySelectorAll('[data-push-disable]').forEach((control) => { control.hidden = false; });
        } catch (error) {
            notify('error', 'No se pudo activar', error.message ?? 'Revisa los permisos del navegador y vuelve a intentarlo.');
        } finally {
            button.disabled = isIosSafariOutsidePwa();
        }
    };

    const disablePush = async (button) => {
        if (!('serviceWorker' in navigator)) return;
        button.disabled = true;
        try {
            const registration = await navigator.serviceWorker.getRegistration('/');
            const subscription = await registration?.pushManager.getSubscription();
            if (!subscription) {
                notify('info', 'Sin suscripción activa', 'Este dispositivo ya no está suscrito a Web Push.');
                return;
            }
            const endpoint = preference?.dataset.unsubscribeUrl || centers[0]?.dataset.subscribeUrl;
            const unsubscribeUrl = endpoint?.replace(/\/push\/suscribir$/, '/push/desuscribir');
            await request(unsubscribeUrl, { method: 'DELETE', body: { endpoint: subscription.endpoint } });
            await subscription.unsubscribe();
            document.querySelectorAll('[data-push-disable]').forEach((control) => { control.hidden = true; });
            notify('success', 'Dispositivo desactivado', 'Este navegador dejará de recibir alertas de AulaCore.');
        } catch (error) {
            notify('error', 'No se pudo desactivar', error.message);
        } finally {
            button.disabled = false;
        }
    };

    const sendTest = async (button) => {
        const endpoint = preference?.dataset.testUrl || centers[0]?.dataset.testUrl;
        if (!endpoint) return;
        button.disabled = true;
        try {
            const response = await request(endpoint, { method: 'POST', body: {} });
            notify('success', response.title, response.message);
            centers.forEach(refreshCenter);
        } catch (error) {
            notify('error', 'No se pudo enviar la prueba', error.message);
        } finally {
            button.disabled = false;
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        syncPermission();
        registerServiceWorker().catch(() => {});
        if ('permissions' in navigator) {
            navigator.permissions.query({ name: 'notifications' }).then((permission) => {
                notificationPermission = permission;
                permission.onchange = syncPermission;
                syncPermission();
            }).catch(() => {});
        }
        window.addEventListener('focus', syncPermission);
        window.setInterval(syncPermission, 5000);

        centers.forEach((center) => {
            const toggle = center.querySelector('[data-notification-toggle]');
            const panel = center.querySelector('[data-notification-panel]');
            const close = () => {
                if (!panel) return;
                panel.hidden = true;
                toggle?.setAttribute('aria-expanded', 'false');
            };
            toggle?.addEventListener('click', () => {
                if (!panel) return;
                panel.hidden = !panel.hidden;
                toggle.setAttribute('aria-expanded', String(!panel.hidden));
                if (!panel.hidden) refreshCenter(center);
            });
            center.querySelector('[data-notification-read-all]')?.addEventListener('click', () => markAllRead(center));
            center.querySelector('[data-push-enable]')?.addEventListener('click', (event) => enablePush(event.currentTarget));
            center.addEventListener('click', (event) => {
                const item = event.target.closest('[data-notification-read-item]');
                if (item) markNotificationAndNavigate(item, center.dataset.readUrl);
            });
            document.addEventListener('click', (event) => {
                if (!center.contains(event.target)) close();
            });
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
            refreshCenter(center);
            window.setInterval(() => refreshCenter(center), 60000);
        });

        document.querySelector('[data-notification-read-all-page]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;
            try {
                await request(inbox.dataset.readAllUrl, { method: 'POST', body: {} });
                inbox.querySelectorAll('.notification-inbox-item').forEach((item) => item.classList.remove('is-unread'));
                centers.forEach(refreshCenter);
                notify('success', 'Bandeja actualizada', 'Todas tus notificaciones quedaron como leídas.');
            } catch (error) {
                notify('error', 'No se pudo actualizar', error.message);
            } finally { button.disabled = false; }
        });
        inbox?.addEventListener('click', (event) => {
            const item = event.target.closest('[data-notification-read-item]');
            if (item) markNotificationAndNavigate(item, inbox.dataset.readUrl);
        });

        preference?.querySelector('[data-push-enable]')?.addEventListener('click', (event) => enablePush(event.currentTarget));
        preference?.querySelector('[data-push-disable]')?.addEventListener('click', (event) => disablePush(event.currentTarget));
        preference?.querySelector('[data-push-test]')?.addEventListener('click', (event) => sendTest(event.currentTarget));
    });
})();
