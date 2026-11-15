/**
 * Minimal Attacker Dashboard Controller
 */
const collectorUrl = `http://${window.location.hostname || 'localhost'}:8888`;

const els = {
    statusDot: document.getElementById('statusDot'),
    statusText: document.getElementById('statusText'),
    statTotal: document.getElementById('statTotal'),
    statAccessible: document.getElementById('statAccessible'),
    statBlocked: document.getElementById('statBlocked'),
    eventsBody: document.getElementById('eventsBody'),
    clearBtn: document.getElementById('clearBtn'),
    detailModal: document.getElementById('detailModal'),
    modalBody: document.getElementById('modalBody'),
    modalClose: document.getElementById('modalClose')
};

let eventsCache = [];

async function fetchData() {
    try {
        const [overviewRes, eventsRes] = await Promise.all([
            fetch(`${collectorUrl}/api/overview`),
            fetch(`${collectorUrl}/api/events?limit=30`)
        ]);

        if (overviewRes.ok && eventsRes.ok) {
            const overview = await overviewRes.json();
            const eventsData = await eventsRes.json();

            // Set online
            els.statusDot.className = 'dot online';
            els.statusText.textContent = 'Collector Online';

            // Stats
            els.statTotal.textContent = overview.total_events || 0;
            els.statAccessible.textContent = overview.accessible_cookies_count || 0;
            els.statBlocked.textContent = overview.httponly_blocked_count || 0;

            // Events Table
            eventsCache = eventsData.events || [];
            renderTable(eventsCache);
        } else {
            setOffline();
        }
    } catch (e) {
        setOffline();
    }
}

function setOffline() {
    els.statusDot.className = 'dot offline';
    els.statusText.textContent = 'Collector Offline (Port 8888)';
}

function renderTable(events) {
    if (!events.length) {
        els.eventsBody.innerHTML = `<tr><td colspan="6" class="text-center text-muted">Awaiting incoming simulation events...</td></tr>`;
        return;
    }

    els.eventsBody.innerHTML = events.map(e => {
        const isBlocked = e.is_httponly_blocked == 1;
        const badge = isBlocked
            ? `<span class="badge badge-success">Blocked (HttpOnly)</span>`
            : `<span class="badge badge-danger">Stolen (No HttpOnly)</span>`;

        const time = formatTime(e.event_timestamp);
        const token = e.synthetic_token ? e.synthetic_token.substring(0, 24) : 'N/A';

        return `
            <tr onclick="showDetails(${e.id})">
                <td class="text-muted">${time}</td>
                <td>${badge}</td>
                <td><strong>${escapeHtml(e.username || 'unknown')}</strong></td>
                <td><code>${escapeHtml(token)}</code></td>
                <td>${escapeHtml(e.source_ip || '127.0.0.1')}</td>
                <td>${escapeHtml(e.browser || 'Other')}</td>
            </tr>
        `;
    }).join('');
}

function showDetails(id) {
    const e = eventsCache.find(x => x.id == id);
    if (!e) return;

    const isBlocked = e.is_httponly_blocked == 1;
    const explanation = isBlocked
        ? `<div style="background: rgba(63,185,80,0.15); border: 1px solid #3fb950; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; color: #7ee787;">
             <strong>Protected by HttpOnly:</strong> The browser prohibited JavaScript from reading this cookie. The attacker's script could not steal the session token.
           </div>`
        : `<div style="background: rgba(248,81,73,0.15); border: 1px solid #f85149; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; color: #ff7b72;">
             <strong>Vulnerable (No HttpOnly):</strong> The session cookie was readable by JavaScript via document.cookie and was transmitted to this dashboard.
           </div>`;

    els.modalBody.innerHTML = `
        ${explanation}
        <div class="detail-row"><span class="detail-label">User:</span><span class="detail-val"><strong>${escapeHtml(e.username)}</strong> (${escapeHtml(e.user_role || 'User')})</span></div>
        <div class="detail-row"><span class="detail-label">Token:</span><span class="detail-val"><code>${escapeHtml(e.synthetic_token)}</code></span></div>
        <div class="detail-row"><span class="detail-label">Source IP:</span><span class="detail-val">${escapeHtml(e.source_ip)}</span></div>
        <div class="detail-row"><span class="detail-label">Browser / OS:</span><span class="detail-val">${escapeHtml(e.browser)} on ${escapeHtml(e.operating_system)}</span></div>
        <div class="detail-row"><span class="detail-label">User-Agent:</span><span class="detail-val" style="font-size: 0.75rem;">${escapeHtml(e.user_agent)}</span></div>
        <div class="detail-row"><span class="detail-label">Time:</span><span class="detail-val">${e.event_timestamp}</span></div>
    `;

    els.detailModal.classList.add('open');
}

function formatTime(iso) {
    if (!iso) return '';
    try {
        const d = new Date(iso);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    } catch {
        return iso;
    }
}

function escapeHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

// Clear logs button
els.clearBtn.addEventListener('click', async () => {
    if (confirm('Clear simulation logs?')) {
        await fetch(`${collectorUrl}/api/reset`, { method: 'POST' });
        fetchData();
    }
});

// Modal close
els.modalClose.addEventListener('click', () => els.detailModal.classList.remove('open'));
els.detailModal.addEventListener('click', (ev) => {
    if (ev.target === els.detailModal) els.detailModal.classList.remove('open');
});

// Auto-refresh every 2.5s
fetchData();
setInterval(fetchData, 2500);
