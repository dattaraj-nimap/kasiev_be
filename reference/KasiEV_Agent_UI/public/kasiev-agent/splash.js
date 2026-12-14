'use strict';
function showAppSplash(){
 const agentApp=Boolean(document.getElementById('agent-main'));
 if(!agentApp&&location.hash!=='#driver')return;
 if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 const key=agentApp?'kasi-agent-splash':'kasi-driver-splash';
 try{
  if(sessionStorage.getItem(key))return;
  sessionStorage.setItem(key,'1');
 }catch{}
 const splash=document.createElement('div');
 splash.className='app-splash';
 splash.setAttribute('aria-hidden','true');
 const mark=document.createElement('img');
 mark.src='brand.webp';
 mark.alt='';
 splash.append(mark);
 document.body.append(splash);
 splash.addEventListener('animationend',()=>splash.remove(),{once:true});
 setTimeout(()=>splash.remove(),1000);
}
document.addEventListener('DOMContentLoaded',showAppSplash,{once:true});
window.addEventListener('hashchange',showAppSplash);
