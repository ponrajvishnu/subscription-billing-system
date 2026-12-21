import '../css/app.css';
import axios from 'axios';

axios.defaults.withCredentials = true;

const root = document.body;
const dashboardUrl = root.dataset.dashboardUrl;
const loading = document.querySelector('#dashboard-loading');
const error = document.querySelector('#dashboard-error');
const errorMessage = document.querySelector('#dashboard-error-message');
const retry = document.querySelector('#dashboard-retry');
const content = document.querySelector('#dashboard-content');

const numberFormatter = new Intl.NumberFormat();
const moneyFormatter = new Intl.NumberFormat(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function text(value, fallback = '—') {
    return value === null || value === undefined || value === '' ? fallback : value;
}

function formatUnits(value) {
    return `${numberFormatter.format(Number(value || 0))} units`;
}

function formatMoney(value) {
    const number = Number(value || 0);
    return moneyFormatter.format(number);
}

function showError(message) {
    loading.hidden = true;
    content.hidden = true;
    errorMessage.textContent = message;
    error.hidden = false;
}

function renderSummary(data) {
    document.querySelector('#current-cycle-usage').textContent =
        formatUnits(data.current_cycle_usage);

    document.querySelector('#included-usage').textContent =
        formatUnits(data.total_included_usage_allowance);

    document.querySelector('#projected-overage').textContent =
        formatMoney(data.projected_overage_revenue);

    const activePlan = data.active_plan;
    document.querySelector('#active-plan').textContent =
        activePlan ? text(activePlan.name) : 'No active plan';
}

function renderTopCustomers(data) {
    const tbody = document.querySelector('#top-customers');
    const empty = document.querySelector('#top-customers-empty');
    const customers = Array.isArray(data.top_customers_this_month)
        ? data.top_customers_this_month
        : [];

    tbody.replaceChildren();
    empty.hidden = customers.length > 0;

    const allowance = Number(data.total_included_usage_allowance || 0);
    customers
        .slice()
        .sort((a, b) => Number(b.usage || 0) - Number(a.usage || 0))
        .forEach((customer, index) => {
            const usage = Number(customer.usage || 0);
            const percentage = allowance > 0 ? (usage / allowance) * 100 : null;

            const row = document.createElement('tr');
            row.innerHTML = `
                <td><span class="rank">${index + 1}</span></td>
                <td>${escapeHtml(text(customer.customer_name))}</td>
                <td>${numberFormatter.format(usage)}</td>
                <td>${percentage === null ? 'Not available' : `${percentage.toFixed(1)}%`}</td>
            `;
            tbody.appendChild(row);
        });
}

function renderChurn(data) {
    const container = document.querySelector('#churn-list');
    const empty = document.querySelector('#churn-empty');
    const customers = Array.isArray(data.churn_risk) ? data.churn_risk : [];

    container.replaceChildren();
    empty.hidden = customers.length > 0;

    customers.forEach((customer) => {
        const item = document.createElement('div');
        item.className = 'risk-item';
        item.innerHTML = `
            <div>
                <strong>${escapeHtml(text(customer.customer_name, `Customer #${customer.customer_id}`))}</strong>
                <span>${numberFormatter.format(customer.previous_usage || 0)} → ${numberFormatter.format(customer.current_usage || 0)}</span>
            </div>
            <span class="risk-badge">${Number(customer.drop_percentage || 0).toFixed(1)}% down</span>
        `;
        container.appendChild(item);
    });
}

function renderChart(data) {
    const chart = document.querySelector('#usage-chart');
    const points = Array.isArray(data.daily_usage_trend) ? data.daily_usage_trend : [];
    chart.replaceChildren();

    if (points.length === 0) {
        chart.innerHTML = '<p class="empty-state">No daily usage data is available.</p>';
        return;
    }

    const width = 760;
    const height = 280;
    const padding = {top: 20, right: 18, bottom: 42, left: 58};
    const values = points.map((point) => Number(point.usage || 0));
    const maxValue = Math.max(...values, 1);
    const plotWidth = width - padding.left - padding.right;
    const plotHeight = height - padding.top - padding.bottom;
    const step = points.length > 1 ? plotWidth / (points.length - 1) : plotWidth;

    const coordinates = points.map((point, index) => ({
        x: padding.left + (points.length > 1 ? index * step : plotWidth / 2),
        y: padding.top + plotHeight - (Number(point.usage || 0) / maxValue) * plotHeight,
        point,
    }));

    const polyline = coordinates
        .map((coordinate) => `${coordinate.x},${coordinate.y}`)
        .join(' ');

    const gridLines = [0, 0.25, 0.5, 0.75, 1].map((ratio) => {
        const y = padding.top + plotHeight - ratio * plotHeight;
        const label = Math.round(maxValue * ratio);
        return `
            <line x1="${padding.left}" y1="${y}" x2="${width - padding.right}" y2="${y}" class="chart-grid" />
            <text x="${padding.left - 10}" y="${y + 4}" text-anchor="end" class="chart-label">${numberFormatter.format(label)}</text>
        `;
    }).join('');

    const labels = coordinates
        .filter((_, index) => index === 0 || index === coordinates.length - 1 || index % 7 === 0)
        .map((coordinate) => `
            <text x="${coordinate.x}" y="${height - 15}" text-anchor="middle" class="chart-label">
                ${coordinate.point.date ? coordinate.point.date.slice(5) : ''}
            </text>
        `).join('');

    chart.innerHTML = `
        <svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Daily usage trend">
            ${gridLines}
            <polyline points="${polyline}" class="chart-line" />
            ${coordinates.map((coordinate) => `
                <circle cx="${coordinate.x}" cy="${coordinate.y}" r="3" class="chart-point">
                    <title>${coordinate.point.date}: ${numberFormatter.format(coordinate.point.usage || 0)} units</title>
                </circle>
            `).join('')}
            ${labels}
        </svg>
    `;
}

function statusItem(label, status) {
    const item = document.createElement('div');
    item.className = 'status-item';
    const statusValue = typeof status === 'object' ? text(status.status, 'Unknown') : text(status, 'Unknown');
    const detail = typeof status === 'object'
        ? Object.entries(status)
            .filter(([key]) => key !== 'status')
            .map(([key, value]) => `${key.replaceAll('_', ' ')}: ${text(value, 'Unavailable')}`)
            .join(' · ')
        : '';

    item.innerHTML = `
        <div>
            <strong>${escapeHtml(label)}</strong>
            <span>${escapeHtml(statusValue)}</span>
            ${detail ? `<small>${escapeHtml(detail)}</small>` : ''}
        </div>
        <span class="status-dot" title="Informational backend configuration status"></span>
    `;
    return item;
}

function renderSystemStatus(data) {
    const container = document.querySelector('#system-status');
    container.replaceChildren();
    const status = data.system_status || {};

    container.appendChild(statusItem('Plan/pricing cache', status.pricing_cache));
    container.appendChild(statusItem('Usage aggregation queue', status.aggregation_queue));
    container.appendChild(statusItem('Usage API rate limiting', status.usage_api_rate_limiting));
}

async function loadDashboard() {
    loading.hidden = false;
    error.hidden = true;
    content.hidden = true;

    try {
        const response = await axios.get(dashboardUrl, {
            headers: {'Accept': 'application/json'},
        });

        if (!response.data || response.data.success !== true) {
            throw new Error('The dashboard API returned an unexpected response.');
        }

        renderSummary(response.data.data || {});
        renderTopCustomers(response.data.data || {});
        renderChurn(response.data.data || {});
        renderChart(response.data.data || {});
        renderSystemStatus(response.data.data || {});

        loading.hidden = true;
        content.hidden = false;
    } catch (requestError) {
        const apiMessage = requestError.response?.data?.message;
        showError(apiMessage || requestError.message || 'Unable to load the dashboard.');
    }
}

retry.addEventListener('click', loadDashboard);
loadDashboard();
