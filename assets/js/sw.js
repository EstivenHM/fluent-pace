(function () {
    'use strict';

    var CACHE_VERSION = 'v1';
    var STATIC_CACHE = 'fp-static-' + CACHE_VERSION;
    var PAGES_CACHE = 'fp-pages-' + CACHE_VERSION;
    var QUEUE_DB_NAME = 'fp-offline-queue';
    var QUEUE_DB_VERSION = 1;
    var QUEUE_STORE = 'pending_completions';
    var SYNC_TAG = 'fp-sync-completions';

    var memoryQueue = [];

    function isAdminPath(pathname) {
        return /\/admin(\/|$)/i.test(pathname);
    }

    function isAuthPath(pathname) {
        return /\/(login|register|logout)(\/|$)/i.test(pathname);
    }

    function isStaticAsset(pathname) {
        return /\/assets\/.+\.(css|js|svg|png|jpg|jpeg|webp|woff2?)$/i.test(pathname);
    }

    function isLessonPage(pathname) {
        return /\/lessons\/[^/]+$/i.test(pathname);
    }

    function isLessonCompleteApi(pathname) {
        return /\/api\/lessons\/\d+\/complete$/i.test(pathname);
    }

    function openQueueDb() {
        return new Promise(function (resolve, reject) {
            if (typeof indexedDB === 'undefined') {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            var req = indexedDB.open(QUEUE_DB_NAME, QUEUE_DB_VERSION);
            req.onupgradeneeded = function (event) {
                var db = event.target.result;
                if (!db.objectStoreNames.contains(QUEUE_STORE)) {
                    db.createObjectStore(QUEUE_STORE, { keyPath: 'id', autoIncrement: true });
                }
            };
            req.onsuccess = function () {
                resolve(req.result);
            };
            req.onerror = function () {
                reject(req.error || new Error('Failed to open IndexedDB'));
            };
        });
    }

    function enqueueCompletion(entry) {
        return openQueueDb()
            .then(function (db) {
                return new Promise(function (resolve, reject) {
                    var tx = db.transaction(QUEUE_STORE, 'readwrite');
                    var store = tx.objectStore(QUEUE_STORE);
                    var addReq = store.add(entry);
                    addReq.onsuccess = function () {
                        resolve(addReq.result);
                    };
                    addReq.onerror = function () {
                        reject(addReq.error);
                    };
                    tx.oncomplete = function () {
                        db.close();
                    };
                });
            })
            .catch(function () {
                var fallbackEntry = Object.assign({ id: Date.now() + Math.random() }, entry);
                memoryQueue.push(fallbackEntry);
                return fallbackEntry.id;
            });
    }

    function getQueuedCompletions() {
        return openQueueDb()
            .then(function (db) {
                return new Promise(function (resolve, reject) {
                    var tx = db.transaction(QUEUE_STORE, 'readonly');
                    var store = tx.objectStore(QUEUE_STORE);
                    var req = store.getAll();
                    req.onsuccess = function () {
                        resolve(req.result || []);
                    };
                    req.onerror = function () {
                        reject(req.error);
                    };
                    tx.oncomplete = function () {
                        db.close();
                    };
                });
            })
            .catch(function () {
                return memoryQueue.slice();
            });
    }

    function deleteQueuedCompletion(id) {
        return openQueueDb()
            .then(function (db) {
                return new Promise(function (resolve, reject) {
                    var tx = db.transaction(QUEUE_STORE, 'readwrite');
                    var store = tx.objectStore(QUEUE_STORE);
                    var req = store.delete(id);
                    req.onsuccess = function () {
                        resolve();
                    };
                    req.onerror = function () {
                        reject(req.error);
                    };
                    tx.oncomplete = function () {
                        db.close();
                    };
                });
            })
            .catch(function () {
                memoryQueue = memoryQueue.filter(function (item) {
                    return item.id !== id;
                });
            });
    }

    function notifyClients(payload) {
        return self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clients) {
            clients.forEach(function (client) {
                try {
                    client.postMessage(payload);
                } catch (err) {
                    // Ignore messaging errors for closed clients
                }
            });
        });
    }

    function flushCompletionQueue() {
        return getQueuedCompletions().then(function (items) {
            if (!items || items.length === 0) {
                return;
            }

            return items.reduce(function (chain, item) {
                return chain.then(function () {
                    var headers = {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    };
                    if (item.csrfToken) {
                        headers['X-CSRF-Token'] = item.csrfToken;
                    }

                    return fetch(item.url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: headers,
                        body: item.body
                    }).then(function (response) {
                        if (response.ok || (response.status >= 400 && response.status < 500)) {
                            return deleteQueuedCompletion(item.id).then(function () {
                                return notifyClients({
                                    type: 'FP_SYNC_RESULT',
                                    url: item.url,
                                    ok: response.ok,
                                    status: response.status
                                });
                            });
                        }
                        return undefined;
                    }).catch(function () {
                        // Still offline; keep item queued for next retry
                        return undefined;
                    });
                });
            }, Promise.resolve());
        });
    }

    function staleWhileRevalidate(request) {
        return caches.open(STATIC_CACHE).then(function (cache) {
            return cache.match(request).then(function (cached) {
                var networkFetch = fetch(request)
                    .then(function (response) {
                        if (response && response.ok && response.type === 'basic') {
                            cache.put(request, response.clone());
                        }
                        return response;
                    })
                    .catch(function () {
                        return cached;
                    });

                return cached || networkFetch;
            });
        });
    }

    function networkFirstLesson(request) {
        return caches.open(PAGES_CACHE).then(function (cache) {
            return fetch(request)
                .then(function (response) {
                    if (response && response.ok && response.type === 'basic') {
                        cache.put(request, response.clone());
                    }
                    return response;
                })
                .catch(function () {
                    return cache.match(request).then(function (cached) {
                        if (cached) {
                            return cached;
                        }
                        return new Response(
                            '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sin conexión | Fluent Pace</title></head><body style="font-family:system-ui,sans-serif;padding:2rem;max-width:34rem;margin:0 auto;"><h1>Sin conexión</h1><p>Esta lección aún no está guardada para uso sin conexión. Vuelve a intentarlo cuando recuperes internet.</p></body></html>',
                            {
                                status: 503,
                                statusText: 'Service Unavailable',
                                headers: { 'Content-Type': 'text/html; charset=UTF-8' }
                            }
                        );
                    });
                });
        });
    }

    function handleLessonCompletePost(request) {
        var cloned = request.clone();
        var csrfToken = request.headers.get('X-CSRF-Token') || '';

        return fetch(request).catch(function () {
            return cloned.text().then(function (bodyText) {
                return enqueueCompletion({
                    url: request.url,
                    body: bodyText,
                    csrfToken: csrfToken,
                    queuedAt: Date.now()
                }).then(function () {
                    if (self.registration && 'sync' in self.registration) {
                        self.registration.sync.register(SYNC_TAG).catch(function () {});
                    }
                    return notifyClients({
                        type: 'FP_OFFLINE_QUEUED',
                        url: request.url
                    });
                }).then(function () {
                    return new Response(
                        JSON.stringify({
                            ok: false,
                            queued: true,
                            offline: true,
                            error: 'Sin conexión. Tu progreso quedó en cola y se enviará automáticamente al volver.'
                        }),
                        {
                            status: 503,
                            statusText: 'Service Unavailable',
                            headers: { 'Content-Type': 'application/json; charset=UTF-8' }
                        }
                    );
                });
            });
        });
    }

    self.addEventListener('install', function (event) {
        event.waitUntil(self.skipWaiting());
    });

    self.addEventListener('activate', function (event) {
        var allowedCaches = [STATIC_CACHE, PAGES_CACHE];
        event.waitUntil(
            caches.keys().then(function (keys) {
                return Promise.all(
                    keys
                        .filter(function (key) {
                            return allowedCaches.indexOf(key) === -1;
                        })
                        .map(function (key) {
                            return caches.delete(key);
                        })
                );
            }).then(function () {
                return self.clients.claim();
            })
        );
    });

    self.addEventListener('fetch', function (event) {
        var request = event.request;
        var url;

        try {
            url = new URL(request.url);
        } catch (err) {
            return;
        }

        if (url.origin !== self.location.origin) {
            return;
        }

        if (isAdminPath(url.pathname) || isAuthPath(url.pathname)) {
            return;
        }

        if (request.method === 'POST') {
            if (isLessonCompleteApi(url.pathname)) {
                event.respondWith(handleLessonCompletePost(request));
            }
            return;
        }

        if (request.method !== 'GET') {
            return;
        }

        if (isStaticAsset(url.pathname)) {
            event.respondWith(staleWhileRevalidate(request));
            return;
        }

        if (isLessonPage(url.pathname)) {
            event.respondWith(networkFirstLesson(request));
        }
    });

    self.addEventListener('sync', function (event) {
        if (event.tag === SYNC_TAG) {
            event.waitUntil(flushCompletionQueue());
        }
    });

    self.addEventListener('message', function (event) {
        if (event.data && event.data.type === 'FP_FLUSH_QUEUE') {
            event.waitUntil(flushCompletionQueue());
        }
    });
})();
