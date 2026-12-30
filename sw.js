/* ==========================================================================
   The Big Picture — service worker (sw.js)
   Strategy:
   - HTML navigations: network first, offline page as fallback (never stale).
   - Static assets under /assets/ and the offline page: stale-while-revalidate.
   - Everything else (API, POST): untouched.
   Bump CACHE_VERSION when changing the precache list.
   ========================================================================== */
'use strict';

var CACHE_VERSION = 'tbp-v2';
var STATIC_CACHE = CACHE_VERSION + '-static';
var OFFLINE_URL = 'offline.html';
var PRECACHE = [
    OFFLINE_URL,
    'assets/css/style.css',
    'assets/js/main.js',
    'assets/js/cart.js',
    'assets/img/site/logo-mark.svg',
    'assets/img/site/favicon.svg',
    'assets/img/site/icon-192.png',
    'assets/img/site/icon-512.png',
    'assets/img/site/og-default.png'
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(STATIC_CACHE).then(function (cache) {
            return Promise.all(PRECACHE.map(function (url) {
                return cache.add(new Request(url, { cache: 'reload' })).catch(function () { /* optional asset */ });
            }));
        }).then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(keys.filter(function (key) {
                return key.indexOf(CACHE_VERSION) !== 0;
            }).map(function (key) { return caches.delete(key); }));
        }).then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (request.method !== 'GET') { return; }

    var url = new URL(request.url);
    if (url.origin !== self.location.origin) { return; }

    // Never cache admin, cart, checkout, search or API traffic.
    if (/^\/(admin|cart|checkout|search|api)(\/|$)/.test(url.pathname)) { return; }

    // HTML navigations: network first, then offline page.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).then(function (response) {
                return response;
            }).catch(function () {
                return caches.match(OFFLINE_URL).then(function (cached) {
                    return cached || new Response('<h1>You are offline</h1><p>Reconnect to load The Big Picture.</p>', {
                        status: 503,
                        headers: { 'Content-Type': 'text/html; charset=utf-8' }
                    });
                });
            })
        );
        return;
    }

    // Static assets: stale-while-revalidate.
    if (/^\/assets\//.test(url.pathname) || url.pathname === '/manifest.webmanifest') {
        event.respondWith(
            caches.open(STATIC_CACHE).then(function (cache) {
                return cache.match(request).then(function (cached) {
                    var network = fetch(request).then(function (response) {
                        if (response && response.ok && response.type === 'basic') {
                            cache.put(request, response.clone());
                        }
                        return response;
                    }).catch(function () { return cached; });
                    return cached || network;
                });
            })
        );
    }
});
