(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const workspace = document.querySelector('[data-attendance-workspace]');
        if (!workspace || !window.AppCore) return;

        const dateInput = workspace.querySelector('[data-attendance-date]');
        const sectionSelect = workspace.querySelector('[data-attendance-section]');
        const assignmentSelect = workspace.querySelector('[data-attendance-assignment]');
        const loadButton = workspace.querySelector('[data-attendance-load]');
        const panel = workspace.querySelector('[data-attendance-panel]');
        const emptyState = workspace.querySelector('[data-attendance-empty]');
        const studentsHost = workspace.querySelector('[data-attendance-students]');
        const saveButton = workspace.querySelector('[data-attendance-save]');
        const canGeneralAttendance = workspace.dataset.generalAttendance === 'true';
        let currentRoster = null;
        let loading = false;

        const updateAttendanceSummary = () => {
            const totals = { present: 0, late: 0, absent: 0, justified: 0, unmarked: 0 };
            studentsHost.querySelectorAll('[data-matricula]').forEach((row) => {
                const state = row.dataset.state ?? '';
                if (!state) totals.unmarked++;
                else if (state.includes('justificada')) totals.justified++;
                else if (state.startsWith('presente')) totals.present++;
                else if (state.startsWith('tardanza')) totals.late++;
                else if (state.startsWith('falta')) totals.absent++;
            });
            Object.entries(totals).forEach(([key, value]) => {
                const counter = workspace.querySelector(`[data-attendance-${key}]`);
                if (counter) counter.textContent = String(value);
            });
        };

        const syncLoadButton = () => {
            const hasAllowedAttendanceScope = canGeneralAttendance || Boolean(assignmentSelect.value);
            loadButton.disabled = loading || !dateInput.value || !sectionSelect.value || !hasAllowedAttendanceScope;
        };
        const invalidateRoster = () => {
            currentRoster = null;
            panel.hidden = true;
            emptyState.hidden = false;
            saveButton.disabled = true;
        };
        const setPlaceholder = (label) => {
            const placeholder = new Option(label, '');
            placeholder.disabled = !canGeneralAttendance;
            assignmentSelect.replaceChildren(placeholder);
        };

        sectionSelect.addEventListener('change', async () => {
            invalidateRoster();
            setPlaceholder('Asistencia general de ingreso');
            assignmentSelect.disabled = !sectionSelect.value;
            syncLoadButton();
            if (!sectionSelect.value) {
                syncLoadButton();
                return;
            }
            try {
                const query = new URLSearchParams({ seccion_id: sectionSelect.value });
                const response = await window.AppCore.request(`${workspace.dataset.assignmentsUrl}?${query}`);
                response.data.items.forEach((item) => assignmentSelect.add(new Option(item.label, item.id)));
                assignmentSelect.disabled = response.data.items.length === 0 && !canGeneralAttendance;
                if (!canGeneralAttendance && response.data.items.length) {
                    assignmentSelect.value = String(response.data.items[0].id);
                }
            } catch (error) {
                assignmentSelect.disabled = true;
                window.AppCore.notify('error', 'No se pudieron cargar los cursos', error.message);
            }
            syncLoadButton();
        });
        dateInput.addEventListener('change', () => { invalidateRoster(); syncLoadButton(); });
        assignmentSelect.addEventListener('change', () => { invalidateRoster(); syncLoadButton(); });

        const stateButtons = [
            ['presente', 'Presente', 'fa-check'],
            ['tardanza_injustificada', 'Tardanza', 'fa-clock'],
            ['falta_injustificada', 'Falta', 'fa-xmark'],
            ['justificada', 'Justificada', 'fa-file-circle-check'],
        ];

        const renderRoster = (roster) => {
            currentRoster = roster;
            studentsHost.replaceChildren();
            workspace.querySelector('[data-attendance-title]').textContent = `${roster.section.level} · ${roster.section.grade} · ${roster.section.name}`;
            workspace.querySelector('[data-attendance-subtitle]').textContent = `${roster.assignment?.course ?? 'Asistencia general'} · ${roster.fecha}`;
            workspace.querySelector('[data-attendance-count]').textContent = `${roster.students.length} estudiantes`;
            roster.students.forEach((student, index) => {
                const row = document.createElement('article');
                row.className = 'attendance-student-row';
                row.dataset.matricula = String(student.matricula_id);
                row.dataset.state = student.estado ?? '';
                const number = document.createElement('span');
                number.className = 'attendance-order';
                number.textContent = String(index + 1).padStart(2, '0');
                const identity = document.createElement('div');
                identity.className = 'attendance-identity';
                const initials = document.createElement('span');
                initials.className = 'attendance-avatar';
                initials.textContent = student.name.split(/\s+/).slice(0, 2).map((part) => part.slice(0, 1)).join('').toUpperCase();
                const description = document.createElement('span');
                const name = document.createElement('strong');
                name.textContent = student.name;
                const documentNumber = document.createElement('small');
                documentNumber.textContent = `DNI ${student.document ?? '—'}`;
                description.append(name, documentNumber);
                identity.append(initials, description);

                const buttons = document.createElement('div');
                buttons.className = 'attendance-status-pills';
                stateButtons.forEach(([state, label, icon]) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'attendance-pill';
                    button.dataset.attendanceState = state;
                    button.innerHTML = `<i class="fa-solid ${icon}"></i><span>${label}</span>`;
                    buttons.append(button);
                });

                const observation = document.createElement('input');
                observation.type = 'text';
                observation.className = 'attendance-observation';
                observation.maxLength = 255;
                observation.placeholder = 'Observación breve';
                observation.value = student.observacion ?? '';
                const currentState = student.estado;
                const selectedButton = [...buttons.children].find((button) => {
                    if (button.dataset.attendanceState === 'justificada') return ['falta_justificada', 'tardanza_justificada'].includes(currentState);
                    return button.dataset.attendanceState === currentState;
                });
                selectedButton?.classList.add('is-selected');
                row.append(number, identity, buttons, observation);
                studentsHost.append(row);
            });
            panel.hidden = false;
            emptyState.hidden = true;
            saveButton.disabled = roster.students.length === 0;
            updateAttendanceSummary();
        };

        const loadRoster = async () => {
            if (!dateInput.value || !sectionSelect.value) return;
            invalidateRoster();
            loading = true;
            loadButton.disabled = true;
            loadButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Cargando lista…';
            try {
                const query = new URLSearchParams({ fecha: dateInput.value, seccion_id: sectionSelect.value });
                if (assignmentSelect.value) query.set('asignacion_docente_id', assignmentSelect.value);
                const response = await window.AppCore.request(`${workspace.dataset.rosterUrl}?${query}`);
                renderRoster(response.data);
            } catch (error) {
                window.AppCore.notify('error', 'No se pudo cargar la lista', error.message);
            } finally {
                loading = false;
                loadButton.innerHTML = '<i class="fa-solid fa-clipboard-list me-2"></i>Cargar lista';
                syncLoadButton();
            }
        };
        loadButton.addEventListener('click', loadRoster);

        studentsHost.addEventListener('click', (event) => {
            const button = event.target.closest('[data-attendance-state]');
            if (!button) return;
            const row = button.closest('[data-matricula]');
            let state = button.dataset.attendanceState;
            if (state === 'justificada') {
                state = row.dataset.state.startsWith('tardanza') ? 'tardanza_justificada' : 'falta_justificada';
            }
            row.dataset.state = state;
            row.querySelectorAll('.attendance-pill').forEach((pill) => pill.classList.toggle('is-selected', pill === button));
            updateAttendanceSummary();
        });

        workspace.querySelector('[data-mark-all]').addEventListener('click', () => {
            studentsHost.querySelectorAll('[data-matricula]').forEach((row) => {
                row.dataset.state = 'presente';
                row.querySelectorAll('.attendance-pill').forEach((button) => button.classList.toggle('is-selected', button.dataset.attendanceState === 'presente'));
            });
            updateAttendanceSummary();
            window.AppCore.notify('success', 'Lista marcada', 'Todos quedaron como presentes. Revisa tardanzas o faltas antes de guardar.');
        });

        saveButton.addEventListener('click', async () => {
            if (!currentRoster) return;
            const rows = [...studentsHost.querySelectorAll('[data-matricula]')];
            const unmarked = rows.find((row) => !row.dataset.state);
            if (unmarked) {
                unmarked.scrollIntoView({ behavior: 'smooth', block: 'center' });
                window.AppCore.notify('warning', 'Faltan estados por marcar', 'Selecciona presente, tardanza, falta o justificada para cada estudiante.');
                return;
            }
            const payload = {
                fecha: currentRoster.fecha,
                seccion_id: Number(sectionSelect.value),
                asignacion_docente_id: assignmentSelect.value ? Number(assignmentSelect.value) : null,
                asistencias: rows.map((row) => ({
                    matricula_id: Number(row.dataset.matricula),
                    estado: row.dataset.state,
                    hora_registro: null,
                    observacion: row.querySelector('.attendance-observation').value.trim() || null,
                })),
            };
            const idle = '<i class="fa-solid fa-cloud-arrow-up me-2"></i>Guardar asistencia';
            saveButton.disabled = true;
            saveButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Guardando…';
            try {
                const response = await window.AppCore.request(workspace.dataset.saveUrl, { method: 'PUT', body: payload });
                window.AppCore.notify('success', response.title, `${response.data.estudiantes} registros de asistencia guardados.`);
                await loadRoster();
            } catch (error) {
                window.AppCore.notify('error', 'No se pudo guardar la asistencia', error.message);
            } finally {
                saveButton.disabled = !currentRoster || currentRoster.students.length === 0;
                saveButton.innerHTML = idle;
            }
        });
    });
})();
