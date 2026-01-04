/**
 * Service Worker for Movie Streaming Platform PWA
 * Handles caching, offline functionality, and background sync
 */

const CACHE_NAME = 'movie-platform-v1.0.0';
const STATIC_CACHE_NAME = 'movie-platform-static-v1.0.0';
const DYNAMIC_CACHE_NAME = 'movie-platform-dynamic-v1.0.0';

// Files to cache immediately
const STATIC_FILES = [
    '/',
    '/index.php',
    '/assets/css/main.css',
    '/assets/css/admin.css',
    '/assets/js/main.js',
    '/assets/js/admin.js',
    '/assets/images/plyr.svg',
    '/pwa/manifest.json',
    '/pwa/icons/icon-192x192.png',
    '/pwa/icons/icon-512x512.png',
    // External resources
    'https://cdn.plyr.io/3.7.8/plyr.css',
    'https://cdn.plyr.io/3.7.8/plyr.polyfilled.js',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'
];

// Cache patterns for dynamic caching
const CACHE_PATTERNS = {
    images: /\.(jpg|jpeg|png|gif|webp|svg)$/i,
    css: /\.css$/i,
    js: /\.js$/i,
    api: /\/api\//i,
    movies: /\/movie\.php\?id=\d+$/i
};

// Install event - cache static files
self.addEventListener('install', event => {
    console.log('[SW] Installing service worker...');
    
    event.waitUntil(
        Promise.all([
            // Cache static files
            caches.open(STATIC_CACHE_NAME)
                .then(cache => {
                    console.log('[SW] Caching static files');
                    return cache.addAll(STATIC_FILES);
                }),
            
            // Initialize dynamic cache
            caches.open(DYNAMIC_CACHE_NAME)
                .then(cache => {
                    console.log('[SW] Dynamic cache ready');
                })
        ])
        .then(() => {
            console.log('[SW] Service worker installed successfully');
            return self.skipWaiting();
        })
        .catch(error => {
            console.error('[SW] Installation failed:', error);
        })
    );
});

// Activate event - clean up old caches
self.addEventListener('activate', event => {
    console.log('[SW] Activating service worker...');
    
    event.waitUntil(
        Promise.all([
            // Clean up old caches
            caches.keys().then(cacheNames => {
                return Promise.all(
                    cacheNames.map(cacheName => {
                        if (![
                            STATIC_CACHE_NAME,
                            DYNAMIC_CACHE_NAME,
                            CACHE_NAME
                        ].includes(cacheName)) {
                            console.log('[SW] Deleting old cache:', cacheName);
                            return caches.delete(cacheName);
                        }
                    })
                );
            }),
            
            // Claim all clients
            self.clients.claim()
        ])
        .then(() => {
            console.log('[SW] Service worker activated');
        })
    );
});

// Fetch event - handle requests with caching strategies
self.addEventListener('fetch', event => {
    const { request } = event;
    const url = new URL(request.url);
    
    // Skip non-GET requests
    if (request.method !== 'GET') {
        return;
    }
    
    // Skip chrome-extension requests
    if (url.protocol === 'chrome-extension:') {
        return;
    }
    
    // Handle different types of requests
    if (CACHE_PATTERNS.images.test(url.pathname)) {
        event.respondWith(handleImageRequest(request));
    } else if (CACHE_PATTERNS.css.test(url.pathname) || CACHE_PATTERNS.js.test(url.pathname)) {
        event.respondWith(handleStaticAssetRequest(request));
    } else if (CACHE_PATTERNS.api.test(url.pathname)) {
        event.respondWith(handleApiRequest(request));
    } else if (url.pathname === '/' || url.pathname === '/index.php') {
        event.respondWith(handlePageRequest(request));
    } else {
        event.respondWith(handleDynamicRequest(request));
    }
});

// Handle image requests with cache-first strategy
async function handleImageRequest(request) {
    const cache = await caches.open(DYNAMIC_CACHE_NAME);
    const cachedResponse = await cache.match(request);
    
    if (cachedResponse) {
        return cachedResponse;
    }
    
    try {
        const response = await fetch(request);
        if (response.ok) {
            cache.put(request, response.clone());
        }
        return response;
    } catch (error) {
        console.error('[SW] Image fetch failed:', error);
        
        // Return placeholder for failed image requests
        if (request.url.includes('poster') || request.url.includes('backdrop')) {
            return new Response(
                `<svg width="300" height="450" xmlns="http://www.w3.org/2000/svg">
                    <rect width="100%" height="100%" fill="#2f2f2f"/>
                    <text x="50%" y="50%" text-anchor="middle" dy=".3em" fill="#757575" font-family="Arial" font-size="18">
                        Image Not Available
                    </text>
                </svg>`,
                {
                    headers: { 'Content-Type': 'image/svg+xml' }
                }
            );
        }
        
        throw error;
    }
}

// Handle static assets (CSS, JS) with cache-first strategy
async function handleStaticAssetRequest(request) {
    const cache = await caches.open(STATIC_CACHE_NAME);
    const cachedResponse = await cache.match(request);
    
    if (cachedResponse) {
        // Update cache in background
        fetch(request).then(response => {
            if (response.ok) {
                cache.put(request, response);
            }
        }).catch(() => {});
        
        return cachedResponse;
    }
    
    try {
        const response = await fetch(request);
        if (response.ok) {
            cache.put(request, response.clone());
        }
        return response;
    } catch (error) {
        console.error('[SW] Static asset fetch failed:', error);
        throw error;
    }
}

// Handle API requests with network-first strategy
async function handleApiRequest(request) {
    const cache = await caches.open(DYNAMIC_CACHE_NAME);
    
    try {
        const response = await fetch(request);
        if (response.ok) {
            cache.put(request, response.clone());
        }
        return response;
    } catch (error) {
        console.error('[SW] API fetch failed, trying cache:', error);
        const cachedResponse = await cache.match(request);
        
        if (cachedResponse) {
            return cachedResponse;
        }
        
        // Return offline API response
        return new Response(JSON.stringify({
            error: 'Offline',
            message: 'This feature is not available offline'
        }), {
            status: 503,
            headers: { 'Content-Type': 'application/json' }
        });
    }
}

// Handle page requests with network-first strategy
async function handlePageRequest(request) {
    const cache = await caches.open(CACHE_NAME);
    
    try {
        const response = await fetch(request);
        if (response.ok) {
            cache.put(request, response.clone());
        }
        return response;
    } catch (error) {
        console.error('[SW] Page fetch failed, trying cache:', error);
        const cachedResponse = await cache.match(request);
        
        if (cachedResponse) {
            return cachedResponse;
        }
        
        // Return offline page
        return caches.match('/offline.html') || new Response(`
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Offline - Movie Platform</title>
                <style>
                    body {
                        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                        background: #141414;
                        color: #ffffff;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        min-height: 100vh;
                        margin: 0;
                        text-align: center;
                    }
                    .offline-container {
                        max-width: 400px;
                        padding: 2rem;
                    }
                    h1 { color: #e50914; margin-bottom: 1rem; }
                    p { color: #b3b3b3; margin-bottom: 2rem; }
                    .btn {
                        background: #e50914;
                        color: white;
                        padding: 0.75rem 1.5rem;
                        border: none;
                        border-radius: 4px;
                        cursor: pointer;
                        text-decoration: none;
                        display: inline-block;
                    }
                </style>
            </head>
            <body>
                <div class="offline-container">
                    <h1>You're Offline</h1>
                    <p>Check your internet connection and try again.</p>
                    <button class="btn" onclick="window.location.reload()">Try Again</button>
                </div>
            </body>
            </html>
        `, {
            status: 200,
            headers: { 'Content-Type': 'text/html' }
        });
    }
}

// Handle dynamic requests with stale-while-revalidate strategy
async function handleDynamicRequest(request) {
    const cache = await caches.open(DYNAMIC_CACHE_NAME);
    const cachedResponse = await cache.match(request);
    
    // Fetch in background
    const fetchPromise = fetch(request).then(response => {
        if (response.ok) {
            cache.put(request, response.clone());
        }
        return response;
    }).catch(() => {});
    
    // Return cached version immediately if available
    return cachedResponse || fetchPromise;
}

// Handle background sync
self.addEventListener('sync', event => {
    console.log('[SW] Background sync triggered:', event.tag);
    
    if (event.tag === 'background-sync-movies') {
        event.waitUntil(syncMoviesData());
    } else if (event.tag === 'background-sync-cache') {
        event.waitUntil(syncCacheData());
    }
});

// Sync movies data in background
async function syncMoviesData() {
    try {
        console.log('[SW] Syncing movies data...');
        
        // Get pending sync data from IndexedDB
        const db = await openDatabase();
        const transaction = db.transaction(['pendingSync'], 'readonly');
        const store = transaction.objectStore('pendingSync');
        const pendingItems = await store.getAll();
        
        for (const item of pendingItems) {
            try {
                const response = await fetch(item.url, {
                    method: item.method,
                    headers: item.headers,
                    body: item.body
                });
                
                if (response.ok) {
                    // Remove from pending sync
                    const deleteTransaction = db.transaction(['pendingSync'], 'readwrite');
                    const deleteStore = deleteTransaction.objectStore('pendingSync');
                    await deleteStore.delete(item.id);
                }
            } catch (error) {
                console.error('[SW] Sync failed for item:', item, error);
            }
        }
        
        console.log('[SW] Movies data sync completed');
    } catch (error) {
        console.error('[SW] Background sync failed:', error);
    }
}

// Sync cache data in background
async function syncCacheData() {
    try {
        console.log('[SW] Syncing cache data...');
        
        // Clear old cache entries
        const cache = await caches.open(DYNAMIC_CACHE_NAME);
        const requests = await cache.keys();
        
        for (const request of requests) {
            const response = await cache.match(request);
            if (response) {
                const headers = response.headers;
                const date = new Date(headers.get('date') || Date.now());
                const now = new Date();
                const age = now - date;
                
                // Remove cache entries older than 7 days
                if (age > 7 * 24 * 60 * 60 * 1000) {
                    await cache.delete(request);
                }
            }
        }
        
        console.log('[SW] Cache data sync completed');
    } catch (error) {
        console.error('[SW] Cache sync failed:', error);
    }
}

// Push notification handling
self.addEventListener('push', event => {
    console.log('[SW] Push notification received:', event);
    
    const options = {
        body: event.data ? event.data.text() : 'New content available!',
        icon: '/pwa/icons/icon-192x192.png',
        badge: '/pwa/icons/icon-72x72.png',
        vibrate: [200, 100, 200],
        data: {
            dateOfArrival: Date.now(),
            primaryKey: 1
        },
        actions: [
            {
                action: 'explore',
                title: 'Explore',
                icon: '/pwa/icons/icon-72x72.png'
            },
            {
                action: 'close',
                title: 'Close',
                icon: '/pwa/icons/icon-72x72.png'
            }
        ]
    };
    
    event.waitUntil(
        self.registration.showNotification('Movie Platform', options)
    );
});

// Handle notification clicks
self.addEventListener('notificationclick', event => {
    console.log('[SW] Notification clicked:', event);
    
    event.notification.close();
    
    if (event.action === 'explore') {
        event.waitUntil(
            clients.openWindow('/')
        );
    } else if (event.action === 'close') {
        // Just close the notification
        return;
    } else {
        // Default action
        event.waitUntil(
            clients.openWindow('/')
        );
    }
});

// Handle message from main thread
self.addEventListener('message', event => {
    console.log('[SW] Message received:', event.data);
    
    if (event.data && event.data.type) {
        switch (event.data.type) {
            case 'SKIP_WAITING':
                self.skipWaiting();
                break;
                
            case 'GET_VERSION':
                event.ports[0].postMessage({ version: CACHE_NAME });
                break;
                
            case 'CLEAR_CACHE':
                clearCache().then(() => {
                    event.ports[0].postMessage({ success: true });
                });
                break;
                
            case 'PRELOAD_CACHE':
                preloadCache(event.data.urls).then(() => {
                    event.ports[0].postMessage({ success: true });
                });
                break;
        }
    }
});

// Utility functions
async function openDatabase() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('MoviePlatformDB', 1);
        
        request.onerror = () => reject(request.error);
        request.onsuccess = () => resolve(request.result);
        
        request.onupgradeneeded = (event) => {
            const db = event.target.result;
            
            // Create pending sync store
            if (!db.objectStoreNames.contains('pendingSync')) {
                const store = db.createObjectStore('pendingSync', { keyPath: 'id', autoIncrement: true });
                store.createIndex('timestamp', 'timestamp', { unique: false });
            }
        };
    });
}

async function clearCache() {
    const cacheNames = await caches.keys();
    await Promise.all(
        cacheNames.map(cacheName => caches.delete(cacheName))
    );
}

async function preloadCache(urls) {
    const cache = await caches.open(STATIC_CACHE_NAME);
    await cache.addAll(urls);
}

// Periodic background sync (for browsers that support it)
self.addEventListener('periodicsync', event => {
    if (event.tag === 'cache-cleanup') {
        event.waitUntil(cleanupCache());
    }
});

async function cleanupCache() {
    try {
        console.log('[SW] Running periodic cache cleanup...');
        
        const cache = await caches.open(DYNAMIC_CACHE_NAME);
        const requests = await cache.keys();
        
        const maxAge = 7 * 24 * 60 * 60 * 1000; // 7 days
        const now = Date.now();
        
        for (const request of requests) {
            const response = await cache.match(request);
            if (response) {
                const dateHeader = response.headers.get('date');
                if (dateHeader) {
                    const date = new Date(dateHeader).getTime();
                    if (now - date > maxAge) {
                        await cache.delete(request);
                    }
                }
            }
        }
        
        console.log('[SW] Cache cleanup completed');
    } catch (error) {
        console.error('[SW] Cache cleanup failed:', error);
    }
}