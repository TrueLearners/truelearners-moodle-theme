(() => {
 'use strict';
 const start = async () => {
  const root = document.getElementById('tl-clerk'); if (!root) return;
  const status = document.getElementById('tl-clerk-status');
  const button = document.getElementById('tl-clerk-continue');
  try {
   const ui = document.createElement('script');
   ui.crossOrigin = 'anonymous'; ui.async = true; ui.src = root.dataset.ui;
   await new Promise((resolve, reject) => {ui.onload = resolve; ui.onerror = reject; document.head.append(ui);});
   const script = document.createElement('script');
   script.crossOrigin = 'anonymous'; script.async = true; script.src = root.dataset.sdk;
   script.dataset.clerkPublishableKey = root.dataset.key;
   await new Promise((resolve, reject) => {script.onload = resolve; script.onerror = reject; document.head.append(script);});
   await window.Clerk.load({ui: {ClerkUI: window.__internal_ClerkUICtor}});
   const consent=root.dataset.consent==='1';
   const update = () => {
    const signedIn = Boolean(window.Clerk.session);
    button.hidden = consent || !signedIn;
    if(consent && signedIn) return;
    status.textContent = signedIn ? 'Clerk is signed in. Verify this identity to continue.' : 'Sign in to your Clerk account to continue.';
   };
   if (!window.Clerk.session) window.Clerk.mountSignIn(document.getElementById('tl-clerk-signin'), {
    routing: 'hash', forceRedirectUrl: consent?location.href:root.dataset.return, fallbackRedirectUrl: consent?location.href:root.dataset.return
   });
   window.Clerk.addListener(update); update();
   const verify=async () => {
    if(button.disabled)return;
    button.disabled = true; status.textContent = 'Verifying your Clerk identity…';
    try {
     const token = await window.Clerk.session.getToken({skipCache: true});
     const response = await fetch(root.dataset.verify, {method:'POST', credentials:'same-origin',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:new URLSearchParams({token, nonce:root.dataset.nonce, sesskey:root.dataset.sesskey})});
     const result = await response.json();
     if(consent && response.ok && result.linked) {
      status.textContent='';
      window.Clerk.mountOAuthConsent(document.getElementById('tl-clerk-signin'),{});
      return;
     }
     if (!response.ok || !result.url) throw new Error('Verification failed. Sign in again or use Moodle login.');
     const target = new URL(result.url, location.origin);
     if (target.origin !== location.origin) throw new Error('Unexpected sign-in destination');
     location.assign(target.href);
    } catch (_) {status.textContent = 'Verification failed. Sign in again, check the configured Clerk origin, or use Moodle login.'; button.disabled = false;}
   };
   button.addEventListener('click',verify);
   if(consent) {
    const initial=window.Clerk.session?.id;
    if(initial) await verify();
    window.Clerk.addListener(({session})=>{if(session?.id!==initial)location.reload();});
   }
  } catch (_) {status.textContent = 'Clerk could not load. Your existing Moodle login is still available.';}
 };
 if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',start,{once:true}); else start();
})();
