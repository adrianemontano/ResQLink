(() => {
    const namespace = 'http://www.w3.org/2000/svg';
    const palette = ['--chart-1'];
    const statusColors = {
        reported: '--status-reported',
        received: '--status-received',
        dispatched: '--status-dispatched',
        completed: '--status-completed',
    };
    const severityColors = {
        low: '--severity-low',
        moderate: '--severity-moderate-bg',
        high: '--severity-high',
        critical: '--severity-critical',
    };

    function svgElement(name, attributes = {}, label = '') {
        const element = document.createElementNS(namespace, name);
        Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
        if (label) element.textContent = label;
        return element;
    }

    function chartText(parent, x, y, value, anchor = 'middle', className = '') {
        const text = svgElement('text', { x, y, 'text-anchor': anchor, class: className }, value);
        parent.appendChild(text);
        return text;
    }

    function makeSvg(plot, width, height, description) {
        const svg = svgElement('svg', {
            viewBox: `0 0 ${width} ${height}`,
            role: 'img',
            'aria-label': description,
            focusable: 'false',
        });
        svg.appendChild(svgElement('title', {}, description));
        plot.replaceChildren(svg);
        return svg;
    }

    function makeLegend(card, series, type, colorMode) {
        const list = card.querySelector('[data-chart-legend-list]');
        list.replaceChildren();
        list.hidden = false;
        const categoryLegend = type === 'donut' || colorMode === 'severity';
        list.classList.toggle('is-category-legend', categoryLegend);

        if (!categoryLegend) {
            series = [{ label: card.dataset.chartLegend, colorKey: '', value: 0 }];
        }

        series.forEach((item, index) => {
            const entry = document.createElement('li');
            const swatch = document.createElement('span');
            const label = document.createElement('span');
            const value = document.createElement('strong');
            const color = colorFor(item, index, type, colorMode);

            swatch.className = 'report-chart-swatch';
            swatch.style.backgroundColor = `var(${color})`;
            label.textContent = item.label;
            if (categoryLegend) value.textContent = `${item.value} (${formatPercent(item.value, series)}%)`;
            entry.append(swatch, label);
            if (categoryLegend) entry.append(value);
            list.appendChild(entry);
        });
    }

    function colorFor(item = {}, index = 0, type = '', colorMode = 'series') {
        const key = String(item.colorKey || item.label || '').toLowerCase();
        if (type === 'donut' && statusColors[key]) return statusColors[key];
        if (colorMode === 'severity' && severityColors[key]) return severityColors[key];
        if (colorMode === 'dispatch') return '--chart-2';
        return palette[index % palette.length];
    }

    function chartIsEmpty(series) {
        return !series.length || !series.some((item) => Number(item.value) > 0);
    }

    function scaleMaximum(series) {
        const maximum = Math.max(0, ...series.map((item) => Number(item.value)));
        return Math.max(4, Math.ceil(maximum / 4) * 4);
    }

    function formatPercent(value, series) {
        const total = series.reduce((sum, item) => sum + Number(item.value), 0);
        if (total === 0) return '0';
        return String(Math.round((Number(value) / total) * 1000) / 10);
    }

    function drawGrid(svg, left, top, right, bottom, maxValue, ticks = 4) {
        for (let index = 0; index <= ticks; index += 1) {
            const value = (maxValue * index) / ticks;
            const y = bottom - ((bottom - top) * index) / ticks;
            svg.appendChild(svgElement('line', {
                x1: left, y1: y, x2: right, y2: y, class: 'report-chart-gridline',
            }));
            chartText(svg, left - 8, y + 4, String(Math.round(value)), 'end', 'report-chart-axis-label');
        }
    }

    function drawLine(svg, series, width) {
        const height = 260;
        const left = 43;
        const right = width - 14;
        const top = 28;
        const bottom = height - 40;
        const maximum = scaleMaximum(series);
        const x = (index) => series.length === 1
            ? (left + right) / 2
            : left + ((right - left) * index) / (series.length - 1);
        const y = (value) => bottom - ((bottom - top) * value) / maximum;

        chartText(svg, left, 16, 'Incidents', 'start', 'report-chart-axis-title');
        drawGrid(svg, left, top, right, bottom, maximum);

        const path = series.map((item, index) => `${index ? 'L' : 'M'} ${x(index)} ${y(item.value)}`).join(' ');
        svg.appendChild(svgElement('path', { d: path, class: 'report-chart-line' }));
        series.forEach((item, index) => {
            const point = svgElement('circle', {
                cx: x(index), cy: y(item.value), r: 4, class: 'report-chart-point',
            });
            point.appendChild(svgElement('title', {}, `${item.detail || item.label}: ${item.value} incidents`));
            svg.appendChild(point);
        });

        const maxLabels = Math.max(2, Math.floor((right - left) / 76));
        const step = Math.max(1, Math.ceil((series.length - 1) / (maxLabels - 1)));
        series.forEach((item, index) => {
            if (index % step !== 0 && index !== series.length - 1) return;
            chartText(svg, x(index), bottom + 25, item.label, 'middle', 'report-chart-axis-label');
        });
    }

    function drawHorizontalBars(svg, series, width, unit, colorMode) {
        const rowHeight = 32;
        const top = 20;
        const leftLabel = Math.min(188, Math.max(96, width * 0.34));
        const left = leftLabel + 12;
        const right = width - 80;
        const plotWidth = Math.max(40, right - left);
        const bottom = top + series.length * rowHeight;
        const height = bottom + 40;
        const maximum = scaleMaximum(series);
        const ticks = 4;

        for (let index = 0; index <= ticks; index += 1) {
            const value = (maximum * index) / ticks;
            const x = left + (plotWidth * index) / ticks;
            svg.appendChild(svgElement('line', {
                x1: x, y1: top - 6, x2: x, y2: bottom, class: 'report-chart-gridline',
            }));
            chartText(svg, x, bottom + 17, String(Math.round(value)), 'middle', 'report-chart-axis-label');
        }

        chartText(svg, left, 12, unit, 'start', 'report-chart-axis-title');
        series.forEach((item, index) => {
            const y = top + index * rowHeight + 8;
            const barWidth = (plotWidth * item.value) / maximum;
            const color = colorFor(item, index, 'horizontal-bar', colorMode);
            const labelText = item.label.length > Math.floor(leftLabel / 7)
                ? `${item.label.slice(0, Math.max(4, Math.floor(leftLabel / 7) - 1))}…`
                : item.label;
            const label = chartText(svg, leftLabel, y + 11, labelText, 'end', 'report-chart-category-label');
            label.appendChild(svgElement('title', {}, item.label));
            svg.appendChild(svgElement('rect', {
                x: left, y, width: Math.max(0, barWidth), height: 18, rx: 3,
                fill: `var(${color})`, class: 'report-chart-bar',
            }));
            const valueLabel = `${item.value} (${formatPercent(item.value, series)}%)`;
            const labelX = Math.min(right + 6, left + barWidth + 5);
            const valueText = chartText(svg, labelX, y + 13, valueLabel, 'start', 'report-chart-value-label');
            valueText.appendChild(svgElement('title', {}, `${item.value} ${unit} (${formatPercent(item.value, series)}%)`));
        });
        return height;
    }

    function drawVerticalBars(svg, series, width, unit, colorMode) {
        const height = 310;
        const left = 42;
        const right = width - 12;
        const top = 28;
        const bottom = 208;
        const maximum = scaleMaximum(series);
        const slot = (right - left) / series.length;

        chartText(svg, left, 16, unit, 'start', 'report-chart-axis-title');
        drawGrid(svg, left, top, right, bottom, maximum);
        series.forEach((item, index) => {
            const center = left + slot * (index + 0.5);
            const barHeight = ((bottom - top) * item.value) / maximum;
            const barWidth = Math.min(42, slot * 0.58);
            const color = colorFor(item, index, 'bar', colorMode);
            const bar = svgElement('rect', {
                x: center - barWidth / 2, y: bottom - barHeight,
                width: barWidth, height: barHeight, rx: 3, fill: `var(${color})`,
                class: 'report-chart-bar',
            });
            bar.appendChild(svgElement('title', {}, `${item.label}: ${item.value} ${unit} (${formatPercent(item.value, series)}%)`));
            svg.appendChild(bar);
            const percent = `${formatPercent(item.value, series)}%`;
            const dataLabel = slot >= 76 ? `${item.value} (${percent})` : percent;
            chartText(svg, center, Math.max(top - 2, bottom - barHeight - 7), dataLabel, 'middle', 'report-chart-value-label');

            const label = item.label.length > 18 ? `${item.label.slice(0, 17)}…` : item.label;
            const category = chartText(svg, center + 3, bottom + 20, label, 'end', 'report-chart-category-label');
            category.setAttribute('transform', `rotate(-38 ${center + 3} ${bottom + 20})`);
            category.appendChild(svgElement('title', {}, item.label));
        });
    }

    function drawDonut(svg, series) {
        const centerX = 120;
        const centerY = 116;
        const radius = 72;
        const circumference = 2 * Math.PI * radius;
        const total = series.reduce((sum, item) => sum + Number(item.value), 0);
        let offset = 0;

        series.forEach((item, index) => {
            const segment = (Number(item.value) / total) * circumference;
            const circle = svgElement('circle', {
                cx: centerX, cy: centerY, r: radius,
                'stroke-dasharray': `${segment} ${circumference - segment}`,
                'stroke-dashoffset': -offset,
                stroke: `var(${colorFor(item, index, 'donut')})`,
                transform: `rotate(-90 ${centerX} ${centerY})`,
                class: 'report-chart-donut-segment',
            });
            circle.appendChild(svgElement('title', {}, `${item.label}: ${item.value} incidents`));
            svg.appendChild(circle);
            offset += segment;
        });

        chartText(svg, centerX, centerY - 2, String(total), 'middle', 'report-chart-donut-total');
        chartText(svg, centerX, centerY + 19, 'Incidents', 'middle', 'report-chart-axis-label');
    }

    function render(card) {
        const plot = card.querySelector('[data-chart-plot]');
        const emptyState = card.querySelector('[data-chart-empty]');
        const legend = card.querySelector('[data-chart-legend-list]');
        const type = card.dataset.chartType;
        const colorMode = card.dataset.chartColorMode || 'series';
        let series;
        try {
            series = JSON.parse(card.dataset.chartSeries);
        } catch (error) {
            series = [];
        }
        series = Array.isArray(series) ? series : [];

        const isEmpty = chartIsEmpty(series);
        plot.hidden = isEmpty;
        emptyState.hidden = !isEmpty;
        legend.hidden = isEmpty;
        if (isEmpty) return;

        makeLegend(card, series, type, colorMode);
        const width = Math.max(280, Math.floor(plot.getBoundingClientRect().width));
        if (type === 'donut') {
            const svg = makeSvg(plot, 240, 232, `${card.querySelector('.chart-title').textContent}: ${card.dataset.chartUnit}`);
            svg.appendChild(svgElement('circle', { cx: 120, cy: 116, r: 72, class: 'report-chart-donut-track' }));
            drawDonut(svg, series);
            return;
        }

        if (type === 'horizontal-bar') {
            const height = 20 + series.length * 32 + 40;
            const svg = makeSvg(plot, width, height, `${card.querySelector('.chart-title').textContent}: ${card.dataset.chartLegend}`);
            drawHorizontalBars(svg, series, width, card.dataset.chartUnit, colorMode);
            return;
        }

        const svg = makeSvg(plot, width, type === 'line' ? 260 : 310, `${card.querySelector('.chart-title').textContent}: ${card.dataset.chartLegend}`);
        if (type === 'line') drawLine(svg, series, width);
        else drawVerticalBars(svg, series, width, card.dataset.chartUnit, colorMode);
    }

    const cards = Array.from(document.querySelectorAll('[data-chart-card]'));
    cards.forEach((card) => {
        render(card);
        if ('ResizeObserver' in window) {
            new ResizeObserver(() => render(card)).observe(card.querySelector('[data-chart-plot]'));
        }
    });
})();
