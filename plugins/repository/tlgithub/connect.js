/* SPDX-License-Identifier: GPL-3.0-or-later */
(()=>{
function init(){
 const form=document.getElementById('github-poll'),status=document.getElementById('github-status');
 let timer,busy=false,finished=false;
 function connected(){
  finished=true;clearTimeout(timer);
  if(status)status.textContent='GitHub connected. Loading your repositories in the file picker…';
  if(form)form.hidden=true;
  try{
   const parent=window.opener;
   const picker=parent&&!parent.closed&&parent.location.origin===location.origin&&parent.M?.core_filepicker?.active_filepicker;
   const repoid=Number(document.querySelector('[name=repo_id]')?.value);
   if(picker&&(!repoid||Number(picker.active_repo?.id)===repoid)){
    picker.list({repo_id:repoid});parent.focus();window.close();return;
   }
  }catch(error){console.warn('GitHub connected; file picker must be reopened.',error);}
  if(status)status.textContent='GitHub connected successfully. Close this window and select GitHub releases again in the file picker.';
 }
 if(document.getElementById('github-connected')){connected();return;}
 if(!form)return;
 function schedule(seconds){clearTimeout(timer);if(!finished)timer=setTimeout(poll,Math.max(5,Number(seconds)||5)*1000);}
 async function poll(){
  if(finished||busy)return;
  busy=true;
  try{
   const body=new URLSearchParams(new FormData(form));body.set('ajax','1');
   const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),35000);
   let response;try{response=await fetch(form.getAttribute('action')||location.href,{method:'POST',body,credentials:'same-origin',headers:{Accept:'application/json'},signal:controller.signal});}finally{clearTimeout(timeout);}
   if(!response.ok||response.redirected)throw Error('Connection request failed or Moodle session expired');
   const data=await response.json();status.textContent=data.message;
   if(data.status==='connected'){connected();return;}
   if(data.status==='expired'||data.status==='failed'){
    finished=true;
    const restart=document.createElement('a');restart.href=location.pathname+'?repo_id='+encodeURIComponent(body.get('repo_id'));restart.textContent='Start a new connection';form.replaceWith(restart);return;
   }
   schedule(data.interval);
  }catch(error){status.textContent='Could not check GitHub just now. Retrying… If your Moodle session expired, close this window, sign in, and reconnect.';schedule(10);}
  finally{busy=false;}
 }
 form.addEventListener('submit',e=>{e.preventDefault();clearTimeout(timer);poll();});
 addEventListener('focus',()=>{clearTimeout(timer);poll();});
 document.addEventListener('visibilitychange',()=>{if(!document.hidden){clearTimeout(timer);poll();}});
 addEventListener('pageshow',()=>{if(!finished){clearTimeout(timer);poll();}});
 addEventListener('pagehide',()=>clearTimeout(timer));
 schedule(form.dataset.interval);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
