let isSkimmerActive = false;

const LAST_STATE_KEY = 'lastState:' + location.pathname;
let lastStateAt = 0;

function persistLastState(active, statusstring) {
    try {
        localStorage.setItem(LAST_STATE_KEY, JSON.stringify({
            active: active,
            statusstring: statusstring,
            at: Date.now(),
        }));
    } catch (error) {}
}

function restoreLastState() {
    try {
        const raw = localStorage.getItem(LAST_STATE_KEY);
        if (!raw) {
            return;
        }
        const saved = JSON.parse(raw);
        lastStateAt = saved.at || 0;
        isSkimmerActive = !!saved.active;
        updateUI(isSkimmerActive, 0, saved.statusstring || '');
    } catch (error) {}
}

function updateOfflineView() {
    const offline = !navigator.onLine;
    const banner = document.getElementById('offlineBanner');
    const skimmerBtn = document.getElementById('skimmerBtn');

    document.body.classList.toggle('is-offline', offline);

    if (skimmerBtn) {
        skimmerBtn.disabled = offline;
    }

    if (!banner) {
        return;
    }

    banner.hidden = !offline;
    if (offline) {
        banner.textContent = lastStateAt
            ? 'Offline – kein Zugriff auf den Teich. Letzter Stand von ' + new Date(lastStateAt).toLocaleTimeString('de-DE') + ' Uhr'
            : 'Offline – kein Zugriff auf den Teich';
    }
}

function updateUI(isActive, lastAction, statusstring = '') {
    const statusElement = document.getElementById('statusText');
    const timestampElement = document.getElementById('timestamp');
    const statusCard = document.getElementById('statusCard');
    const skimmerBtn = document.getElementById('skimmerBtn');

    if (!statusElement || !statusCard) return;

    if (isActive) {
        statusElement.textContent = 'Skimmer ist aktiv';
        statusElement.classList.add('active');
        statusElement.classList.remove('inactive');
        statusCard.classList.add('active');
        statusCard.classList.remove('inactive');
    } else {
        statusElement.textContent = 'Skimmer ist inaktiv';
        statusElement.classList.add('inactive');
        statusElement.classList.remove('active');
        statusCard.classList.add('inactive');
        statusCard.classList.remove('active');
    }

    if (timestampElement) {
        if (statusstring !== '') {
            timestampElement.classList.remove('d-none');
            timestampElement.textContent = statusstring;
        } else {
            timestampElement.classList.add('d-none');
            timestampElement.textContent = '';
        }
    }

    if (skimmerBtn) {
        skimmerBtn.textContent = isActive ? 'Skimmer deaktivieren' : 'Skimmer aktivieren';
        skimmerBtn.classList.toggle('btn-danger', isActive);
        skimmerBtn.classList.toggle('btn-success', !isActive);
    }
}

const POLL_INTERVAL_MS = 1000;

let pollInFlight = false;
let pollCount = 0;

let lastOkAt = 0;
let lastPollFailed = false;

function refreshPollBar() {
    const bar = document.getElementById('pollStatus');
    if (!bar || (lastOkAt === 0 && !lastPollFailed)) {
        return;
    }

    const ageMs = Date.now() - lastOkAt;

    bar.classList.remove('ok', 'error', 'stale');
    if (lastPollFailed || ageMs > 15 * 60 * 1000) {
        bar.classList.add('error');
    } else if (ageMs > 5 * 60 * 1000) {
        bar.classList.add('stale');
    } else {
        bar.classList.add('ok');
    }
}

function updatePollStatus(ok, durationMs, errorMessage = '') {
    const bar = document.getElementById('pollStatus');
    if (!bar) return;

    pollCount++;
    const now = new Date().toLocaleTimeString('de-DE');

    lastPollFailed = !ok;
    if (ok) {
        lastOkAt = Date.now();
    }

    if (ok) {
        bar.textContent = `Letzter Durchlauf: ${now} Uhr`;
    } else {
        bar.textContent = `Letzter Durchlauf: ${now} · Fehler: ${errorMessage}`;
    }

    refreshPollBar();
}

function loadStatus() {
    if (pollInFlight) return; // Überlappende Aufrufe vermeiden
    pollInFlight = true;
    const startedAt = performance.now();

    // Telemetrie hochladen + Status laden in einem Request
    const formData = new FormData();
    formData.append('action', 'status');
    formData.append('client_time', new Date().toISOString());
    formData.append('visibility', document.visibilityState);
    formData.append('screen', window.innerWidth + 'x' + window.innerHeight);
    formData.append('timezone', Intl.DateTimeFormat().resolvedOptions().timeZone || '');

    fetch('ajax.php', {
        method: 'POST',
        body: formData,
        cache: 'no-store'
    })
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Antwort war nicht erfolgreich');
            }
            isSkimmerActive = data.active;
            updateUI(data.active, data.timestamp, data.statusstring);
            lastStateAt = Date.now();
            persistLastState(data.active, data.statusstring);
            updatePollStatus(true, Math.round(performance.now() - startedAt));
        })
        .catch(error => {
            console.error('Fehler beim Laden des Status:', error);
            updatePollStatus(false, Math.round(performance.now() - startedAt), navigator.onLine ? error.message : 'Offline');
        })
        .finally(() => {
            pollInFlight = false;
        });
}

function toggleSkimmer() {
    if (!navigator.onLine) {
        return;
    }

    const newStatus = !isSkimmerActive;

    const formData = new FormData();
    formData.append('action', 'toggle');

    fetch('ajax.php?action=toggle', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                isSkimmerActive = newStatus;
                updateUI(isSkimmerActive, data.timestamp, data.statusstring);
            } else {
                alert('Fehler beim Umschalten des Skimmers');
            }
        })
        .catch(error => {
            console.error('Fehler beim Umschalten:', error);
        });
}

// Automatisches Status-Update jede Sekunde im Hintergrund (ohne Seiten-Reload)
window.addEventListener('load', () => {
    loadStatus(); // Beim Start sofort laden
    setInterval(loadStatus, POLL_INTERVAL_MS);
    setInterval(refreshPollBar, 10000);

    restoreLastState();
    updateOfflineView();
    window.addEventListener('online', () => {
        updateOfflineView();
        loadStatus();
    });
    window.addEventListener('offline', updateOfflineView);
});