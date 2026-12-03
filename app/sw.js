/**
 * سرویس‌ورکر پوسته اپلیکیشن صبا لایو پروف.
 *
 * فقط فایل‌های خود اپلیکیشن کش می‌شوند تا باز شدن برنامه آفلاین سریع باشد.
 * مدل‌های تشخیص چهره/بدن از CDN می‌آیند و آگاهانه کش نمی‌شوند
 * (حجم زیاد و به‌روزرسانی مستقل).
 */

const CACHE = 'saba-proof-v3';

const SHELL = [
  './',
  './index.html',
  './manifest.webmanifest',
  './assets/css/tryon.css',
  './assets/js/app.js',
  './assets/js/engine.js',
  './assets/js/garments.js',
  './assets/js/i18n.js',
  './assets/img/brand-icon.svg',
  './assets/img/icon-192.png',
  './assets/img/icon-512.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  // منابع خارجی (مدل‌ها و بسته MediaPipe) از شبکه خوانده می‌شوند.
  if (url.origin !== self.location.origin) {
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      if (cached) {
        // به‌روزرسانی در پس‌زمینه (stale-while-revalidate).
        fetch(request)
          .then((response) => {
            if (response && response.ok) {
              caches.open(CACHE).then((cache) => cache.put(request, response));
            }
          })
          .catch(() => {});

        return cached;
      }

      return fetch(request).catch(() => caches.match('./index.html'));
    })
  );
});