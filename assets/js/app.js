/**
 * JalSathi Client Application Script
 * - Network status indicator (Online / Offline)
 * - Offline complaint drafts & sync queue (localStorage)
 * - Notification read actions
 * - Bootstrap form validation & loading helpers
 */
(function () {
    'use strict';

    const cfg = window.JALSATHI_CONFIG || { baseUrl: '', csrfToken: '', i18n: {} };
    const QUEUE_KEY = 'jalsathi_offline_complaints_v1';
    const DRAFT_KEY = 'jalsathi_complaint_draft_v1';

    function showToast(message, type = 'info') {
        const container = document.getElementById('globalToastContainer');
        if (!container || typeof bootstrap === 'undefined') return;
        const bgClass = {
            success: 'text-bg-success',
            danger: 'text-bg-danger',
            warning: 'text-bg-warning',
            info: 'text-bg-primary'
        }[type] || 'text-bg-primary';

        const el = document.createElement('div');
        el.className = `toast align-items-center ${bgClass} border-0`;
        el.setAttribute('role', 'alert');
        el.innerHTML = `
            <div class="d-flex">
                <div class="toast-body"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
        el.querySelector('.toast-body').textContent = message;
        container.appendChild(el);
        const toast = new bootstrap.Toast(el, { delay: 4500 });
        toast.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    }

    function getQueue() {
        try {
            const raw = localStorage.getItem(QUEUE_KEY);
            return raw ? JSON.parse(raw) : [];
        } catch (e) {
            return [];
        }
    }

    function saveQueue(items) {
        try {
            localStorage.setItem(QUEUE_KEY, JSON.stringify(items));
        } catch (e) {
            // Ignore storage quota errors
        }
        updateOfflineBanner();
    }

    function updateNetworkUI() {
        const badge = document.getElementById('networkStatusBadge');
        const text = document.getElementById('networkStatusText');
        if (!badge || !text) return;

        if (navigator.onLine) {
            badge.className = 'badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle';
            badge.querySelector('i').className = 'bi bi-wifi me-1';
            text.textContent = cfg.i18n.online || 'Online';
        } else {
            badge.className = 'badge rounded-pill bg-warning text-dark';
            badge.querySelector('i').className = 'bi bi-wifi-off me-1';
            text.textContent = cfg.i18n.offline || 'Offline Mode';
        }
        updateOfflineBanner();
    }

    function updateOfflineBanner() {
        const banner = document.getElementById('offlineSyncBanner');
        const msg = document.getElementById('offlineSyncMessage');
        const btn = document.getElementById('syncOfflineQueueBtn');
        if (!banner || !msg) return;

        const queue = getQueue();
        if (queue.length > 0) {
            banner.classList.remove('d-none');
            msg.textContent = `${queue.length} offline complaint(s) saved locally (not yet submitted to server).`;
            if (btn) {
                btn.disabled = !navigator.onLine || !cfg.isLoggedIn;
                if (!cfg.isLoggedIn) {
                    btn.title = 'Please login first to sync queued complaints.';
                }
            }
        } else {
            banner.classList.add('d-none');
        }
    }

    async function syncOfflineQueue() {
        if (!navigator.onLine) {
            showToast('You are still offline. Connect to internet to sync.', 'warning');
            return;
        }
        if (!cfg.isLoggedIn) {
            showToast('Please login first to sync your locally saved complaints.', 'warning');
            return;
        }

        const queue = getQueue();
        if (queue.length === 0) return;

        const remaining = [];
        let syncedCount = 0;

        for (const item of queue) {
            try {
                const res = await fetch(`${cfg.baseUrl}/api/complaints.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': cfg.csrfToken
                    },
                    body: JSON.stringify(item)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    syncedCount++;
                } else {
                    item.last_error = data.error || 'Server rejected submission';
                    remaining.push(item);
                }
            } catch (err) {
                remaining.push(item);
            }
        }

        saveQueue(remaining);

        if (syncedCount > 0) {
            showToast(`Successfully synced ${syncedCount} complaint(s) to the server!`, 'success');
            if (typeof window.renderOfflineQueueTable === 'function') {
                window.renderOfflineQueueTable();
            }
            setTimeout(() => {
                if (window.location.pathname.includes('my_complaints') || window.location.pathname.includes('dashboard')) {
                    window.location.reload();
                }
            }, 1200);
        } else if (remaining.length > 0) {
            showToast('Could not sync offline complaints right now. Please check your session or fields.', 'danger');
        }
    }

    // Expose offline helpers for complaint form & my_complaints page
    window.JalSathiOffline = {
        getQueue,
        saveQueue,
        syncOfflineQueue,
        showToast,
        enqueueComplaint(payload) {
            const q = getQueue();
            q.push({
                ...payload,
                local_id: 'LOCAL-' + Date.now(),
                saved_at: new Date().toISOString()
            });
            saveQueue(q);
        },
        saveDraft(payload) {
            try {
                localStorage.setItem(DRAFT_KEY, JSON.stringify(payload));
                showToast('Draft saved locally on this browser.', 'info');
            } catch (e) {}
        },
        loadDraft() {
            try {
                const raw = localStorage.getItem(DRAFT_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (e) {
                return null;
            }
        },
        clearDraft() {
            try {
                localStorage.removeItem(DRAFT_KEY);
            } catch (e) {}
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        updateNetworkUI();
        window.addEventListener('online', () => {
            updateNetworkUI();
            showToast('Internet connection restored.', 'success');
        });
        window.addEventListener('offline', () => {
            updateNetworkUI();
            showToast('You are offline. Complaint drafts will be saved locally.', 'warning');
        });

        const syncBtn = document.getElementById('syncOfflineQueueBtn');
        if (syncBtn) {
            syncBtn.addEventListener('click', syncOfflineQueue);
        }

        // Mark all notifications read
        const markBtn = document.getElementById('markAllNotifsRead');
        if (markBtn) {
            markBtn.addEventListener('click', async () => {
                try {
                    const res = await fetch(`${cfg.baseUrl}/api/notifications.php`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': cfg.csrfToken
                        },
                        body: JSON.stringify({ action: 'mark_all_read' })
                    });
                    if (res.ok) {
                        const badge = document.getElementById('notifBadgeCount');
                        if (badge) badge.remove();
                        showToast('Notifications marked as read.', 'success');
                    }
                } catch (e) {}
            });
        }

        // Client-side Bootstrap validation
        document.querySelectorAll('form.needs-validation').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });

        // Theme toggle (Dark / Light mode with multilingual label)
        const themeBtn = document.getElementById('themeToggleBtn');
        const themeIcon = document.getElementById('themeToggleIcon');
        const themeText = document.getElementById('themeToggleText');

        function applyTheme(theme) {
            const isDark = theme === 'dark';
            document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
            try { localStorage.setItem('jalsathi_theme', isDark ? 'dark' : 'light'); } catch (e) {}
            if (themeIcon) {
                themeIcon.className = isDark ? 'bi bi-sun-fill me-1' : 'bi bi-moon-stars me-1';
            }
            if (themeText) {
                themeText.textContent = isDark
                    ? (cfg.i18n.themeLight || 'Light Mode')
                    : (cfg.i18n.themeDark || 'Dark Mode');
            }
        }

        const initialTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
        applyTheme(initialTheme);

        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                const current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
                applyTheme(current === 'dark' ? 'light' : 'dark');
            });
        }

        // Register PWA Service Worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(`${cfg.baseUrl}/service-worker.js`).catch(() => {});
        }
    });
})();
