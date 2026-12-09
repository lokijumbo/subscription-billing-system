<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Merchant Dashboard</title>
<style>
    :root {
        --navy: #0f172a;
        --blue: #2563eb;
        --green: #16a34a;
        --orange: #ea580c;
        --red-bg: #fef2f2;
        --red-border: #fecaca;
        --red-text: #b91c1c;
        --blue-bg: #eff6ff;
        --blue-border: #bfdbfe;
        --border: #e2e8f0;
        --bg: #f8fafc;
        --text: #0f172a;
        --muted: #64748b;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        background: var(--bg);
        color: var(--text);
    }
    header.topbar {
        background: var(--navy);
        color: white;
        padding: 16px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    header.topbar h1 { font-size: 18px; margin: 0; font-weight: 600; }
    header.topbar .sub { font-size: 12px; color: #94a3b8; }
    .container { max-width: 1100px; margin: 0 auto; padding: 24px; }

    .auth-bar {
        background: white;
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 20px;
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }
    .auth-bar input {
        flex: 1;
        min-width: 240px;
        padding: 8px 10px;
        border: 1px solid var(--border);
        border-radius: 6px;
        font-size: 13px;
    }
    .auth-bar input.small { flex: 0 0 90px; min-width: 70px; }
    button {
        background: var(--blue);
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 13px;
        cursor: pointer;
        font-weight: 500;
    }
    button:hover { opacity: 0.9; }
    button.secondary { background: var(--muted); }

    .stat-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 20px;
    }
    .stat-card {
        background: white;
        border: 1px solid var(--border);
        border-left: 4px solid var(--blue);
        border-radius: 8px;
        padding: 16px;
    }
    .stat-card.orange { border-left-color: var(--orange); }
    .stat-card.green { border-left-color: var(--green); }
    .stat-card .label { font-size: 12px; color: var(--muted); margin-bottom: 6px; }
    .stat-card .value { font-size: 22px; font-weight: 700; }

    .panel-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 16px;
    }
    .panel {
        background: white;
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 16px;
    }
    .panel h3 { margin: 0 0 12px; font-size: 14px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th { text-align: left; color: var(--muted); font-weight: 500; padding: 6px 4px; border-bottom: 1px solid var(--border); }
    td { padding: 8px 4px; border-bottom: 1px solid #f1f5f9; }

    .churn-panel { background: var(--red-bg); border-color: var(--red-border); }
    .churn-panel h3 { color: var(--red-text); }
    .churn-item { font-size: 13px; padding: 6px 0; border-bottom: 1px solid var(--red-border); }
    .churn-item:last-child { border-bottom: none; }
    .empty-note { color: var(--muted); font-size: 13px; font-style: italic; }

    .usage-form { margin-top: 20px; }
    .usage-form input { padding: 8px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px; margin-right: 8px; }
    .status-msg { font-size: 12px; margin-top: 8px; }
    .status-msg.ok { color: var(--green); }
    .status-msg.err { color: var(--red-text); }

    .loading, .error-box { text-align: center; padding: 40px; color: var(--muted); }
    .error-box { color: var(--red-text); }
</style>
</head>
<body>

<header class="topbar">
    <div>
        <h1 id="merchant-name">Merchant Dashboard</h1>
        <div class="sub">Subscription Billing & Usage Metering</div>
    </div>
    <div class="sub" id="cycle-label"></div>
</header>

<div class="container">

    <div class="auth-bar">
        <input type="number" id="merchant-id-input" class="small" placeholder="Merchant ID" value="1">
        <input type="text" id="token-input" placeholder="Bearer token (Sanctum API token)">
        <button onclick="loadDashboard()">Load Dashboard</button>
    </div>

    <div id="content">
        <div class="loading">Enter a merchant ID and token above, then click "Load Dashboard".</div>
    </div>

    <div class="panel usage-form">
        <h3>Record Usage Event (demo)</h3>
        <input type="text" id="idempotency-key" placeholder="idempotency key">
        <input type="number" id="units" placeholder="units" style="width:100px">
        <button onclick="submitUsage()">Submit</button>
        <div id="usage-status" class="status-msg"></div>
        <div class="empty-note" style="margin-top:8px;">Note: uses a <em>customer</em> token, not the merchant-owner token above — customers and merchant owners are different Sanctum tokens.</div>
    </div>

</div>

<script>
const API_BASE = '/api';

function getToken() {
    return document.getElementById('token-input').value.trim();
}

async function loadDashboard() {
    const merchantId = document.getElementById('merchant-id-input').value;
    const token = getToken();
    const content = document.getElementById('content');

    if (!token) {
        content.innerHTML = '<div class="error-box">Please enter a Bearer token.</div>';
        return;
    }

    content.innerHTML = '<div class="loading">Loading dashboard...</div>';

    try {
        const res = await fetch(`${API_BASE}/merchants/${merchantId}/dashboard`, {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json',
            }
        });

        if (!res.ok) {
            const body = await res.json().catch(() => ({}));
            content.innerHTML = `<div class="error-box">HTTP ${res.status}: ${body.message || 'Access denied or merchant not found.'}</div>`;
            return;
        }

        const data = await res.json();
        render(data);
    } catch (e) {
        content.innerHTML = `<div class="error-box">Request failed: ${e.message}</div>`;
    }
}

function render(data) {
    const plan = data.active_plan_summary;
    const usage = data.current_cycle_usage;
    const pct = usage.allowance > 0 ? Math.round((usage.used / usage.allowance) * 100) : 0;

    document.getElementById('merchant-name').textContent =
        plan ? `Merchant Dashboard — ${plan.name} plan` : 'Merchant Dashboard';
    document.getElementById('cycle-label').textContent =
        plan ? `${plan.billing_cycle} · ₹${plan.base_price}` : '';

    const topRows = data.top_customers.length
        ? data.top_customers.map(c => `
            <tr>
                <td>${escapeHtml(c.customer_name)}</td>
                <td>${c.usage.toLocaleString()}</td>
                <td>${c.percent_of_allowance !== null ? c.percent_of_allowance + '%' : '—'}</td>
            </tr>
        `).join('')
        : `<tr><td colspan="3" class="empty-note">No usage recorded this cycle yet.</td></tr>`;

    const churnHtml = data.churn_risk_customers.length
        ? data.churn_risk_customers.map(c => `
            <div class="churn-item">${escapeHtml(c.customer_name)} — ${c.drop_percent}% drop</div>
        `).join('')
        : `<div class="empty-note">No churn-risk customers detected.</div>`;

    document.getElementById('content').innerHTML = `
        <div class="stat-grid">
            <div class="stat-card">
                <div class="label">Current Cycle Usage</div>
                <div class="value">${usage.used.toLocaleString()} / ${usage.allowance.toLocaleString()}</div>
                <div class="empty-note">${pct}% of allowance</div>
            </div>
            <div class="stat-card orange">
                <div class="label">Projected Overage Revenue</div>
                <div class="value">₹${Number(data.projected_overage_revenue).toLocaleString()}</div>
            </div>
            <div class="stat-card green">
                <div class="label">Active Plan</div>
                <div class="value">${plan ? plan.name : '—'}</div>
                <div class="empty-note">${plan ? plan.billing_cycle : ''}</div>
            </div>
        </div>

        <div class="panel-grid">
            <div class="panel">
                <h3>Top 5 Customers by Usage (this cycle)</h3>
                <table>
                    <thead><tr><th>Customer</th><th>Usage</th><th>% of Allowance</th></tr></thead>
                    <tbody>${topRows}</tbody>
                </table>
            </div>
            <div class="panel churn-panel">
                <h3>⚠ Churn Risk (usage ↓ &gt;50% MoM)</h3>
                ${churnHtml}
            </div>
        </div>
    `;
}

async function submitUsage() {
    const token = getToken();
    const key = document.getElementById('idempotency-key').value.trim();
    const units = document.getElementById('units').value;
    const status = document.getElementById('usage-status');

    if (!token || !key || !units) {
        status.textContent = 'Fill in token, idempotency key, and units.';
        status.className = 'status-msg err';
        return;
    }

    status.textContent = 'Submitting...';
    status.className = 'status-msg';

    try {
        const res = await fetch(`${API_BASE}/usage`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ idempotency_key: key, units: Number(units) }),
        });
        const body = await res.json();

        if (res.ok) {
            status.textContent = `✓ HTTP ${res.status} — id ${body.id}, replayed: ${body.replayed}`;
            status.className = 'status-msg ok';
        } else {
            status.textContent = `✗ HTTP ${res.status} — ${body.message || 'Failed'}`;
            status.className = 'status-msg err';
        }
    } catch (e) {
        status.textContent = `Request failed: ${e.message}`;
        status.className = 'status-msg err';
    }
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
</script>

</body>
</html>