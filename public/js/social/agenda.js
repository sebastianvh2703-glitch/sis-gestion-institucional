(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        if (!window.AppCore) return;
        const form = document.querySelector('[data-agenda-form]');
        const filterSection = document.querySelector('.agenda-filter-bar select[name="seccion_id"]');
        const filterStudent = document.querySelector('.agenda-filter-bar select[name="estudiante_id"]');
        const modalElement = document.querySelector('#agendaModal');
        const modal = modalElement ? window.bootstrap.Modal.getOrCreateInstance(modalElement) : null;

        const filterStudentOptions = (sectionId) => {
            if (!filterStudent) return;
            [...filterStudent.options].forEach((option, index) => {
                if (index === 0) return;
                option.hidden = Boolean(sectionId) && option.dataset.section !== sectionId;
            });
            if (filterStudent.selectedOptions[0]?.hidden) filterStudent.value = '';
        };
        filterSection?.addEventListener('change', () => filterStudentOptions(filterSection.value));
        if (filterSection?.value) filterStudentOptions(filterSection.value);

        const setBusy = (button, active, idle) => {
            button.disabled = active;
            button.innerHTML = active ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando…' : idle;
        };
        const clearErrors = (target) => target.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        const showErrors = (target, errors = {}) => {
            clearErrors(target);
            Object.entries(errors).forEach(([key, messages]) => {
                const field = target.elements.namedItem(key) ?? target.querySelector('[data-agenda-section]');
                if (!field) return;
                field.classList.add('is-invalid');
                const feedback = field.closest('.form-field')?.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = messages?.[0] ?? 'Revisa este campo.';
            });
        };

        if (form && modal) {
            const section = form.querySelector('[data-agenda-section]');
            const student = form.querySelector('[data-agenda-student]');
            const type = form.querySelector('[data-agenda-type]');
            const stickerPanel = form.querySelector('[data-sticker-picker]');
            const stickerValue = form.querySelector('[data-sticker-value]');
            const studentOptions = [...student.options].slice(1);
            const refreshStudents = () => {
                [...student.options].forEach((option, index) => {
                    if (index === 0) return;
                    option.hidden = Boolean(section.value) && option.dataset.section !== section.value;
                });
                if (student.selectedOptions[0]?.hidden) student.value = '';
                refreshStickers();
            };
            const refreshStickers = () => {
                const selected = student.selectedOptions[0];
                const allowed = type.value === 'conducta_positiva' && ['Inicial', 'Primaria'].includes(selected?.dataset.level);
                stickerPanel.hidden = !allowed;
                if (!allowed) stickerValue.value = '';
            };
            const localDate = () => {
                const date = new Date();
                return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
            };

            document.querySelector('[data-open-agenda]')?.addEventListener('click', () => {
                form.reset();
                clearErrors(form);
                form.elements.namedItem('fecha_evento').value = localDate();
                form.elements.namedItem('requiere_firma_padre').checked = true;
                form.querySelectorAll('[data-sticker-choice]').forEach((button) => button.classList.remove('is-selected'));
                refreshStudents();
                modal.show();
            });
            section.addEventListener('change', refreshStudents);
            student.addEventListener('change', refreshStickers);
            type.addEventListener('change', refreshStickers);
            form.querySelectorAll('[data-sticker-choice]').forEach((button) => button.addEventListener('click', () => {
                stickerValue.value = button.dataset.stickerChoice;
                form.querySelectorAll('[data-sticker-choice]').forEach((choice) => choice.classList.toggle('is-selected', choice === button));
            }));

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                clearErrors(form);
                const button = form.querySelector('[data-agenda-submit]');
                const idle = '<i class="fa-solid fa-check me-2"></i>Guardar evento';
                const payload = Object.fromEntries([...form.elements].filter((field) => field.name && field.type !== 'button')
                    .map((field) => [field.name, field.type === 'checkbox' ? field.checked : (field.value.trim() || null)]));
                setBusy(button, true, idle);
                try {
                    const result = await window.AppCore.request(form.dataset.endpoint, { method: 'POST', body: payload });
                    window.AppCore.notify('success', result.title, result.message);
                    modal.hide();
                    window.setTimeout(() => window.location.reload(), 450);
                } catch (error) {
                    if (error.status === 422 && error.payload?.errors) showErrors(form, error.payload.errors);
                    else window.AppCore.notify('error', error.payload?.title ?? 'No se pudo guardar', error.message);
                } finally { setBusy(button, false, idle); }
            });
        }

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-sign-event]');
            if (!button) return;
            const confirmed = await window.AppCore.confirm({
                title: '¿Confirmar lectura?',
                text: 'Tu nombre y la fecha de confirmación quedarán registrados en la agenda.',
                confirmText: 'Firmar lectura',
            });
            if (!confirmed) return;
            const idle = button.innerHTML;
            setBusy(button, true, idle);
            try {
                const result = await window.AppCore.request(button.dataset.endpoint, { method: 'POST', body: {} });
                window.AppCore.notify('success', result.title, result.message);
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                window.AppCore.notify('error', error.payload?.title ?? 'No se pudo firmar', error.message);
            } finally { setBusy(button, false, idle); }
        });
    });
})();
