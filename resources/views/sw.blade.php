let CONFIG = {
    cacheStrategy: 'stale_while_revalidate',
    cacheMaxSize: 50,
    cacheDuration: 86400,
    autoRefresh: true,
    offlineEnabled: true,
    offlinePages: ['/', '/shop', '/blog'],
    offlineMessage: 'You are offline. Please check your connection and try again.',
    offlineImage: null,
    offlineRetry: true,
    backgroundSync: true,
    syncActions: [],
    pushIntegration: true,
    badgeCount: true,
    updateStrategy: 'automatic',
    appVersion: '1.0.0',
};

const CACHE_NAME = 'pwa-cache-v1';
const STATIC_CACHE = 'pwa-static-v1';

// Load config at install time
self.addEventListener('install', async (event) => {
    try {
        const res = await fetch('/pwa-config.json');
        if (res.ok) {
            CONFIG = Object.assign({}, CONFIG, await res.json());
        }
    } catch (e) {}

    event.waitUntil(
        Promise.all([
            caches.open(STATIC_CACHE).then((cache) => {
                const core = CONFIG.offlinePages.slice(0, 10);
                return cache.addAll(core).catch(() => {});
            }),
            caches.open(CACHE_NAME),
        ]).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key !== CACHE_NAME && key !== STATIC_CACHE)
                .map((key) => caches.delete(key))
        )).then(() => self.clients.claim())
    );
});

// --- Caching strategies ---
async function handleFetch(request) {
    const strategy = CONFIG.cacheStrategy;

    if (strategy === 'network_only') {
        return fetch(request);
    }

    if (strategy === 'network_first') {
        try {
            const fresh = await fetch(request);
            putInCache(request, fresh.clone());
            return fresh;
        } catch (e) {
            const cached = await caches.match(request);
            if (cached) return cached;
            return offlineResponse(request);
        }
    }

    if (strategy === 'cache_first') {
        const cached = await caches.match(request);
        if (cached) return cached;
        try {
            const fresh = await fetch(request);
            putInCache(request, fresh.clone());
            return fresh;
        } catch (e) {
            return offlineResponse(request);
        }
    }

    // stale_while_revalidate (default)
    const cached = await caches.match(request);
    const networkPromise = fetch(request)
        .then((response) => {
            if (response && response.ok) putInCache(request, response.clone());
            return response;
        })
        .catch(() => cached || offlineResponse(request));
    return cached || networkPromise;
}

async function putInCache(request, response) {
    try {
        if (!response || !response.ok || request.method !== 'GET') return;
        if (request.url.includes('/push/') || request.url.includes('/pwa/') || request.url.includes('/livewire/')) return;
        const cache = await caches.open(CACHE_NAME);
        await cache.put(request, response);
        trimCache();
    } catch (e) {}
}

async function trimCache() {
    const cache = await caches.open(CACHE_NAME);
    const keys = await cache.keys();
    if (keys.length > CONFIG.cacheMaxSize * 2) {
        await cache.delete(keys[0]);
    }
}

async function offlineResponse(request) {
    if (CONFIG.offlineEnabled) {
        const page = await caches.match('/offline.html');
        if (page) return page;
        const home = await caches.match('/');
        if (home) return home;
    }
    return new Response('Offline', { status: 503, statusText: 'Offline' });
}

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;
    if (!event.request.url.startsWith(self.location.origin)) return;
    event.respondWith(handleFetch(event.request));
});

// --- Push ---
self.addEventListener('push', (event) => {
    if (!event.data) return;
    let data;
    try {
        data = event.data.json();
    } catch (e) {
        data = { title: 'Notification', body: event.data.text() };
    }
    const options = {
        body: data.body || '',
        icon: data.icon || '/favicon.ico',
        badge: data.badge || '/favicon.ico',
        image: data.image || undefined,
        data: { url: data.url || '/', notification_id: data.notification_id || null },
        actions: (data.actions || []).map((a) => ({ action: a.action, title: a.title, url: a.url })),
    };
    event.waitUntil(self.registration.showNotification(data.title || 'New Notification', options));
    if (data.notification_id) trackEvent('delivered', data.notification_id);
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = (event.notification.data && event.notification.data.url) || '/';
    if (event.action) {
        const action = (event.notification.data.actions || []).find((a) => a.action === event.action);
        if (action && action.url) {
            event.waitUntil(clients.openWindow(action.url));
            return;
        }
    }
    if (event.notification.data && event.notification.data.notification_id) {
        trackEvent('clicked', event.notification.data.notification_id);
    }
    event.waitUntil(clients.openWindow(target));
});

self.addEventListener('notificationclose', (event) => {
    if (event.notification.data && event.notification.data.notification_id) {
        trackEvent('dismissed', event.notification.data.notification_id);
    }
});

// --- Message handling (install, badge, offline events) ---
self.addEventListener('message', (event) => {
    if (!event.data) return;
    const msg = event.data;

    if (msg.type === 'INSTALLED') {
        fetch('/pwa/install', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            body: JSON.stringify(msg.data || {}),
        }).then((r) => r.json()).then((res) => {
            if (res.token) storeToken(res.token);
        });
    }

    if (msg.type === 'SET_TOKEN' && msg.token) {
        storeToken(msg.token);
    }

    if (msg.type === 'BADGE') {
        if ('setAppBadge' in self.registration.navigator) {
            self.registration.navigator.setAppBadge(msg.count || 0).catch(() => {});
        }
    }

    if (msg.type === 'QUEUE_SYNC' && CONFIG.backgroundSync) {
        queueSync(msg.actions || []);
    }

    if (msg.type === 'OFFLINE_VISIT') {
        trackUsage('offline_visit', msg.path || '/');
    }

    if (msg.type === 'ONLINE') {
        flushSyncQueue();
    }
});

// --- Background sync ---
let syncQueue = [];

function queueSync(actions) {
    syncQueue = syncQueue.concat(actions);
    saveQueue();
}

async function saveQueue() {
    try {
        const cache = await caches.open('pwa-sync');
        await cache.put('/sync-queue', new Response(JSON.stringify(syncQueue)));
    } catch (e) {}
}

async function loadQueue() {
    try {
        const cache = await caches.open('pwa-sync');
        const res = await cache.match('/sync-queue');
        if (res) syncQueue = await res.json();
    } catch (e) {}
}

async function flushSyncQueue() {
    await loadQueue();
    if (!syncQueue.length) return;
    const token = await getToken();
    try {
        const res = await fetch('/pwa/sync', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            body: JSON.stringify({ actions: syncQueue, token }),
        });
        const result = await res.json();
        if (result.ok !== undefined && result.failed === 0) {
            syncQueue = [];
            await saveQueue();
        }
    } catch (e) {}
}

// --- Analytics ---
async function trackUsage(event, path, extra = {}) {
    const token = await getToken();
    try {
        await fetch('/pwa/usage', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            body: JSON.stringify(Object.assign({ token, event, path }, extra)),
        });
    } catch (e) {}
}

async function trackEvent(event, notificationId) {
    const token = await getToken();
    if (!token) return;
    try {
        await fetch('/push/events', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            body: JSON.stringify({ notification_id: notificationId, token, event }),
        });
    } catch (e) {}
}

async function getToken() {
    try {
        const cache = await caches.open('subscriber-token');
        const response = await cache.match('/push-token');
        if (response) return (await response.text()).trim();
    } catch (e) {}
    return null;
}

async function storeToken(token) {
    try {
        const cache = await caches.open('subscriber-token');
        await cache.put('/push-token', new Response(token));
    } catch (e) {}
}

function getCsrf() {
    // Service worker has no DOM access; read from a stored value
    return '';
}
