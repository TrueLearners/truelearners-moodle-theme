'use strict';
const CACHE='tlpwa-shell-2026122801';
const SHELL=['/local/tlpwa/offline.php','/local/tlpwa/assets/pocket.css','/local/tlpwa/assets/pocket.js','/local/tlpwa/assets/vault.js','/local/tlpwa/assets/icon-192.png'].map(p=>BASE+p);
self.addEventListener('install',e=>{if(ENABLED)e.waitUntil(caches.open(CACHE).then(c=>c.addAll(SHELL)));});
self.addEventListener('activate',e=>e.waitUntil((async()=>{for(const k of await caches.keys())if(k.startsWith('tlpwa-shell-')&&(k!==CACHE||!ENABLED))await caches.delete(k);if(!ENABLED){await self.registration.unregister();return;}await self.clients.claim();})()));
self.addEventListener('fetch',e=>{const u=new URL(e.request.url);if(!ENABLED||e.request.method!=='GET'||u.origin!==self.location.origin)return;
 if(SHELL.includes(u.pathname)&&!u.search){e.respondWith(caches.open(CACHE).then(async c=>(await c.match(u.pathname))||fetch(e.request)));return;}
 // Everything authenticated, OAuth, APIs, meeting launches and files remains network-only.
 if(e.request.mode==='navigate'&&u.pathname.startsWith(BASE+'/')&&!/\/(?:login|auth|webservice|repository)\/|\/mod\/(?:quiz|assign|truelearnerszoom)\/|\/local\/tlentry\//.test(u.pathname))e.respondWith(fetch(e.request).catch(()=>caches.open(CACHE).then(c=>c.match(BASE+'/local/tlpwa/offline.php'))));
});
