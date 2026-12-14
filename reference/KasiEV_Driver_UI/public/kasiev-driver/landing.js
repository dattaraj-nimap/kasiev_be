'use strict';

let showcaseApp = 'driver';
let demoSelected = false;
const landingText = (sw,en,fr) => [sw,en,fr][['sw','en','fr'].indexOf(state.language)];
function showcaseSelector(){
 return '<div class="features app-picker"><button type="button" data-showcase="driver" aria-pressed="true">'+icon('vehicle')+landingText('Programu ya Dereva','Driver app','Application Conducteur')+'</button></div>';
}
function showcaseDevice(){
 const driver=showcaseApp==='driver';
 const label=driver?landingText('Programu ya Dereva','Driver app','Application Conducteur'):landingText('Programu ya Wakala','Agent app','Application Agent');
 const query='lang='+state.language+(demoSelected?'&demo=1':'');
 const url='./?embedded=1&'+query+'#driver';
 const full='./?'+query+'#driver';
 return '<div class="phone-preview live-phone"><div class="device-camera" aria-hidden="true"></div><iframe title="'+label+'" src="'+url+'"></iframe><div class="device-home" aria-hidden="true"></div></div><a class="landing-outline full-app" href="'+full+'" target="_blank" rel="noopener">'+landingText('Fungua skrini nzima','Open full app','Ouvrir en plein écran')+icon('chevron')+'</a>';
}
const landingButton = (text, style='launch', target='login') => '<button type="button" class="'+style+'" data-landing="'+target+'">'+text+(target==='login'?icon('chevron'):'')+'</button>';
function landingHeader(){
 return '<a class="landing-logo" href="./" aria-label="KasiEV"><img class="brand" src="brand.webp" alt="Kasi EV, powered by ENERSCI Ltd"></a><nav class="landing-nav" aria-label="'+landingText('Urambazaji','Landing navigation','Navigation')+'">'+landingButton(landingText('Programu','The app','L’application'),'landing-link','experience')+landingButton(landingText('Jinsi inavyofanya kazi','How it works','Fonctionnement'),'landing-link','journey')+landingButton(t('help'),'landing-link','questions')+'</nav>';
}
function renderLanding(){
 const steps=[
  [landingText('Ingia kwa simu na PIN','Sign in with your phone and PIN','Connectez-vous avec votre téléphone et votre code PIN'),t('loginIntro'),'home'],
  [landingText('Hakiki awamu yako','Review your instalment','Vérifiez votre échéance'),landingText('Angalia kiasi, tarehe ya mwisho na njia ya malipo.','Check the amount, due date and payment method.','Vérifiez le montant, la date limite et le moyen de paiement.'),'payments'],
  [landingText('Hifadhi risiti yako','Keep your receipt','Conservez votre reçu'),landingText('Pakua risiti baada ya uthibitisho na ufuatilie maendeleo.','Download your receipt after confirmation and track your progress.','Téléchargez le reçu après confirmation et suivez votre progression.'),'lease']
 ];
 return `<div class="landing"><section class="landing-hero">
 <img class="landing-photo" src="mobility.webp" alt="" fetchpriority="high">
 <div class="landing-wrap hero-layout"><div class="hero-copy"><p class="landing-kicker"><span></span> ${landingText('Programu za KasiEV · Tanzania','KasiEV apps · Tanzania','Applications KasiEV · Tanzanie')}</p>
 <h1>${landingText('Endesha leo.<br><em>Miliki kesho.</em>','Drive today.<br><em>Own tomorrow.</em>','Roulez aujourd’hui.<br><em>Devenez propriétaire demain.</em>')}</h1>
 <p class="landing-intro">${landingText('Fuatilia awamu za gari lako la umeme, lipa, pakua risiti na ujue hatua inayofuata kuelekea umiliki.','Follow your EV instalments, make payments, download receipts, and see your next step toward ownership.','Suivez les échéances de votre véhicule électrique, payez, téléchargez vos reçus et découvrez la prochaine étape vers la propriété.')}</p>
 <div id="showcase-selector">${showcaseSelector()}</div></div>
 <section id="experience" class="device-stage" aria-label="${landingText('Onyesho la programu','Interactive app demo','Démo interactive')}">${showcaseDevice()}</section></div>
 <div class="landing-wrap hero-meta"><span>${icon('lease')} ${landingText('Ukodishaji hadi umiliki','Lease-to-own','Location avec option d’achat')}</span><span>${icon('payments')} M-Pesa · Airtel Money · Mixx by Yas</span></div>
 </section>
 <aside class="landing-wrap portal-path"><div>${icon('lease')}<div><strong>${t('webPortal')}</strong><p>${t('webPortalText')}</p></div></div><a href="https://malimwendo.yatinkanekar.chatgpt.site/" class="landing-outline">${t('openWeb')} ${icon('chevron')}</a></aside>
 <section id="journey" class="landing-wrap landing-journey"><p class="landing-kicker"><span></span> ${landingText('Jinsi inavyofanya kazi','How it works','Fonctionnement')}</p><h2>${landingText('Anza kwa hatua tatu.','Get started in three steps.','Commencez en trois étapes.')}</h2><ol>${steps.map(([title,desc,glyph])=>`<li><span class="step-icon">${icon(glyph)}</span><h3>${title}</h3><p>${desc}</p></li>`).join('')}</ol></section>
 <section id="questions" class="landing-wrap landing-end"><div><p class="landing-kicker"><span></span> ${t('help')}</p><h2>${landingText(...faqHeading)}</h2></div>${faqList(['sw','en','fr'].indexOf(state.language))}</section>
 <footer class="landing-wrap landing-foot"><span>KasiEV by ENERSCI</span>${landingButton(landingText('Fungua programu ya Dereva','Open Driver app','Ouvrir l’application conducteur'))}</footer></div>`;
}
document.addEventListener('click',event=>{
 const selector=event.target.closest('[data-showcase]');
 if(selector){
  {
   demoSelected=true;
   showcaseApp=selector.dataset.showcase;
   const focusSelector=selector.hasAttribute('data-agent-app')?'[data-agent-app]':'[data-showcase="'+showcaseApp+'"]:not([data-agent-app])';
   $('showcase-selector').innerHTML=showcaseSelector();
   $('showcase-selector').querySelector(focusSelector)?.focus({preventScroll:true});
   $('experience').innerHTML=showcaseDevice();
  }
  if(matchMedia('(max-width:760px)').matches && !selector.hasAttribute('data-agent-app'))$('experience').scrollIntoView({block:'start'});
  return;
 }
 const navigation=event.target.closest('[data-landing]');
 if(!navigation)return;
 const target=navigation.dataset.landing;
 if(target==='login'||target==='landing'){
  if(target==='login'&&signedIn){page='home';openApp();}
  else if(target==='login')openApp();
  else if(driverRouteBase)location.assign(driverRouteBase);
  else location.hash='';
  return;
 }
 const section=$(target);
 if(section){
  section.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});
  section.tabIndex=-1;
  section.focus({preventScroll:true});
 }
});
