const version='chiapetta-public-1';
const offline='/mobile/offline.html';
self.addEventListener('install',event=>event.waitUntil((async()=>{
    const response=await fetch(offline,{credentials:'omit',cache:'reload'});
    if(!response.ok||response.redirected)throw Error('Offline page unavailable');
    await (await caches.open(version)).put(offline,response);
})()));
self.addEventListener('activate',event=>event.waitUntil((async()=>{
    for(const name of await caches.keys())if(name.startsWith('chiapetta-public-')&&name!==version)await caches.delete(name);
    await self.clients.claim();
})()));
self.addEventListener('message',event=>{if(event.data==='activate')self.skipWaiting()});
self.addEventListener('fetch',event=>{
    const request=event.request;
    if(request.mode!=='navigate'||request.method!=='GET'||new URL(request.url).origin!==location.origin)return;
    event.respondWith(fetch(request).catch(async()=> (await caches.open(version)).match(offline)));
});
