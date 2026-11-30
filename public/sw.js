const CACHE_PREFIX = 'redil-pwa-';
const CACHE_NAME = `${CACHE_PREFIX}v6`;
const FAVICON = '/assets/img/favicon/logo_crecer.ico';
const NOTIFICATIONS_URL = new URL('/notificaciones', self.location.origin).href;

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.add(FAVICON))
      .catch(() => undefined)
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys()
      .then(names => Promise.all(names
        .filter(name => name.startsWith(CACHE_PREFIX) && name !== CACHE_NAME)
        .map(name => caches.delete(name))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const { method, mode, url } = event.request;

  if (mode === 'navigate' || method !== 'GET' || url !== new URL(FAVICON, self.location.origin).href) {
    return;
  }

  event.respondWith(caches.open(CACHE_NAME)
    .then(cache => cache.match(event.request))
    .catch(() => undefined)
    .then(response => response || fetch(event.request)));
});

function notificationUrl(value) {
  if (typeof value !== 'string' || !value.trim()) {
    return NOTIFICATIONS_URL;
  }

  try {
    const url = new URL(value, self.location.origin);

    if (url.origin === self.location.origin
      && url.protocol === self.location.protocol
      && !url.username
      && !url.password) {
      return url.href;
    }
  } catch {
    return NOTIFICATIONS_URL;
  }

  return NOTIFICATIONS_URL;
}

function notificationText(primary, legacy, fallback) {
  return [primary, legacy].find(value => typeof value === 'string' && value.trim()) ?? fallback;
}

self.addEventListener('push', event => {
  let payload = {};

  try {
    payload = event.data?.json() ?? {};
  } catch {
    // Un aviso de una versión anterior puede llegar sin JSON.
  }

  const title = notificationText(payload.title, payload.titulo, 'REDIL CLOUD');
  const actions = Array.isArray(payload.actions)
    ? payload.actions.filter(action => action?.action === 'view_action' && typeof action.title === 'string')
      .map(action => ({ action: action.action, title: action.title }))
    : [];

  event.waitUntil(self.registration.showNotification(title, {
    body: notificationText(payload.body, payload.mensaje, 'Nueva notificación'),
    icon: '/pwa-icon.png',
    badge: '/pwa-icon.png',
    data: { url: notificationUrl(payload.data?.url ?? payload.url) },
    actions,
  }));
});

self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(self.clients.openWindow(notificationUrl(event.notification.data?.url)));
});
