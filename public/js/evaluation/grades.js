(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const workspace = document.querySelector('[data-grade-workspace]');
        if (!workspace || !window.AppCore) return;

        const periodSelect = workspace.querySelector('[data-grade-period]');
        const sectionSelect = workspace.querySelector('[data-grade-section]');
        const assignmentSelect = workspace.querySelector('[data-grade-assignment]');
        const loadButton = workspace.querySelector('[data-grade-load]');
        const panel = workspace.querySelector('[data-grade-panel]');
        const emptyState = workspace.querySelector('[data-grade-empty]');
        const grid = workspace.querySelector('[data-grade-grid]');
        const gridContainer = workspace.querySelector('[data-grade-grid-container]');
        const alertBox = workspace.querySelector('[data-matrix-alert]');
        const saveButton = workspace.querySelector('[data-grade-save]');
        let currentMatrix = null;
        let loading = false;

        const localError = (title, message) => window.AppCore.notify('error', title, message);
        const setOptionPlaceholder = (select, label) => {
            select.replaceChildren(new Option(label, ''));
        };
        const syncLoadButton = () => {
            loadButton.disabled = loading || !periodSelect.value || !sectionSelect.value || !assignmentSelect.value;
        };
        const invalidateMatrix = () => {
            currentMatrix = null;
            panel.hidden = true;
            emptyState.hidden = false;
            saveButton.disabled = true;
        };
        const setLoading = (active, target = loadButton, idle = '<i class="fa-solid fa-arrow-right me-2"></i>Abrir grilla') => {
            loading = active;
            target.disabled = active;
            target.innerHTML = active ? '<i class="fa-solid fa-spinner fa-spin me-2"></i>Cargando…' : idle;
            syncLoadButton();
        };

        sectionSelect.addEventListener('change', async () => {
            invalidateMatrix();
            setOptionPlaceholder(assignmentSelect, sectionSelect.value ? 'Cargando asignaciones…' : 'Primero selecciona una sección');
            assignmentSelect.disabled = true;
            if (!sectionSelect.value) {
                syncLoadButton();
                return;
            }
            try {
                const response = await window.AppCore.request(`${workspace.dataset.assignmentsUrl}?seccion_id=${encodeURIComponent(sectionSelect.value)}`);
                setOptionPlaceholder(assignmentSelect, response.data.items.length ? 'Selecciona área y docente' : 'Sin asignaciones disponibles');
                response.data.items.forEach((item) => assignmentSelect.add(new Option(item.label, item.id)));
                assignmentSelect.disabled = response.data.items.length === 0;
            } catch (error) {
                setOptionPlaceholder(assignmentSelect, 'No se pudieron cargar asignaciones');
                localError('No se pudieron cargar los cursos', error.message);
            }
            syncLoadButton();
        });
        periodSelect.addEventListener('change', () => { invalidateMatrix(); syncLoadButton(); });
        assignmentSelect.addEventListener('change', () => { invalidateMatrix(); syncLoadButton(); });

        const appendCell = (row, tag, className, text = '') => {
            const cell = document.createElement(tag);
            cell.className = className;
            if (text !== '') cell.textContent = text;
            row.append(cell);
            return cell;
        };

        const renderScale = (matrix) => {
            const holder = workspace.querySelector('[data-scale-legend]');
            holder.replaceChildren();
            const label = document.createElement('span');
            label.className = 'scale-legend-title';
            label.textContent = matrix.level.type === 'vigesimal' ? 'Escala vigesimal · 0 a 20' : 'Escala literal MINEDU';
            holder.append(label);
            if (matrix.level.type !== 'vigesimal') matrix.scale.forEach((entry) => {
                const chip = document.createElement('span');
                chip.className = 'scale-legend-chip';
                chip.style.setProperty('--scale-color', entry.color);
                chip.innerHTML = `<strong>${escapeHtml(entry.code)}</strong><span>${escapeHtml(entry.label)}</span>`;
                holder.append(chip);
            });
            else {
                const range = document.createElement('span');
                range.className = 'scale-legend-range';
                range.textContent = 'Ingresa una nota numérica entre 0 y 20';
                holder.append(range);
            }
        };

        const escapeHtml = (value = '') => String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[character]);

        const validateValue = (rawValue, matrix) => {
            const value = String(rawValue ?? '').trim().replace(',', '.');
            if (!value) return { valid: true, literal: null, numeric: null, value: '' };
            const upper = value.toLocaleUpperCase('es-PE');
            const literal = matrix.scale.find((entry) => entry.code.toLocaleUpperCase('es-PE') === upper);
            const numeric = Number(value);
            const isNumeric = /^\d+(?:\.\d{1,2})?$/.test(value) && Number.isFinite(numeric) && numeric >= 0 && numeric <= 20;
            if (matrix.level.type === 'literal') {
                return literal ? { valid: true, literal: upper, numeric: null, value: upper } : { valid: false };
            }
            if (matrix.level.type === 'vigesimal') {
                return isNumeric ? { valid: true, literal: null, numeric, value } : { valid: false };
            }
            if (literal) return { valid: true, literal: upper, numeric: null, value: upper };
            if (isNumeric) return { valid: true, literal: null, numeric, value };
            return { valid: false };
        };

        const addGridInput = ({ rowElement, value, className, rowIndex, columnIndex, criteriaId = null, competencyId = null, levelType, placeholder = '' }) => {
            const cell = appendCell(rowElement, 'td', className);
            if (criteriaId !== null) {
                const input = document.createElement('input');
                input.type = 'text';
                input.className = 'grade-cell';
                input.autocomplete = 'off';
                input.spellcheck = false;
                input.maxLength = 5;
                input.placeholder = placeholder;
                input.value = value?.valor_literal ?? (value?.valor_numerico ?? '');
                input.dataset.gridRow = String(rowIndex);
                input.dataset.gridColumn = String(columnIndex);
                input.dataset.criterionId = String(criteriaId);
                input.dataset.levelType = levelType;
                input.dataset.origin = value?.origen ?? 'manual';
                input.setAttribute('aria-label', `Calificación · ${criteriaId}`);
                cell.append(input);
                return cell;
            }

            const textarea = document.createElement('textarea');
            textarea.className = 'conclusion-cell';
            textarea.maxLength = 5000;
            textarea.rows = 2;
            textarea.placeholder = 'Conclusión descriptiva…';
            textarea.value = value?.text ?? '';
            textarea.dataset.competencyId = String(competencyId);
            textarea.dataset.gridRow = String(rowIndex);
            textarea.dataset.gridColumn = String(columnIndex);
            cell.append(textarea);
            const hasNumericConsolidation = value?.numeric !== null
                && value?.numeric !== undefined
                && Number.isFinite(Number(value.numeric));
            if (value?.literal || hasNumericConsolidation) {
                const badge = document.createElement('small');
                badge.className = 'consolidated-grade';
                badge.textContent = value.literal ? `Consolidado ${value.literal}` : `Promedio ${Number(value.numeric).toFixed(2)}`;
                cell.append(badge);
            }
            return cell;
        };

        const renderMatrix = (matrix) => {
            currentMatrix = matrix;
            grid.replaceChildren();
            alertBox.hidden = !matrix.read_only_reason;
            alertBox.textContent = matrix.read_only_reason ?? '';
            alertBox.classList.toggle('alert-extemporaneous', matrix.extemporaneous_allowed);
            workspace.querySelector('[data-matrix-title]').textContent = `${matrix.assignment.course} · ${matrix.assignment.level} ${matrix.assignment.grade}`;
            workspace.querySelector('[data-matrix-subtitle]').textContent = `${matrix.assignment.section} · ${matrix.period.name} · Docente: ${matrix.assignment.teacher ?? 'Sin dato'}`;
            const stateBadge = workspace.querySelector('[data-matrix-state]');
            stateBadge.textContent = matrix.period.state === 'abierto' ? 'Edición abierta' : (matrix.extemporaneous_allowed ? 'Edición extemporánea' : 'Solo lectura');
            stateBadge.className = `matrix-state-badge ${matrix.period.state === 'abierto' ? 'matrix-state-open' : matrix.extemporaneous_allowed ? 'matrix-state-late' : 'matrix-state-locked'}`;
            workspace.querySelector('[data-matrix-count]').textContent = `${matrix.students.length} estudiantes · ${matrix.criteria.length} criterios · ${matrix.competencies.length} competencias`;
            renderScale(matrix);

            const head = document.createElement('thead');
            const headerRow = document.createElement('tr');
            appendCell(headerRow, 'th', 'student-heading', 'Estudiante');
            matrix.criteria.forEach((criterion, index) => {
                const th = appendCell(headerRow, 'th', 'criterion-heading');
                th.dataset.criterion = String(criterion.id);
                const eyebrow = document.createElement('small');
                eyebrow.textContent = `CRITERIO ${criterion.order} · ${criterion.weight}%`;
                const strong = document.createElement('strong');
                strong.textContent = criterion.name;
                const competency = document.createElement('span');
                competency.textContent = criterion.competency;
                th.append(eyebrow, strong, competency);
            });
            matrix.competencies.forEach((competency) => {
                const th = appendCell(headerRow, 'th', 'conclusion-heading');
                const eyebrow = document.createElement('small');
                eyebrow.textContent = 'CONCLUSIÓN EBR';
                const strong = document.createElement('strong');
                strong.textContent = competency.name;
                th.append(eyebrow, strong);
            });
            head.append(headerRow);
            grid.append(head);

            const body = document.createElement('tbody');
            matrix.students.forEach((student, rowIndex) => {
                const row = document.createElement('tr');
                row.dataset.matricula = String(student.matricula_id);
                const identity = appendCell(row, 'th', 'student-identity');
                identity.scope = 'row';
                const studentName = document.createElement('strong');
                studentName.textContent = student.name;
                const documentNumber = document.createElement('small');
                documentNumber.textContent = `DNI ${student.document ?? '—'}`;
                identity.append(studentName, documentNumber);
                matrix.criteria.forEach((criterion, columnIndex) => {
                    const value = student.scores.find((score) => Number(score.criterion_id) === Number(criterion.id)) ?? {};
                    addGridInput({
                        rowElement: row, value, className: 'grade-score-cell', rowIndex,
                        columnIndex, criteriaId: criterion.id, levelType: matrix.level.type,
                    });
                });
                matrix.competencies.forEach((competency, index) => {
                    addGridInput({
                        rowElement: row,
                        value: student.conclusions.find((conclusion) => Number(conclusion.competency_id) === Number(competency.id)) ?? {},
                        className: 'grade-conclusion-cell', rowIndex,
                        columnIndex: matrix.criteria.length + index,
                        competencyId: competency.id,
                    });
                });
                body.append(row);
            });
            grid.append(body);

            if (matrix.students.length === 0) {
                const emptyRow = document.createElement('tr');
                const emptyCell = appendCell(emptyRow, 'td', 'grade-grid-empty');
                emptyCell.colSpan = 1 + matrix.criteria.length + matrix.competencies.length;
                emptyCell.textContent = 'Esta sección todavía no tiene estudiantes con matrícula activa.';
                body.append(emptyRow);
            } else if (matrix.criteria.length === 0) {
                const emptyRow = document.createElement('tr');
                const emptyCell = appendCell(emptyRow, 'td', 'grade-grid-empty');
                emptyCell.colSpan = 1 + matrix.competencies.length;
                emptyCell.textContent = 'No hay criterios académicos para el curso y el periodo elegidos. Configúralos en Criterios y escalas.';
                body.append(emptyRow);
            }

            grid.dataset.readOnly = String(matrix.read_only);
            gridContainer.classList.toggle('grade-grid-locked', matrix.read_only);
            grid.querySelectorAll('input.grade-cell, textarea.conclusion-cell').forEach((field) => { field.disabled = matrix.read_only; });
            saveButton.disabled = matrix.read_only || matrix.students.length === 0 || matrix.criteria.length === 0;
            panel.hidden = false;
            emptyState.hidden = true;
        };

        const loadMatrix = async () => {
            if (!periodSelect.value || !assignmentSelect.value) return;
            invalidateMatrix();
            setLoading(true);
            try {
                const query = new URLSearchParams({ periodo_id: periodSelect.value, asignacion_docente_id: assignmentSelect.value });
                const response = await window.AppCore.request(`${workspace.dataset.matrixUrl}?${query}`);
                renderMatrix(response.data);
            } catch (error) {
                localError('No se pudo abrir la grilla', error.message);
            } finally {
                setLoading(false);
            }
        };
        loadButton.addEventListener('click', loadMatrix);
        workspace.querySelector('[data-grade-refresh]').addEventListener('click', loadMatrix);

        const orderedFields = () => [...grid.querySelectorAll('input.grade-cell, textarea.conclusion-cell')]
            .sort((a, b) => Number(a.dataset.gridRow) - Number(b.dataset.gridRow)
                || Number(a.dataset.gridColumn) - Number(b.dataset.gridColumn));
        const focusCell = (row, column) => {
            const field = orderedFields().find((item) => Number(item.dataset.gridRow) === row && Number(item.dataset.gridColumn) === column);
            field?.focus();
            field?.select?.();
        };

        grid.addEventListener('keydown', (event) => {
            const field = event.target.closest('input.grade-cell');
            if (!field || !currentMatrix || currentMatrix.read_only) return;
            const row = Number(field.dataset.gridRow);
            const column = Number(field.dataset.gridColumn);
            const maxColumn = currentMatrix.criteria.length + currentMatrix.competencies.length - 1;
            const maxRow = currentMatrix.students.length - 1;
            let next = null;
            if (event.key === 'Enter' || event.key === 'ArrowDown') next = [Math.min(maxRow, row + 1), column];
            if (event.key === 'ArrowUp') next = [Math.max(0, row - 1), column];
            if (event.key === 'ArrowRight' || (event.key === 'Tab' && !event.shiftKey)) next = column < maxColumn ? [row, column + 1] : [Math.min(maxRow, row + 1), 0];
            if (event.key === 'ArrowLeft' || (event.key === 'Tab' && event.shiftKey)) next = column > 0 ? [row, column - 1] : [Math.max(0, row - 1), maxColumn];
            if (!next) return;
            event.preventDefault();
            focusCell(next[0], next[1]);
        });

        grid.addEventListener('input', (event) => {
            const field = event.target.closest('input.grade-cell');
            if (!field || !currentMatrix) return;
            field.dataset.origin = 'manual';
            const result = validateValue(field.value, currentMatrix);
            field.classList.toggle('is-invalid', !result.valid);
            field.classList.toggle('is-valid-grade', result.valid && result.value !== '');
        });

        grid.addEventListener('paste', (event) => {
            const start = event.target.closest('input.grade-cell, textarea.conclusion-cell');
            if (!start || !currentMatrix || currentMatrix.read_only) return;
            const text = event.clipboardData?.getData('text/plain') ?? '';
            if (!text) return;
            event.preventDefault();
            const rows = text.replace(/\r/g, '').split('\n').filter((line, index, all) => line !== '' || index < all.length - 1)
                .map((line) => line.split('\t'));
            let accepted = 0;
            let rejected = 0;
            const startRow = Number(start.dataset.gridRow);
            const startColumn = Number(start.dataset.gridColumn);
            rows.forEach((values, rowOffset) => values.forEach((value, columnOffset) => {
                const field = orderedFields().find((item) => Number(item.dataset.gridRow) === startRow + rowOffset
                    && Number(item.dataset.gridColumn) === startColumn + columnOffset);
                if (!field) return;
                if (field.matches('textarea.conclusion-cell')) {
                    field.value = value;
                    accepted++;
                    return;
                }
                const checked = validateValue(value, currentMatrix);
                if (!checked.valid) {
                    field.classList.add('is-invalid');
                    rejected++;
                    return;
                }
                field.value = checked.value;
                field.dataset.origin = 'excel_paste';
                field.classList.remove('is-invalid');
                field.classList.toggle('is-valid-grade', checked.value !== '');
                accepted++;
            }));
            if (accepted) window.AppCore.notify('success', 'Bloque pegado', `${accepted} celdas válidas quedaron listas para guardar${rejected ? `; ${rejected} valores no pertenecen a la escala` : ''}.`);
            else localError('No se pegó el bloque', 'Revisa que los valores pertenezcan a la escala del nivel.');
        });

        saveButton.addEventListener('click', async () => {
            if (!currentMatrix || currentMatrix.read_only) return;
            const invalid = grid.querySelector('input.grade-cell.is-invalid');
            if (invalid) {
                invalid.focus();
                localError('Hay valores fuera de escala', currentMatrix.level.type === 'vigesimal' ? 'Usa valores entre 0 y 20.' : 'Usa AD, A, B o C para este nivel.');
                return;
            }
            const rows = [...grid.querySelectorAll('tbody tr[data-matricula]')];
            const payload = {
                periodo_id: currentMatrix.period.id,
                asignacion_docente_id: currentMatrix.assignment.id,
                calificaciones: rows.map((row) => ({
                    matricula_id: Number(row.dataset.matricula),
                    notas: [...row.querySelectorAll('input.grade-cell')].map((field) => {
                        const checked = validateValue(field.value, currentMatrix);
                        return {
                            criterio_id: Number(field.dataset.criterionId),
                            valor_literal: checked.literal,
                            valor_numerico: checked.numeric,
                            comentario_docente: null,
                            origen: field.dataset.origin || 'manual',
                        };
                    }),
                    conclusiones: [...row.querySelectorAll('textarea.conclusion-cell')].map((field) => ({
                        competencia_id: Number(field.dataset.competencyId),
                        conclusion_descriptiva: field.value.trim() || null,
                    })),
                })),
            };
            const idle = '<i class="fa-solid fa-cloud-arrow-up me-2"></i>Guardar calificaciones';
            saveButton.disabled = true;
            saveButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Guardando grilla…';
            try {
                const response = await window.AppCore.request(workspace.dataset.saveUrl, { method: 'PUT', body: payload });
                window.AppCore.notify('success', response.title, response.message);
                await loadMatrix();
            } catch (error) {
                if (error.status === 422 && error.payload?.errors) {
                    const firstError = Object.values(error.payload.errors).flat()[0];
                    localError('Revisa la grilla', firstError ?? error.message);
                } else localError('No se pudieron guardar las notas', error.message);
            } finally {
                saveButton.disabled = currentMatrix?.read_only ?? true;
                saveButton.innerHTML = idle;
            }
        });
    });
})();
