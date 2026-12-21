<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Merchant Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/dashboard.js'])
</head>
<body
    data-dashboard-url="{{ url('/api/merchants/' . $merchantId . '/dashboard') }}"
>
    <div class="app-frame">
        <aside class="sidebar" aria-label="Dashboard navigation">
            <div class="brand-mark">S</div>
            <nav>
                <a class="nav-item active" href="#" aria-current="page">Dashboard</a>
            </nav>
        </aside>
        <main class="dashboard-shell">
            <header class="dashboard-header">
                <div>
                    <p class="eyebrow">Merchant overview</p>
                    <h1>Dashboard</h1>
                </div>
                <div class="header-context">
                    <span>Merchant</span>
                    <strong>#{{ $merchantId }}</strong>
                </div>
            </header>

        <div id="dashboard-loading" class="loading-state" role="status">
            <span class="loading-label">Loading dashboard…</span>
            <div class="summary-grid skeleton-grid" aria-hidden="true">
                <div class="skeleton-card"></div>
                <div class="skeleton-card"></div>
                <div class="skeleton-card"></div>
                <div class="skeleton-card"></div>
            </div>
        </div>
        <div id="dashboard-error" class="error-state" role="alert" hidden>
            <p id="dashboard-error-message"></p>
            <button id="dashboard-retry" class="retry-button" type="button">Try again</button>
        </div>

        <div id="dashboard-content" hidden>
            <section class="summary-grid" aria-label="Dashboard summary">
                <article class="summary-card">
                    <span>Current cycle usage</span>
                    <strong id="current-cycle-usage">—</strong>
                </article>
                <article class="summary-card">
                    <span>Included usage allowance</span>
                    <strong id="included-usage">—</strong>
                </article>
                <article class="summary-card">
                    <span>Projected overage revenue</span>
                    <strong id="projected-overage">—</strong>
                </article>
                <article class="summary-card">
                    <span>Active plan</span>
                    <strong id="active-plan">—</strong>
                </article>
            </section>

            <section class="dashboard-grid">
                <article class="panel panel-wide">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">Customer usage</p>
                            <h2>Top 5 customers this month</h2>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Customer</th>
                                <th>Usage</th>
                                <th>% of active-plan allowance</th>
                            </tr>
                            </thead>
                            <tbody id="top-customers"></tbody>
                        </table>
                    </div>
                    <p id="top-customers-empty" class="empty-state" hidden>No usage records for this month.</p>
                </article>

                <article class="panel">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">Churn risk</p>
                            <h2>Usage dropped more than 50%</h2>
                        </div>
                    </div>
                    <div id="churn-list" class="risk-list"></div>
                    <p id="churn-empty" class="empty-state" hidden>No customers meet the churn-risk threshold.</p>
                </article>

                <article class="panel panel-wide">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">Last 30 calendar days</p>
                            <h2>Daily usage trend</h2>
                        </div>
                    </div>
                    <div id="usage-chart" class="chart" aria-label="Daily usage chart"></div>
                </article>

                <article class="panel">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">Informational</p>
                            <h2>System status</h2>
                        </div>
                    </div>
                    <div id="system-status" class="status-list"></div>
                    <p class="status-note">Backend configuration status, not a verified infrastructure health check.</p>
                </article>
            </section>
            </div>
        </main>
    </div>
</body>
</html>
