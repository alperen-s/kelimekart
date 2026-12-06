// KelimeKart servis çalışanı: kilit ekranı kelime bildirimleri
const V='kk-sw-1';
self.addEventListener('install',e=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
async function lockApi(body){const sub=await self.registration.pushManager.getSubscription();if(!sub)return null;
 const r=await fetch('lock.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({endpoint:sub.endpoint},body))});return r.json()}
self.addEventListener('push',e=>{e.waitUntil((async()=>{
 let w=null;try{const r=await lockApi({a:'next'});w=r&&r.w}catch(err){}
 if(!w)return self.registration.showNotification('KelimeKart',{body:'Kelime zamanı! Birkaç kartı tekrar et 📚',icon:'icon-192.png',badge:'badge.png',tag:'kk',data:{}});
 const body='🤔 Anlamını hatırla, sonra aşağı kaydır…\n\n➜ '+w.tr+(w.ex?'\n\n“'+w.ex+'”':'');
 return self.registration.showNotification(w.w,{body,icon:'icon-192.png',badge:'badge.png',tag:'kk',renotify:true,data:{id:w.id},
  actions:[{action:'ok',title:'✅ Biliyorum'},{action:'no',title:'❌ Bilmiyorum'}]});
})())});
self.addEventListener('notificationclick',e=>{const n=e.notification;n.close();
 if(e.action==='ok'||e.action==='no'){e.waitUntil(lockApi({a:'grade',id:n.data.id,ok:e.action==='ok'}).catch(()=>{}));return}
 e.waitUntil((async()=>{const cs=await self.clients.matchAll({type:'window',includeUncontrolled:true});for(const c of cs){if('focus' in c)return c.focus()}return self.clients.openWindow('./')})());
});
