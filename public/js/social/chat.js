(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const workspace = document.querySelector('[data-chat-workspace]');
        if (!workspace || !window.AppCore) return;

        const createForm = document.querySelector('[data-create-chat-form]');
        createForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = createForm.querySelector('[data-create-chat-submit]');
            const original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Iniciando…';
            const formData = new FormData(createForm);
            try {
                const result = await window.AppCore.request(createForm.dataset.url, {
                    method: 'POST',
                    body: {
                        recipient_user_id: formData.get('recipient_user_id'),
                        estudiante_referencia_id: formData.get('estudiante_referencia_id') || null,
                    },
                });
                window.AppCore.notify('success', result.title, result.message);
                window.location.assign(`${window.location.pathname}?conversacion=${result.data.id}`);
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo iniciar', error.message);
            } finally {
                button.disabled = false;
                button.innerHTML = original;
            }
        });

        const messageList = workspace.querySelector('[data-chat-messages]');
        const composer = workspace.querySelector('[data-chat-composer]');
        const conversationButtons = [...workspace.querySelectorAll('[data-chat-conversation]')];
        if (!messageList || !composer) return;
        const title = workspace.querySelector('[data-thread-title]');
        const student = workspace.querySelector('[data-thread-student]');
        const stateBadge = workspace.querySelector('[data-thread-state]');
        const sendButton = composer.querySelector('[data-chat-send]');
        const blockButton = workspace.querySelector('[data-block-chat]');
        let threadRequest = 0;

        const formatTime = (value) => {
            if (!value) return '';
            const date = new Date(value);
            return Number.isNaN(date.getTime()) ? '' : new Intl.DateTimeFormat('es-PE', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }).format(date);
        };
        const renderMessage = (message) => {
            const article = document.createElement('article');
            article.className = `chat-message ${message.propio ? 'is-own' : ''}`;
            const header = document.createElement('div');
            header.className = 'chat-message-meta';
            const sender = document.createElement('strong');
            sender.textContent = message.propio ? 'Tú' : (message.remitente ?? 'Participante');
            const time = document.createElement('time');
            time.textContent = formatTime(message.fecha);
            header.append(sender, time);
            const bubble = document.createElement('div');
            bubble.className = 'chat-message-bubble';
            const content = document.createElement('p');
            content.textContent = message.contenido ?? '';
            bubble.append(content);
            if (message.flag_auditoria_alerta) {
                const flag = document.createElement('span');
                flag.className = 'chat-audit-flag';
                flag.innerHTML = '<i class="fa-solid fa-shield-halved"></i> Revisión de Dirección';
                flag.title = message.motivo_alerta ?? 'Coincidencia en filtro preventivo';
                bubble.append(flag);
            }
            article.append(header, bubble);
            return article;
        };
        const renderMessages = (messages) => {
            messageList.replaceChildren();
            if (!messages.length) {
                const empty = document.createElement('div');
                empty.className = 'chat-thread-empty chat-inline-empty';
                empty.innerHTML = '<span><i class="fa-regular fa-comment-dots"></i></span><strong>Conversación iniciada</strong><p>Envía el primer mensaje para continuar el hilo.</p>';
                messageList.append(empty);
                return;
            }
            messages.forEach((message) => messageList.append(renderMessage(message)));
            messageList.scrollTop = messageList.scrollHeight;
        };
        const setBusy = (button, active, idle) => {
            button.disabled = active;
            button.innerHTML = active ? '<i class="fa-solid fa-spinner fa-spin"></i><span>Enviando</span>' : idle;
        };
        const loadMessages = async (conversationId) => {
            const requestId = ++threadRequest;
            messageList.replaceChildren();
            const loading = document.createElement('div');
            loading.className = 'chat-loading-state';
            loading.textContent = 'Cargando conversación…';
            messageList.append(loading);
            try {
                const result = await window.AppCore.request(`${workspace.dataset.messagesBase}/${conversationId}/mensajes`);
                if (requestId !== threadRequest) return;
                renderMessages(result.data);
            } catch (error) {
                if (requestId !== threadRequest) return;
                messageList.replaceChildren();
                const failure = document.createElement('div');
                failure.className = 'chat-thread-empty chat-inline-empty';
                failure.textContent = error.message;
                messageList.append(failure);
                window.AppCore.notify('error', 'No se pudo abrir el hilo', error.message);
            }
        };
        const updateState = (state) => {
            const active = state === 'activa';
            composer.dataset.state = state;
            const input = composer.elements.namedItem('contenido');
            input.disabled = !active;
            sendButton.disabled = !active;
            if (stateBadge) {
                stateBadge.textContent = active ? 'Activa' : (state === 'bloqueada_por_direccion' ? 'Bloqueada' : 'Archivada');
                stateBadge.className = `badge rounded-pill ${active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'}`;
            }
            if (blockButton) blockButton.hidden = state === 'bloqueada_por_direccion';
        };
        const selectConversation = (button) => {
            conversationButtons.forEach((item) => item.classList.toggle('is-active', item === button));
            composer.dataset.id = button.dataset.id;
            if (title) title.textContent = button.dataset.title;
            if (student) student.textContent = button.dataset.student || 'Conversación institucional';
            updateState(button.dataset.state);
            loadMessages(button.dataset.id);
        };

        const currentId = composer.dataset.id;
        const activeButton = conversationButtons.find((button) => button.dataset.id === currentId);
        conversationButtons.forEach((button) => button.addEventListener('click', () => selectConversation(button)));
        if (activeButton) loadMessages(currentId);

        composer.addEventListener('submit', async (event) => {
            event.preventDefault();
            const content = composer.elements.namedItem('contenido').value.trim();
            if (!content) return;
            const button = composer.querySelector('[data-chat-send]');
            const idle = '<i class="fa-solid fa-paper-plane"></i><span>Enviar</span>';
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(`${workspace.dataset.messagesBase}/${composer.dataset.id}/mensajes`, {
                    method: 'POST', body: { tipo_mensaje: 'texto', contenido: content },
                });
                const currentMessages = await window.AppCore.request(`${workspace.dataset.messagesBase}/${composer.dataset.id}/mensajes`);
                renderMessages(currentMessages.data);
                composer.elements.namedItem('contenido').value = '';
                const selected = conversationButtons.find((item) => item.dataset.id === composer.dataset.id);
                if (selected) {
                    selected.dataset.state = 'activa';
                    selected.querySelector('.chat-conversation-copy > span').textContent = content;
                    selected.querySelector('.chat-conversation-meta time').textContent = 'ahora';
                }
                window.AppCore.notify('success', result.title, result.message);
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo enviar', error.message);
            } finally { setBusy(button, false, idle); }
        });

        composer.elements.namedItem('contenido').addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                composer.requestSubmit();
            }
        });

        document.querySelector('[data-block-chat]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const confirmed = await window.AppCore.confirm({
                title: '¿Bloquear esta conversación?',
                text: 'El historial se conservará y sus participantes ya no podrán enviar mensajes.',
                confirmText: 'Bloquear conversación',
            });
            if (!confirmed) return;
            const idle = button.innerHTML;
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(`${workspace.dataset.blockBase}/${composer.dataset.id}/bloquear`, { method: 'POST', body: {} });
                updateState(result.data.estado);
                composer.dataset.state = result.data.estado;
                button.hidden = true;
                window.AppCore.notify('success', result.title, result.message);
                const selected = conversationButtons.find((item) => item.dataset.id === composer.dataset.id);
                if (selected) selected.dataset.state = result.data.estado;
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo bloquear', error.message);
            } finally {
                if (button.isConnected) setBusy(button, false, idle);
            }
        });
    });
})();
