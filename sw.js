const CACHE='mis-static-v1';
const ASSETS=['assets/css/app.css','assets/js/app.js','assets/icons/med-logo.svg','manifest.webmanifest'];
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(ASSETS))));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k!==CACHE).map(k=>caches.delete(k))))));
self.addEventListener('fetch',e=>{const u=new URL(e.request.url);if(e.request.method!=='GET'||u.pathname.includes('/storage/')||u.pathname.includes('/actions/')||u.pathname.endsWith('.php'))return;if(ASSETS.some(a=>u.pathname.endsWith(a.replace(/^\//,''))))e.respondWith(caches.match(e.request).then(r=>r||fetch(e.request)));});
