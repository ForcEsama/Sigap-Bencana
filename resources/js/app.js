const NOTIFICATION_POLL_INTERVAL = 30_000;

const NOTIFICATION_CATEGORIES = {
    warning: { label: 'Peringatan', tone: 'bg-rose-100 text-rose-700' },
    information: { label: 'Informasi', tone: 'bg-sky-100 text-sky-700' },
    activity: { label: 'Aktivitas', tone: 'bg-violet-100 text-violet-700' },
};

let notificationPollTimer = null;
let notificationState = null;

function notificationStorageKey(userId) {
    return `sigap-notification-seen:${userId || 'guest'}`;
}

function readSeenNotificationKeys(key) {
    try {
        const stored = sessionStorage.getItem(key);
        if (stored === null) {
            return null;
        }
        const parsed = JSON.parse(stored);

        return Array.isArray(parsed) ? parsed.filter((value) => typeof value === 'string') : [];
    } catch (error) {
        return null;
    }
}

function writeSeenNotificationKeys(key, keys) {
    try {
        sessionStorage.setItem(key, JSON.stringify(keys.slice(-50)));
    } catch (error) {
        // Private browsing can block storage; in-memory state still detects new items.
    }
}

function rememberSeenNotificationKeys(state, keys) {
    const seen = new Set(state.seenKeys ?? []);
    keys.forEach((key) => seen.add(key));
    state.seenKeys = [...seen].slice(-50);
    writeSeenNotificationKeys(state.storageKey, state.seenKeys);
}

function notificationCategory(category) {
    return NOTIFICATION_CATEGORIES[category] ?? { label: 'Notifikasi', tone: 'bg-gray-100 text-gray-700' };
}

function setNotificationCategory(element, category, baseClassName) {
    if (!element) {
        return;
    }
    const presentation = notificationCategory(category);
    element.textContent = presentation.label;
    element.className = `${baseClassName} ${presentation.tone}`;
    element.style.display = '';
}

function configureNotificationLink(link, item) {
    if (!link) {
        return;
    }
    if (item.external) {
        link.removeAttribute('wire:navigate');
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
    } else {
        link.setAttribute('wire:navigate', '');
        link.removeAttribute('target');
        link.removeAttribute('rel');
    }
}

function closeNotificationPanel() {
    const state = notificationState;

    if (!state?.panel) {
        return;
    }

    state.panel.style.display = 'none';
    state.toggle?.setAttribute('aria-expanded', 'false');
}

function hideNotificationPopup() {
    const state = notificationState;

    if (!state?.popup) {
        return;
    }

    state.popup.style.display = 'none';
    state.popup.classList.add('opacity-0', 'translate-y-1');

    if (state.popupTimer !== null) {
        clearTimeout(state.popupTimer);
        state.popupTimer = null;
    }
}

function updateNotificationBadge(count) {
    const state = notificationState;

    if (!state?.bell) {
        return;
    }

    const badge = state.bell.querySelector('[data-notification-badge]');
    const panelCount = state.panel?.querySelector('[data-notification-panel-count]');

    state.toggle?.setAttribute('aria-label', count > 0 ? `Notifikasi, ${count} belum dibaca` : 'Notifikasi');

    if (badge) {
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.style.display = count > 0 ? '' : 'none';
    }

    if (panelCount) {
        panelCount.textContent = count > 0 ? `${count} belum dibaca` : 'Semua dibaca';
    }
}

function buildNotificationRow(item) {
    const link = document.createElement('a');
    link.href = item.url || '#';
    link.className = 'flex gap-3 px-4 py-3 transition-colors hover:bg-blush';
    configureNotificationLink(link, item);

    const dot = document.createElement('span');
    dot.className = `mt-1.5 h-2 w-2 shrink-0 rounded-full ${item.unread ? 'bg-sigap' : 'bg-gray-300'}`;
    dot.setAttribute('aria-hidden', 'true');

    const content = document.createElement('span');
    content.className = 'min-w-0 flex-1';

    const meta = document.createElement('span');
    meta.className = 'mt-0.5 flex items-center gap-2';

    const category = document.createElement('span');
    setNotificationCategory(category, item.category, 'rounded-full px-2 py-0.5 text-xs font-medium');

    const source = document.createElement('span');
    source.className = 'truncate text-xs text-gray-500';
    source.textContent = item.source || 'SIGAP BENCANA';
    meta.append(category, source);

    const title = document.createElement('span');
    title.className = 'mt-1 block text-sm font-medium text-ink';
    title.textContent = item.title || '';

    const message = document.createElement('span');
    message.className = 'mt-0.5 line-clamp-2 block text-xs text-gray-600';
    message.textContent = item.message || '';

    const time = document.createElement('span');
    time.className = 'mt-1 block text-xs text-gray-500';
    time.textContent = item.time || '';

    content.append(meta, title, message, time);
    link.append(dot, content);

    return link;
}

function renderNotificationPanel() {
    const state = notificationState;

    if (!state?.panel) {
        return;
    }

    const list = state.panel.querySelector('[data-notification-list]');
    const empty = state.panel.querySelector('[data-notification-empty]');

    if (!list) {
        return;
    }

    list.replaceChildren();
    state.items.slice(0, 5).forEach((item) => list.appendChild(buildNotificationRow(item)));

    if (empty) {
        empty.style.display = state.items.length > 0 ? 'none' : '';
    }
}

function showNotificationPopup(items) {
    const state = notificationState;

    if (!state?.popup || items.length === 0) {
        return;
    }

    const first = items[0];
    const category = state.popup.querySelector('[data-notification-popup-category]');
    const title = state.popup.querySelector('[data-notification-popup-title]');
    const message = state.popup.querySelector('[data-notification-popup-message]');
    const extra = state.popup.querySelector('[data-notification-popup-extra]');
    const source = state.popup.querySelector('[data-notification-popup-source]');
    const time = state.popup.querySelector('[data-notification-popup-time]');
    const link = state.popup.querySelector('[data-notification-popup-link]');

    setNotificationCategory(category, first.category, 'mt-1 w-fit rounded-full px-2 py-0.5 text-xs font-medium');

    if (title) {
        title.textContent = first.title || '';
    }
    if (message) {
        message.textContent = first.message || '';
    }
    if (extra) {
        extra.textContent = items.length > 1 ? `${items.length - 1} notifikasi lain` : '';
    }
    if (source) {
        source.textContent = first.source || 'SIGAP BENCANA';
    }
    if (time) {
        time.textContent = first.time || '';
    }
    if (link) {
        link.href = first.url || '#';
        configureNotificationLink(link, first);
    }

    closeNotificationPanel();
    state.popup.style.display = '';
    state.popup.classList.remove('opacity-0', 'translate-y-1');

    if (state.popupTimer !== null) {
        clearTimeout(state.popupTimer);
    }
    state.popupTimer = setTimeout(hideNotificationPopup, 10_000);
}

async function pollNotifications() {
    const state = notificationState;

    if (!state?.bell || !document.contains(state.bell)) {
        return;
    }

    try {
        const response = await fetch(state.recentUrl, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store',
        });

        if (!response.ok) {
            return;
        }

        const payload = await response.json();
        state.items = Array.isArray(payload.notifications) ? payload.notifications : [];
        const keys = state.items.map((item) => item.key).filter((key) => typeof key === 'string' && key !== '');

        if (state.seenKeys === null) {
            state.seenKeys = keys;
            writeSeenNotificationKeys(state.storageKey, keys);
        } else {
            const seen = new Set(state.seenKeys);
            const fresh = state.items.filter((item) => typeof item.key === 'string' && !seen.has(item.key));
            if (fresh.length > 0) {
                rememberSeenNotificationKeys(state, fresh.map((item) => item.key));
                showNotificationPopup(fresh);
            }
        }

        updateNotificationBadge(Number(payload.unread_count) || 0);
        renderNotificationPanel();
    } catch (error) {
        // Keep the page usable when the poll fails; the next interval retries.
    }
}

function initNotificationBell() {
    if (notificationPollTimer !== null) {
        clearInterval(notificationPollTimer);
        notificationPollTimer = null;
    }

    const bell = document.querySelector('[data-notification-bell]');

    if (!bell) {
        notificationState = null;
        return;
    }

    const storageKey = notificationStorageKey(bell.dataset.notificationUser);
    const csrfInput = bell.querySelector('[data-notification-csrf]');

    notificationState = {
        bell,
        storageKey,
        recentUrl: bell.dataset.notificationRecentUrl,
        testUrl: bell.dataset.notificationTestUrl,
        csrfToken: csrfInput?.value || '',
        toggle: bell.querySelector('[data-notification-toggle]'),
        panel: bell.querySelector('[data-notification-panel]'),
        popup: bell.querySelector('[data-notification-popup]'),
        testButton: bell.querySelector('[data-notification-test-button]'),
        seenKeys: readSeenNotificationKeys(storageKey),
        items: [],
        popupTimer: null,
    };

    notificationState.popup?.querySelector('[data-notification-popup-close]')?.addEventListener('click', (event) => {
        event.stopPropagation();
        hideNotificationPopup();
    });

    notificationState.popup?.querySelector('[data-notification-popup-link]')?.addEventListener('click', hideNotificationPopup);

    notificationState.testButton?.addEventListener('click', async (event) => {
        event.stopPropagation();
        const state = notificationState;

        if (!state?.testUrl || !state.testButton) {
            return;
        }

        state.testButton.disabled = true;

        try {
            const response = await fetch(state.testUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': state.csrfToken,
                },
                body: '{}',
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            const item = payload.notification;

            if (!item) {
                return;
            }

            rememberSeenNotificationKeys(state, [item.key].filter(Boolean));
            state.items = [item, ...state.items.filter((existing) => existing.key !== item.key)].slice(0, 5);
            renderNotificationPanel();
            showNotificationPopup([item]);
            await pollNotifications();
        } catch (error) {
            // The inline test action stays quiet on failure; the next poll refreshes state.
        } finally {
            state.testButton.disabled = false;
        }
    });

    pollNotifications();
    notificationPollTimer = setInterval(pollNotifications, NOTIFICATION_POLL_INTERVAL);
}

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    const toggle = target?.closest('[data-notification-toggle]');

    if (toggle) {
        const bell = toggle.closest('[data-notification-bell]');
        if (!bell) {
            return;
        }

        if (notificationState?.bell !== bell) {
            initNotificationBell();
        }

        const state = notificationState;
        if (!state?.panel) {
            return;
        }

        hideNotificationPopup();
        if (state.panel.style.display === 'none') {
            renderNotificationPanel();
            state.panel.style.display = '';
            toggle.setAttribute('aria-expanded', 'true');
        } else {
            closeNotificationPanel();
        }

        return;
    }

    if (!notificationState || target?.closest('[data-notification-bell]')) {
        return;
    }

    closeNotificationPanel();
    hideNotificationPopup();
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    closeNotificationPanel();
    hideNotificationPopup();
});

document.addEventListener('livewire:navigated', initNotificationBell);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNotificationBell, { once: true });
} else {
    initNotificationBell();
}

const THEME_STORAGE_KEY = 'sigap.theme';
const LEGACY_HELP_THEME_KEY = 'sigap.help.theme';

function readStoredDarkTheme() {
    try {
        const stored = localStorage.getItem(THEME_STORAGE_KEY);
        if (stored !== null) {
            return stored === 'dark';
        }

        const legacy = localStorage.getItem(LEGACY_HELP_THEME_KEY);
        if (legacy !== null) {
            localStorage.setItem(THEME_STORAGE_KEY, legacy);
            localStorage.removeItem(LEGACY_HELP_THEME_KEY);

            return legacy === 'dark';
        }
    } catch (error) {
        return document.documentElement.dataset.theme === 'dark';
    }

    return false;
}

function syncLogoTheme(isDark) {
    document.querySelectorAll('img[src*="SigapBencanaLogo"]').forEach((img) => {
        if (img.closest('.home-editorial-dark .bg-white, aside.bg-ink .bg-white')) {
            return;
        }

        const currentSrc = img.getAttribute('src') || '';
        const nextSrc = isDark
            ? currentSrc.replace(/SigapBencanaLogo(?:-dark)?\.png/i, 'SigapBencanaLogo-dark.png')
            : currentSrc.replace(/SigapBencanaLogo(?:-dark)?\.png/i, 'SigapBencanaLogo.png');

        if (nextSrc !== currentSrc) {
            img.setAttribute('src', nextSrc);
        }
    });
}

function applyGlobalTheme(isDark) {
    if (isDark) {
        document.documentElement.dataset.theme = 'dark';
    } else {
        delete document.documentElement.dataset.theme;
    }

    syncLogoTheme(isDark);

    const label = isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);

        const moonIcon = button.querySelector('[data-theme-icon="moon"]');
        const sunIcon = button.querySelector('[data-theme-icon="sun"]');

        moonIcon?.classList.toggle('hidden', isDark);
        sunIcon?.classList.toggle('hidden', !isDark);
    });
}

function syncGlobalTheme() {
    applyGlobalTheme(readStoredDarkTheme());
}

let themeFallbackTimer = null;

function prefersReducedMotion() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
}

function triggerThemeIconPop() {
    if (prefersReducedMotion()) {
        return;
    }

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.classList.remove('is-toggling');
        void button.offsetWidth;
        button.classList.add('is-toggling');
    });
}

function transitionGlobalTheme(nextDark, originElement) {
    if (prefersReducedMotion()) {
        applyGlobalTheme(nextDark);
        return;
    }

    if (typeof document.startViewTransition === 'function') {
        const rect = originElement?.getBoundingClientRect();
        const x = rect ? rect.left + rect.width / 2 : window.innerWidth - 36;
        const y = rect ? rect.top + rect.height / 2 : 36;
        const endRadius = Math.hypot(
            Math.max(x, window.innerWidth - x),
            Math.max(y, window.innerHeight - y),
        );

        const transition = document.startViewTransition(() => {
            applyGlobalTheme(nextDark);
            triggerThemeIconPop();
        });

        transition.ready
            .then(() => {
                document.documentElement.animate(
                    {
                        clipPath: [
                            `circle(0px at ${x}px ${y}px)`,
                            `circle(${endRadius}px at ${x}px ${y}px)`,
                        ],
                    },
                    {
                        duration: 460,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        pseudoElement: '::view-transition-new(root)',
                    },
                );
            })
            .catch(() => {
                // Safely ignore aborted transitions on rapid consecutive clicks.
            });

        return;
    }

    window.clearTimeout(themeFallbackTimer);
    document.documentElement.classList.add('sigap-theme-transitioning');
    applyGlobalTheme(nextDark);
    triggerThemeIconPop();

    themeFallbackTimer = window.setTimeout(() => {
        document.documentElement.classList.remove('sigap-theme-transitioning');
    }, 340);
}

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    const toggle = target?.closest('[data-theme-toggle]');

    if (!toggle) {
        return;
    }

    const nextDark = document.documentElement.dataset.theme !== 'dark';
    transitionGlobalTheme(nextDark, toggle);

    try {
        localStorage.setItem(THEME_STORAGE_KEY, nextDark ? 'dark' : 'light');
    } catch (error) {
        // Theme still works for the current session when storage is unavailable.
    }
});

document.addEventListener('livewire:navigated', syncGlobalTheme);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', syncGlobalTheme, { once: true });
} else {
    syncGlobalTheme();
}
