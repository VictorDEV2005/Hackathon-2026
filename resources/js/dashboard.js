document.addEventListener('DOMContentLoaded', () => {
    const stage = document.getElementById('consumptionChartStage');
    if (!stage) {
        return;
    }

    const trends = JSON.parse(stage.dataset.trends || '{}');
    let currentGranularity = stage.dataset.initialGranularity || 'daily';

    const buttons = document.querySelectorAll('.hm-seg-btn');
    const hiddenGranularity = document.getElementById('hiddenGranularity');
    const compareSelect = document.getElementById('comparePeriodSelect');
    const hiddenCompare = document.getElementById('hiddenComparePeriod');
    const filterForm = document.getElementById('dashboardFilterForm');
    const compareLegend = document.getElementById('compareLegendItem');

    function renderChart(granularity) {
        const series = trends[granularity] || [];
        if (series.length === 0) {
            stage.innerHTML = '<p class="hm-empty-state">Sin datos disponibles para esta tendencia.</p>';
            return;
        }

        const showCompare = granularity !== 'monthly';
        if (compareLegend) {
            compareLegend.style.display = showCompare ? 'inline-flex' : 'none';
        }

        const maxVal = Math.max(
            1,
            ...series.map((item) => Math.max(Number(item.current || 0), showCompare ? Number(item.previous || 0) : 0))
        );

        const barsHtml = series
            .map((item) => {
                const currentHeight = Math.round((Number(item.current || 0) / maxVal) * 100);
                const previousHeight = Math.round((Number(item.previous || 0) / maxVal) * 100);
                const label = granularity === 'daily' ? item.label.replace('Día ', '') : item.label;

                return `
                    <div class="hm-bar-group" title="${item.label}: ${item.current} m³${showCompare ? ' | Anterior: ' + item.previous + ' m³' : ''}">
                        <div class="hm-bar-pair">
                            <div class="hm-bar is-current" style="height: ${currentHeight}%"></div>
                            ${showCompare ? `<div class="hm-bar is-previous" style="height: ${previousHeight}%"></div>` : ''}
                        </div>
                        <span class="hm-bar-label">${label}</span>
                    </div>
                `;
            })
            .join('');

        stage.innerHTML = `<div class="hm-bars-wrapper">${barsHtml}</div>`;
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentGranularity = btn.dataset.granularity;
            buttons.forEach((b) => b.classList.remove('is-active'));
            btn.classList.add('is-active');

            if (hiddenGranularity) {
                hiddenGranularity.value = currentGranularity;
            }

            renderChart(currentGranularity);
        });
    });

    if (compareSelect && hiddenCompare && filterForm) {
        compareSelect.addEventListener('change', () => {
            hiddenCompare.value = compareSelect.value;
            filterForm.submit();
        });
    }

    renderChart(currentGranularity);
});