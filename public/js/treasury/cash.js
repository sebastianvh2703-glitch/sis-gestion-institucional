(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const workspace = document.querySelector('[data-cash-workspace]');
        if (!workspace || !window.AppCore) return;

        const openForm = workspace.querySelector('[data-cash-open-form]');
        const closeForm = workspace.querySelector('[data-cash-close-form]');
        const searchForm = workspace.querySelector('[data-cash-search-form]');
        const searchInput = workspace.querySelector('[data-cash-search-input]');
        const searchButton = workspace.querySelector('[data-cash-search-submit]');
        const results = workspace.querySelector('[data-cash-results]');
        const empty = workspace.querySelector('[data-cash-empty]');
        const paymentForm = document.querySelector('[data-payment-form]');
        const paymentModal = window.bootstrap.Modal.getOrCreateInstance(document.querySelector('#paymentModal'));
        const paymentAccounts = document.querySelector('[data-payment-accounts]');
        const paymentTotal = document.querySelector('[data-payment-total]');
        const hasCashbox = Boolean(closeForm);
        let activeDebtor = null;

        const escapeHtml = (value = '') => String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[character]);
        const toCents = (value) => {
            const normalized = String(value ?? '0').trim().replace(',', '.');
            if (!/^-?\d+(?:\.\d{1,2})?$/.test(normalized)) return 0;
            const negative = normalized.startsWith('-');
            const [whole, fraction = ''] = normalized.replace('-', '').split('.');
            const cents = Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
            return negative ? -cents : cents;
        };
        const money = (cents) => `S/ ${(cents / 100).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        const setBusy = (button, active, idle) => {
            button.disabled = active;
            button.innerHTML = active ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando…' : idle;
        };
        const showUpgrade = async (error) => {
            if (window.Swal) await window.Swal.fire({ icon: 'warning', title: error.payload?.title ?? 'Tesorería disponible en Pro', text: error.message, confirmButtonText: 'Entendido' });
            else window.AppCore.notify('warning', 'Disponible en plan Pro', error.message);
        };
        const showErrors = (form, errors = {}) => {
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            Object.entries(errors).forEach(([key, messages]) => {
                const field = form.elements.namedItem(key);
                if (!field) return;
                field.classList.add('is-invalid');
                const feedback = field.closest('.form-field')?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
            });
        };

        openForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = openForm.querySelector('[data-cash-open-submit]');
            const idle = '<i class="fa-solid fa-lock-open me-2"></i>Abrir caja';
            setBusy(button, true, idle);
            try {
                const payload = Object.fromEntries([...openForm.elements].filter((field) => field.name).map((field) => [field.name, field.value.trim() || null]));
                const result = await window.AppCore.request(workspace.dataset.openUrl, { method: 'POST', body: payload });
                window.AppCore.notify('success', result.title, result.message);
                window.setTimeout(() => window.location.reload(), 420);
            } catch (error) {
                if (error.status === 403) await showUpgrade(error);
                else window.AppCore.notify('error', 'No se pudo abrir la caja', error.message);
            } finally { setBusy(button, false, idle); }
        });

        closeForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = closeForm.querySelector('[data-cash-close-submit]');
            const physical = closeForm.elements.namedItem('monto_fisico_declarado').value;
            if (!/^\d+(?:\.\d{1,2})?$/.test(physical)) {
                window.AppCore.notify('warning', 'Monto físico inválido', 'Ingresa el efectivo contado con hasta dos decimales.');
                return;
            }
            const idle = '<i class="fa-solid fa-lock me-2"></i>Revisar y cerrar caja';
            setBusy(button, true, idle);
            try {
                const summary = await window.AppCore.request(workspace.dataset.summaryUrl);
                const systemCents = toCents(summary.data.sistema);
                const physicalCents = toCents(physical);
                const difference = physicalCents - systemCents;
                const approved = await window.AppCore.confirm({
                    title: 'Confirmar cierre de caja',
                    text: `Sistema: ${money(systemCents)} · Contado: ${money(physicalCents)} · Diferencia: ${money(difference)}. El cierre guardará ambos importes.`,
                    confirmText: 'Cerrar caja',
                    cancelText: 'Revisar',
                });
                if (!approved) return;
                const payload = Object.fromEntries([...closeForm.elements].filter((field) => field.name).map((field) => [field.name, field.value.trim() || null]));
                const result = await window.AppCore.request(workspace.dataset.closeUrl, { method: 'PUT', body: payload });
                window.AppCore.notify('success', result.title, `Sistema ${money(toCents(result.data.monto_sistema_cierre))} · contado ${money(toCents(result.data.monto_fisico_declarado))} · diferencia ${money(toCents(result.data.diferencia))}.`);
                window.setTimeout(() => window.location.reload(), 650);
            } catch (error) {
                if (error.status === 403) await showUpgrade(error);
                else window.AppCore.notify('error', 'No se pudo cerrar la caja', error.message);
            } finally { setBusy(button, false, idle); }
        });

        const renderDebtors = (items) => {
            results.replaceChildren();
            if (!items.length) {
                results.hidden = true;
                empty.hidden = false;
                empty.querySelector('strong').textContent = 'No se encontraron cuotas pendientes';
                empty.querySelector('span').textContent = 'Prueba con DNI, código SIAGIE o parte del nombre del estudiante o apoderado.';
                return;
            }
            items.forEach((debtor) => {
                const card = document.createElement('article');
                card.className = 'debtor-card';
                card.dataset.matricula = String(debtor.matricula_id);
                card.dataset.debtor = JSON.stringify(debtor);
                const guardianOptions = ['<option value="">Selecciona pagador (opcional)</option>', ...debtor.guardians.map((guardian) => `<option value="${guardian.id}">${escapeHtml(guardian.name)} · ${escapeHtml(guardian.document ?? '')}</option>`)].join('');
                const accountRows = debtor.accounts.map((account) => {
                    const overdue = account.status === 'vencido';
                    const partial = account.status === 'pagado_parcial';
                    const stateLabel = overdue ? 'Vencida' : partial ? 'Pago parcial' : 'Pendiente';
                    const stateClass = overdue ? 'bg-danger-subtle text-danger' : partial ? 'bg-info-subtle text-info-emphasis' : 'bg-warning-subtle text-warning-emphasis';
                    return `
                        <label class="debtor-account-row">
                            <input class="form-check-input" type="checkbox" data-debt-select value="${account.id}">
                            <span class="debt-description"><strong>${escapeHtml(account.description)}</strong><small>Vence ${escapeHtml(account.due ?? '—')} · ${escapeHtml(account.concept ?? '')}</small></span>
                            <span class="badge rounded-pill ${stateClass}">${stateLabel}</span>
                            <span class="debt-balance">${money(toCents(account.balance))}</span>
                        </label>`;
                }).join('');
                card.innerHTML = `
                    <header class="debtor-card-heading"><span class="debtor-avatar"><i class="fa-solid fa-user-graduate"></i></span><span><strong>${escapeHtml(debtor.student.name)}</strong><small>${escapeHtml(debtor.student.document ?? '')} · ${escapeHtml(debtor.student.code ?? '')} · ${escapeHtml(debtor.student.level ?? '')} ${escapeHtml(debtor.student.section ?? '')}</small></span><span class="badge rounded-pill bg-warning-subtle text-warning-emphasis debtor-debt-badge">Con deuda</span><label class="form-field debtor-guardian"><span>Apoderado pagador</span><select class="form-select" data-debtor-payer>${guardianOptions}</select></label></header>
                    <div class="debtor-account-list">${accountRows}</div>
                    <footer class="debtor-card-footer"><span><b data-selected-count>0</b> cuotas seleccionadas</span><button type="button" class="btn btn-sm btn-primary app-primary-button" data-open-payment ${hasCashbox ? '' : 'disabled'}><i class="fa-solid fa-cash-register me-2"></i>Preparar cobro</button></footer>`;
                results.append(card);
            });
            results.hidden = false;
            empty.hidden = true;
        };

        searchForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (searchInput.value.trim().length < 2) return;
            const idle = '<i class="fa-solid fa-magnifying-glass me-2"></i>Buscar cuotas';
            setBusy(searchButton, true, idle);
            try {
                const query = new URLSearchParams({ q: searchInput.value.trim() });
                const result = await window.AppCore.request(`${workspace.dataset.searchUrl}?${query}`);
                renderDebtors(result.data.items);
            } catch (error) {
                if (error.status === 403) await showUpgrade(error);
                else window.AppCore.notify('error', 'No se pudo buscar', error.message);
            } finally { setBusy(searchButton, false, idle); }
        });

        results.addEventListener('change', (event) => {
            const card = event.target.closest('.debtor-card');
            if (!card) return;
            const selected = card.querySelectorAll('[data-debt-select]:checked').length;
            card.querySelector('[data-selected-count]').textContent = String(selected);
        });

        results.addEventListener('click', (event) => {
            const button = event.target.closest('[data-open-payment]');
            if (!button) return;
            const card = button.closest('.debtor-card');
            const selectedIds = new Set([...card.querySelectorAll('[data-debt-select]:checked')].map((field) => field.value));
            if (!selectedIds.size) {
                window.AppCore.notify('warning', 'Selecciona cuotas', 'Marca una o más cuotas antes de preparar el cobro.');
                return;
            }
            activeDebtor = JSON.parse(card.dataset.debtor);
            const payerId = card.querySelector('[data-debtor-payer]').value;
            const guardian = activeDebtor.guardians.find((item) => String(item.id) === payerId);
            paymentForm.reset();
            paymentForm.elements.namedItem('matricula_id').value = String(activeDebtor.matricula_id);
            paymentForm.elements.namedItem('apoderado_pagador_id').value = guardian?.id ?? '';
            paymentForm.elements.namedItem('cliente_tipo_doc').value = guardian?.document?.length === 11 ? 'RUC' : 'DNI';
            paymentForm.elements.namedItem('cliente_num_doc').value = guardian?.document ?? activeDebtor.student.document ?? '';
            paymentForm.elements.namedItem('cliente_nombre_razon').value = guardian?.name ?? activeDebtor.student.name;
            document.querySelector('[data-payment-student]').textContent = `${activeDebtor.student.name} · ${activeDebtor.student.document ?? ''}`;
            paymentAccounts.replaceChildren();
            activeDebtor.accounts.filter((account) => selectedIds.has(String(account.id))).forEach((account) => {
                const row = document.createElement('div');
                row.className = 'payment-account-row';
                row.innerHTML = `<span class="payment-account-copy"><strong>${escapeHtml(account.description)}</strong><small>${escapeHtml(account.due ?? '')} · Saldo ${money(toCents(account.balance))}</small></span><label class="form-field"><span>Aplicar hasta ${money(toCents(account.balance))}</span><input class="form-control" type="number" min="0.01" max="${escapeHtml(account.balance)}" step="0.01" value="${escapeHtml(account.balance)}" data-payment-amount data-account-id="${account.id}" data-account-balance="${escapeHtml(account.balance)}"></label>`;
                paymentAccounts.append(row);
            });
            updatePaymentTotal();
            paymentModal.show();
        });

        const updatePaymentTotal = () => {
            const cents = [...paymentAccounts.querySelectorAll('[data-payment-amount]')].reduce((sum, field) => sum + toCents(field.value), 0);
            paymentTotal.textContent = money(cents);
        };
        paymentAccounts.addEventListener('input', updatePaymentTotal);
        paymentForm.elements.namedItem('tipo_comprobante').addEventListener('change', (event) => {
            if (event.currentTarget.value === 'factura') paymentForm.elements.namedItem('cliente_tipo_doc').value = 'RUC';
            else if (paymentForm.elements.namedItem('cliente_tipo_doc').value === 'RUC') paymentForm.elements.namedItem('cliente_tipo_doc').value = 'DNI';
        });

        paymentForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = paymentForm.querySelector('[data-payment-submit]');
            const details = [...paymentAccounts.querySelectorAll('[data-payment-amount]')].map((field) => ({
                cuenta_por_cobrar_id: Number(field.dataset.accountId), monto_aplicado: field.value,
            }));
            if (details.some((detail) => toCents(detail.monto_aplicado) < 1
                || toCents(detail.monto_aplicado) > toCents(paymentAccounts.querySelector(`[data-account-id="${detail.cuenta_por_cobrar_id}"]`).dataset.accountBalance))) {
                window.AppCore.notify('warning', 'Monto fuera de saldo', 'Cada importe debe ser positivo y no superar el saldo de su cuota.');
                return;
            }
            const payload = Object.fromEntries([...paymentForm.elements].filter((field) => field.name && field.type !== 'button')
                .map((field) => [field.name, field.value.trim() || null]));
            payload.detalles = details;
            const idle = '<i class="fa-solid fa-check me-2"></i>Confirmar pago y emitir';
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(workspace.dataset.collectUrl, { method: 'POST', body: payload });
                window.AppCore.notify('success', result.title, `${result.message} ${result.data.comprobante?.serie ?? ''}-${String(result.data.comprobante?.correlativo ?? '').padStart(8, '0')}`);
                paymentModal.hide();
                const refreshed = await window.AppCore.request(`${workspace.dataset.searchUrl}?${new URLSearchParams({ q: searchInput.value.trim() })}`);
                renderDebtors(refreshed.data.items);
                const summary = await window.AppCore.request(workspace.dataset.summaryUrl);
                workspace.querySelector('[data-cash-estimate]')?.replaceChildren(document.createTextNode(money(toCents(summary.data.sistema))));
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) showErrors(paymentForm, error.payload.errors);
                else if (error.status === 403) await showUpgrade(error);
                else window.AppCore.notify('error', 'No se pudo registrar el pago', error.message);
            } finally { setBusy(button, false, idle); }
        });
    });
})();
