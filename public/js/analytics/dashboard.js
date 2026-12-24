(() => {
    'use strict';

    const page = document.querySelector('[data-analytics-page]');
    if (!page) return;

    const form = page.querySelector('[data-analytics-filters]');
    const status = page.querySelector('[data-analytics-status] span:last-child');
    const applyButton = page.querySelector('[data-analytics-apply]');
    const exportButton = page.querySelector('[data-analytics-export]');
    const siteSelect = page.querySelector('[data-filter-site]');
    const yearSelect = page.querySelector('[data-filter-year]');
    const periodSelect = page.querySelector('[data-filter-period]');
    const levelSelect = page.querySelector('[data-filter-level]');
    const charts = new Map();
    let latestData = null;
    let loading = false;

    const notify = (kind, title, message) => window.AppCore?.notify(kind, title, message);
    const numeric = (value) => {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : 0;
    };
    const currency = (value) => new Intl.NumberFormat('es-PE', {
        style: 'currency', currency: 'PEN', minimumFractionDigits: 2, maximumFractionDigits: 2,
    }).format(numeric(value));
    const percent = (value) => `${numeric(value).toLocaleString('es-PE', { maximumFractionDigits: 1 })}%`;
    const rootStyle = () => window.getComputedStyle(document.documentElement);
    const themeColors = () => {
        const tokens = window.AppCore?.getThemeTokens?.();
        const style = rootStyle();
        const rgb = style.getPropertyValue('--app-accent-rgb').trim() || '11, 93, 96';
        return {
            accent: tokens?.accent || style.getPropertyValue('--app-accent').trim() || '#0b5d60',
            accentRgb: rgb,
            ink: tokens?.text || style.getPropertyValue('--bs-body-color').trim() || '#172b2e',
            muted: tokens?.textMuted || style.getPropertyValue('--muted').trim() || '#51666a',
            grid: tokens?.border || style.getPropertyValue('--bs-border-color').trim() || '#d9e3e4',
            surface: tokens?.background || style.getPropertyValue('--bs-body-bg').trim() || '#f3f7f7',
        };
    };

    const queryString = () => new URLSearchParams(new FormData(form)).toString();
    const endpoint = (base) => `${base}${base.includes('?') ? '&' : '?'}${queryString()}`;
    const setStatus = (message, state = 'ready') => {
        const wrapper = page.querySelector('[data-analytics-status]');
        wrapper.dataset.state = state;
        status.textContent = message;
    };
    const setLoading = (value) => {
        loading = value;
        applyButton.disabled = value;
        applyButton.innerHTML = value
            ? '<i class="fa-solid fa-spinner fa-spin me-2" aria-hidden="true"></i>Actualizando'
            : '<i class="fa-solid fa-arrow-right me-2" aria-hidden="true"></i>Actualizar';
        form.setAttribute('aria-busy', String(value));
    };

    const updateFilterOptions = () => {
        const yearId = yearSelect.value;
        [...periodSelect.options].forEach((option) => {
            if (!option.value) return;
            option.hidden = option.dataset.yearId !== yearId;
        });
        if (periodSelect.selectedOptions[0]?.hidden) periodSelect.value = '';

        const siteId = siteSelect.value;
        [...levelSelect.options].forEach((option) => {
            if (!option.value) return;
            option.hidden = siteId !== '' && option.dataset.siteId !== siteId;
        });
        if (levelSelect.selectedOptions[0]?.hidden) levelSelect.value = '';
    };

    const clearChart = (key) => {
        const chart = charts.get(key);
        if (chart) {
            chart.destroy();
            charts.delete(key);
        }
    };

    const toggleEmpty = (key, empty) => {
        const wrapper = page.querySelector(`[data-chart-wrap="${key}"]`);
        const canvas = wrapper?.querySelector('canvas');
        const emptyState = page.querySelector(`[data-empty="${key}"]`);
        if (canvas) canvas.hidden = empty;
        if (emptyState) emptyState.hidden = !empty;
        if (empty) clearChart(key);
    };

    const hasValues = (values) => Array.isArray(values) && values.some((value) => numeric(value) !== 0);
    const buildChart = (key, canvasId, type, data, options = {}) => {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !window.Chart || !data.labels.length || !data.datasets.some((set) => hasValues(set.data))) {
            toggleEmpty(key, true);
            return;
        }

        toggleEmpty(key, false);
        clearChart(key);
        const colors = themeColors();
        const defaults = {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 420 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: document.documentElement.dataset.mode === 'dark' ? colors.surface : colors.ink,
                    titleColor: '#fff', bodyColor: '#fff', padding: 11, cornerRadius: 8,
                },
            },
            scales: type === 'doughnut' ? {} : {
                x: { grid: { display: false }, ticks: { color: colors.muted, font: { family: 'Manrope', size: 10 } } },
                y: { beginAtZero: true, grid: { color: colors.grid }, ticks: { color: colors.muted, font: { family: 'Manrope', size: 10 }, precision: 0 } },
            },
        };
        const scales = { ...defaults.scales };
        Object.entries(options.scales ?? {}).forEach(([axis, axisOptions]) => {
            const base = scales[axis] ?? {};
            scales[axis] = {
                ...base,
                ...axisOptions,
                grid: { ...(base.grid ?? {}), ...(axisOptions.grid ?? {}) },
                ticks: { ...(base.ticks ?? {}), ...(axisOptions.ticks ?? {}) },
            };
        });
        const chart = new window.Chart(canvas, {
            type,
            data,
            options: { ...defaults, ...options, plugins: { ...defaults.plugins, ...(options.plugins ?? {}) }, scales },
        });
        charts.set(key, chart);
    };

    const paintLegend = (selector, labels, colors) => {
        const target = page.querySelector(selector);
        target.replaceChildren();
        labels.forEach((label, index) => {
            const item = document.createElement('span');
            const swatch = document.createElement('i');
            const text = document.createElement('span');
            swatch.style.setProperty('--legend-color', colors[index]);
            text.textContent = label;
            item.className = 'analytics-legend-item';
            swatch.className = 'analytics-legend-swatch';
            item.append(swatch, text);
            target.append(item);
        });
    };

    const fillTable = (key, rows, columns, emptyState) => {
        const body = page.querySelector(`[data-table="${key}"]`);
        const empty = page.querySelector(`[data-empty="${key}"]`);
        body.replaceChildren();
        if (!rows.length) {
            empty.hidden = false;
            body.closest('table').hidden = true;
            return;
        }

        empty.hidden = true;
        body.closest('table').hidden = false;
        rows.forEach((row) => {
            const tr = document.createElement('tr');
            columns.forEach((column) => {
                const td = document.createElement('td');
                const value = column.value(row);
                td.textContent = value === null || value === undefined ? '—' : String(value);
                if (column.className) td.className = column.className;
                if (column.emphasis) td.classList.add('analytics-cell-emphasis');
                tr.append(td);
            });
            body.append(tr);
        });
    };

    const renderAcademic = (data) => {
        const colors = themeColors();
        const distribution = data.distribution ?? [];
        const labels = distribution.map((item) => item.label);
        const values = distribution.map((item) => numeric(item.count));
        const palette = [colors.accent, '#198754', '#e1a32b', '#dc5b50', '#94a3b8'];
        buildChart('academic-distribution', 'academicDistributionChart', 'doughnut', {
            labels, datasets: [{ data: values, backgroundColor: palette, borderColor: colors.surface, borderWidth: 4, hoverOffset: 5 }],
        }, { cutout: '72%', plugins: { tooltip: { callbacks: { label: (context) => ` ${context.label}: ${context.raw}` } } } });
        paintLegend('[data-legend="academic"]', labels, palette);

        const evolution = data.evolution ?? [];
        buildChart('academic-evolution', 'academicEvolutionChart', 'line', {
            labels: evolution.map((item) => item.period),
            datasets: [{
                label: 'En inicio / menor a 11',
                data: evolution.map((item) => numeric(item.critical_rate)),
                borderColor: '#d65d52', backgroundColor: 'rgba(214, 93, 82, .12)', fill: true, tension: .34,
                pointRadius: 4, pointHoverRadius: 6, pointBackgroundColor: '#d65d52', borderWidth: 2.5,
            }],
        }, { scales: { y: { max: 100, ticks: { callback: (value) => `${value}%` } } } });
        fillTable('critical-areas', data.critical_areas ?? [], [
            { value: (row) => `${row.level} · ${row.area}` },
            { value: (row) => percent(row.critical_rate), className: 'analytics-cell-rate' },
            { value: (row) => `${row.critical} / ${row.total}` },
        ]);
        page.querySelector('[data-count="critical-areas"]').textContent = `${(data.critical_areas ?? []).length} áreas`;
        page.querySelector('[data-kpi="academic-results"]').textContent = numeric(data.results_count).toLocaleString('es-PE');
    };

    const renderAttendance = (data) => {
        const summary = data.summary ?? {};
        const monthly = data.monthly ?? [];
        const colors = themeColors();
        buildChart('attendance-monthly', 'attendanceMonthlyChart', 'bar', {
            labels: monthly.map((item) => item.month),
            datasets: [
                { label: 'Presentes', data: monthly.map((item) => numeric(item.present)), backgroundColor: colors.accent, borderRadius: 5 },
                { label: 'Tardanzas', data: monthly.map((item) => numeric(item.late)), backgroundColor: '#e1a32b', borderRadius: 5 },
                { label: 'Faltas injustificadas', data: monthly.map((item) => numeric(item.unjustified_absence)), backgroundColor: '#dc5b50', borderRadius: 5 },
            ],
        }, { scales: { x: { stacked: true }, y: { stacked: true } } });
        paintLegend('[data-legend="attendance"]', ['Presentes', 'Tardanzas', 'Faltas injustificadas'], [colors.accent, '#e1a32b', '#dc5b50']);
        const sections = data.sections ?? [];
        fillTable('attendance-sections', sections, [
            { value: (row) => `${row.level} · ${row.grade}` },
            { value: (row) => row.section },
            { value: (row) => `${row.unjustified_absences} / ${row.total}` },
            { value: (row) => percent(row.absence_rate), className: 'analytics-cell-rate' },
        ]);
        page.querySelector('[data-kpi="attendance-rate"]').textContent = percent(summary.present_rate);
    };

    const renderFinance = (data) => {
        const summary = data.summary ?? {};
        const colors = themeColors();
        ['projected', 'overdue', 'expenses', 'net'].forEach((key) => {
            page.querySelector(`[data-finance="${key}"]`).textContent = currency(summary[key]);
        });
        buildChart('finance-summary', 'financeSummaryChart', 'bar', {
            labels: ['Proyectado', 'Recaudado', 'Vencido'],
            datasets: [{
                data: [numeric(summary.projected), numeric(summary.collected), numeric(summary.overdue)],
                backgroundColor: [colors.accent, '#198754', '#dc5b50'], borderRadius: 6, maxBarThickness: 54,
            }],
        }, { plugins: { tooltip: { callbacks: { label: (context) => ` ${currency(context.raw)}` } } }, scales: { y: { ticks: { callback: (value) => currency(value) } } } });
        const aging = data.aging ?? [];
        buildChart('finance-aging', 'financeAgingChart', 'bar', {
            labels: aging.map((item) => item.bucket),
            datasets: [{ data: aging.map((item) => numeric(item.amount)), backgroundColor: ['#a6b4fa', colors.accent, '#e1a32b', '#dc5b50'], borderRadius: 6, maxBarThickness: 38 }],
        }, { indexAxis: 'y', plugins: { tooltip: { callbacks: { label: (context) => ` ${currency(context.raw)}` } } }, scales: { x: { ticks: { callback: (value) => currency(value) } }, y: { grid: { display: false } } } });
        const levels = data.by_level ?? [];
        fillTable('finance-levels', levels, [
            { value: (row) => `${row.level} · ${row.grade}` },
            { value: (row) => `${row.overdue} / ${row.issued}` },
            { value: (row) => currency(row.balance) },
            { value: (row) => percent(row.delinquency_rate), className: 'analytics-cell-rate' },
        ]);
        page.querySelector('[data-count="finance-levels"]').textContent = `${levels.length} grados`;
        page.querySelector('[data-kpi="collected"]').textContent = currency(summary.collected);
    };

    const renderCommitment = (data) => {
        const occupancy = data.occupancy ?? [];
        fillTable('occupancy', occupancy, [
            { value: (row) => `${row.level} · ${row.grade}` },
            { value: (row) => row.section },
            { value: (row) => row.occupied },
            { value: (row) => row.vacancies, className: 'analytics-cell-rate' },
            { value: (row) => row.capacity },
        ]);
        page.querySelector('[data-count="occupancy"]').textContent = `${occupancy.length} secciones`;
        const vacancies = occupancy.reduce((total, row) => total + numeric(row.vacancies), 0);
        page.querySelector('[data-kpi="vacancies"]').textContent = vacancies.toLocaleString('es-PE');

        const signatures = data.agenda_signatures ?? {};
        page.querySelector('[data-signatures-rate]').textContent = percent(signatures.rate);
        page.querySelector('[data-signatures-signed]').textContent = numeric(signatures.signed).toLocaleString('es-PE');
        page.querySelector('[data-signatures-pending]').textContent = numeric(signatures.pending).toLocaleString('es-PE');
        const progress = page.querySelector('[data-signatures-progress]');
        const rate = Math.min(100, Math.max(0, numeric(signatures.rate)));
        progress.setAttribute('aria-valuenow', String(rate));
        page.querySelector('[data-signatures-progress-bar]').style.width = `${rate}%`;

        const risk = data.risk ?? {};
        page.querySelector('[data-risk-enabled]').hidden = !risk.available;
        page.querySelector('[data-risk-upgrade]').hidden = !!risk.available;
        if (risk.available) {
            page.querySelector('[data-risk-total]').textContent = numeric(risk.total).toLocaleString('es-PE');
            const chips = page.querySelector('[data-risk-chips]');
            chips.replaceChildren();
            (risk.severities ?? []).forEach((item) => {
                const chip = document.createElement('span');
                chip.className = `analytics-risk-chip analytics-risk-${item.severity}`;
                chip.textContent = `${item.severity.charAt(0).toUpperCase()}${item.severity.slice(1)} · ${numeric(item.count)}`;
                chips.append(chip);
            });
        }
    };

    const render = (payload) => {
        latestData = payload;
        renderAcademic(payload.academic ?? {});
        renderAttendance(payload.attendance ?? {});
        renderFinance(payload.finance ?? {});
        renderCommitment(payload.commitment ?? {});
        page.querySelector('[data-kpi-note="academic"]').textContent = `${payload.filters.anio} · ${payload.filters.periodo_id ? 'período seleccionado' : 'año escolar'}`;
        page.querySelector('[data-kpi-note="attendance"]').textContent = `${payload.attendance?.summary?.unjustified_absence ?? 0} faltas injustificadas`;
        page.querySelector('[data-kpi-note="finance"]').textContent = `${payload.finance?.summary?.overdue_count ?? 0} cuotas vencidas`;
        page.querySelector('[data-kpi-note="capacity"]').textContent = `${(payload.commitment?.occupancy ?? []).length} secciones en el filtro`;
        page.querySelector('[data-analytics-updated]').textContent = `Actualizado ${new Intl.DateTimeFormat('es-PE', { hour: '2-digit', minute: '2-digit' }).format(new Date())}`;
        setStatus(`Vista de ${payload.filters.anio}${payload.filters.periodo_id ? ` · ${payload.filters.periodo_id}` : ''} actualizada`, 'ready');
    };

    const load = async () => {
        if (loading) return;
        updateFilterOptions();
        setLoading(true);
        setStatus('Consultando agregados institucionales…', 'loading');
        try {
            const response = await window.AppCore.request(endpoint(page.dataset.dataUrl));
            render(response.data);
        } catch (error) {
            setStatus(error.message || 'No fue posible consultar la analítica.', 'error');
            notify('error', 'No se pudo actualizar la analítica', error.message || 'Inténtalo nuevamente.');
        } finally {
            setLoading(false);
        }
    };

    const downloadCsv = async (event) => {
        event.preventDefault();
        if (loading) return;
        exportButton.setAttribute('aria-disabled', 'true');
        exportButton.classList.add('is-processing');
        try {
            const response = await fetch(endpoint(page.dataset.exportUrl), {
                headers: { Accept: 'text/csv' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                const detail = await response.json().catch(() => ({}));
                throw new Error(detail.message || 'No se pudo generar el archivo CSV.');
            }
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            const download = document.createElement('a');
            download.href = url;
            download.download = `aulacore-analitica-${latestData?.filters?.anio ?? yearSelect.value}.csv`;
            document.body.append(download);
            download.click();
            download.remove();
            URL.revokeObjectURL(url);
            notify('success', 'Archivo listo', 'Se descargó la analítica con los filtros seleccionados.');
        } catch (error) {
            notify('error', 'No se pudo exportar', error.message || 'Revisa tu conexión e inténtalo nuevamente.');
        } finally {
            exportButton.removeAttribute('aria-disabled');
            exportButton.classList.remove('is-processing');
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        load();
    });
    yearSelect.addEventListener('change', updateFilterOptions);
    siteSelect.addEventListener('change', updateFilterOptions);
    exportButton.addEventListener('click', downloadCsv);

    const themeObserver = new MutationObserver((mutations) => {
        if (mutations.some((mutation) => ['data-mode', 'data-bs-theme', 'data-palette'].includes(mutation.attributeName)) && latestData) {
            render(latestData);
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-mode', 'data-bs-theme', 'data-palette'] });

    updateFilterOptions();
    load();
})();
