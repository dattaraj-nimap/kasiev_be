'use strict';
const $ = id => document.getElementById(id);
const copy = {
 home:['Mwanzo','Home','Accueil'], payments:['Malipo','Payments','Paiements'], lease:['Mkataba','Lease','Contrat'], alerts:['Arifa','Alerts','Alertes'], help:['Msaada','Help','Aide'],
 greeting:['Habari, Amina','Hello, Amina','Bonjour, Amina'], driver:['Dereva','Driver','Conductrice'], due:['Kiasi cha kulipa sasa','Amount due now','Montant dû maintenant'], dueDate:['Tarehe ya mwisho','Due date','Date limite'], nextDue:['Malipo yanayofuata','Next payment','Prochain paiement'], pay:['Lipa sasa','Pay now','Payer'], current:['Hakuna deni lililochelewa','No overdue balance','Aucun retard'], overdue:['Malipo yamechelewa','Payment overdue','Paiement en retard'], progress:['Safari ya umiliki','Ownership journey','Parcours vers la propriété'], view:['Angalia','View','Voir'], paid:['Imelipwa','Paid','Payé'], remaining:['Salio la mkataba','Remaining lease balance','Solde du contrat'], installments:['Awamu zilizolipwa','Instalments paid','Échéances réglées'], quick:['Ufikiaji wa haraka','Quick access','Accès rapide'], schedule:['Ratiba','Schedule','Échéancier'], receipts:['Risiti','Receipts','Reçus'], vehicle:['Gari langu','My vehicle','Mon véhicule'], history:['Historia ya malipo','Payment activity','Historique des paiements'], demo:['Onyesho · Hakuna malipo halisi','Demo · No real payments','Démo · Aucun paiement réel'], method:['Njia ya malipo','Payment method','Mode de paiement'], amount:['Kiasi (TZS)','Amount (TZS)','Montant (TZS)'], review:['Hakiki malipo','Review payment','Vérifier le paiement'], confirm:['Jaribu malipo','Simulate payment','Simuler le paiement'], outcome:['Matokeo ya onyesho','Demo outcome','Résultat de simulation'], success:['Imethibitishwa','Confirmed','Confirmé'], pending:['Inasubiri uthibitisho','Awaiting confirmation','En attente de confirmation'], failed:['Imeshindikana','Failed','Échec'], settled:['Malipo yamepokelewa','Payment received','Paiement reçu'], paymentError:['Jaribio limeshindikana. Unaweza kujaribu tena.','Payment failed. You can try again.','Le paiement a échoué. Vous pouvez réessayer.'], pendingInfo:['Salio litabadilika baada ya uthibitisho.','Your balance updates after confirmation.','Le solde sera mis à jour après confirmation.'], download:['Pakua risiti','Download receipt','Télécharger le reçu'], ref:['Kumbukumbu','Reference','Référence'], delivered:['Gari limekabidhiwa','Vehicle handed over','Véhicule remis'], active:['Malipo ya mkataba yanaendelea','Lease payments underway','Contrat en cours de remboursement'], cleared:['Salio limelipwa','Balance cleared','Solde réglé'], transfer:['Uhakiki na uhamisho wa umiliki','Clearance and ownership transfer','Validation et transfert de propriété'], transferInfo:['Wakala atathibitisha malipo na nyaraka kabla ya uhamisho.','Your Agent verifies payments and documents before transfer.','Votre agent vérifie les paiements et documents avant le transfert.'], contract:['Maelezo ya mkataba','Lease details','Détails du contrat'], duration:['Miezi 24','24 months','24 mois'], total:['Jumla ya mkataba','Total lease amount','Montant total du contrat'], regular:['Awamu ya kila mwezi','Monthly instalment','Échéance mensuelle'], notification:['Kikumbusho cha malipo','Payment reminder','Rappel de paiement'], reminder:['Angalia kiasi cha sasa na tarehe ya mwisho.','Check the current amount and due date.','Consultez le montant actuel et la date limite.'], welcome:['Karibu KasiEV','Welcome to KasiEV','Bienvenue chez KasiEV'], welcomeText:['Taarifa za gari na mkataba wako zinapatikana hapa.','Your vehicle and lease details are available here.','Retrouvez ici votre véhicule et votre contrat.'], mark:['Weka zote kuwa zimesomwa','Mark all as read','Tout marquer comme lu'], contact:['Wasiliana na wakala','Contact your Agent','Contacter votre agent'], request:['Tuma ombi la msaada','Submit a support request','Envoyer une demande d’assistance'], topic:['Mada','Topic','Sujet'], message:['Ujumbe','Message','Message'], send:['Hifadhi ombi la majaribio','Save demo request','Enregistrer la demande de démo'], saved:['Ombi limehifadhiwa kwenye kifaa hiki.','Request saved on this device.','Demande enregistrée sur cet appareil.'], status:['Hali','Status','Statut'], open:['Wazi','Open','Ouverte'], agent:['Wakala wako','Your Agent','Votre agent'], close:['Funga','Close','Fermer'], back:['Rudi','Back','Retour'], pendingBlock:['Subiri uthibitisho wa malipo yaliyopo.','Wait for your existing payment to be confirmed.','Attendez la confirmation du paiement en cours.'], resolve:['Thibitisha malipo ya majaribio','Confirm demo payment','Confirmer le paiement de démo'], issue:['Tatizo la gari','Vehicle issue','Problème de véhicule'], other:['Nyingine','Other','Autre'], offline:['Hakuna muunganisho wa intaneti','You’re offline','Vous êtes hors ligne'], support:['Maombi ya msaada','Support requests','Demandes d’assistance'], noDue:['Hakuna malipo yanayodaiwa kwa sasa','Nothing due right now','Aucun montant dû actuellement'], range:['Weka kiasi halali kisichozidi kinachodaiwa.','Enter a valid amount up to the amount due.','Saisissez un montant valide inférieur ou égal au montant dû.'], noReceipts:['Hakuna risiti zilizothibitishwa.','No confirmed receipts yet.','Aucun reçu confirmé.'], next:['Inayofuata','Upcoming','À venir'], dueState:['Inadaiwa','Due','À payer'], partial:['Imelipwa sehemu','Partially paid','Partiellement payé'], vehicleInfo:['Taarifa za makabidhiano','Handover details','Détails de remise'], plate:['Namba ya usajili','Registration','Immatriculation'], model:['Aina ya gari','Vehicle model','Modèle du véhicule'], phoneDemo:['Maelezo ya wakala ya mfano','Sample Agent contact','Exemple de contact agent'], payIntro:['Chagua kiasi na njia ya malipo.','Choose an amount and payment method.','Choisissez le montant et le mode de paiement.'], receipt:['Risiti ya malipo','Payment receipt','Reçu de paiement'], summary:['Muhtasari wa mkataba','Lease summary','Résumé du contrat'], date:['Tarehe','Date','Date'], paymentDemo:['Onyesho la malipo','Payment simulation','Simulation de paiement']
};
Object.assign(copy,{
 gateway:['Lango la majaribio','Demo gateway','Passerelle de démonstration'], cardPay:['Kadi','Card','Carte'],
 incident:['Ripoti tukio','Report an incident','Signaler un incident'], breakdown:['Hitilafu','Breakdown','Panne'], accident:['Ajali','Accident','Accident'], theft:['Wizi','Theft','Vol'],
 location:['Mahali','Location','Lieu'], when:['Tarehe na saa za Tanzania','Tanzania date and time','Date et heure de Tanzanie'], photo:['Picha ya hiari (hadi MB 1)','Optional photo (up to 1 MB)','Photo facultative (1 Mo max.)'],
 draft:['Rasimu','Draft','Brouillon'], saveDraft:['Hifadhi rasimu','Save draft','Enregistrer le brouillon'], draftSaved:['Rasimu imehifadhiwa kwenye kifaa hiki.','Draft saved on this device.','Brouillon enregistré sur cet appareil.'],
 badPhoto:['Chagua picha ya JPEG, PNG au WebP isiyozidi MB 1.','Choose a JPEG, PNG or WebP photo up to 1 MB.','Choisissez une photo JPEG, PNG ou WebP de 1 Mo maximum.'],
 attachmentError:['Rasimu haikuhifadhiwa.','This device could not save the draft.','Cet appareil n’a pas pu enregistrer le brouillon.'],
 received:['Malipo yamethibitishwa. Risiti inapatikana.','Payment confirmed. Your receipt is ready.','Paiement confirmé. Votre reçu est disponible.'], vin:['Namba ya chasi','Chassis number','Numéro de châssis'],
 agreement:['Mkataba wa mfano','Sample agreement','Exemple de contrat']
});
Object.assign(copy,{
 login:['Ingia','Sign in','Connexion'], signout:['Ondoka','Sign out','Déconnexion'], phone:['Nambari ya simu','Mobile number','Numéro de téléphone'], pin:['PIN ya tarakimu 4','4-digit PIN','Code PIN à 4 chiffres'],
 loginIntro:['Angalia malipo, gari na mkataba wako.','View your payments, vehicle and lease.','Consultez vos paiements, votre véhicule et votre contrat.'], demoLogin:['Akaunti ya dereva ya majaribio','Demo driver account','Compte conducteur de démonstration'], useDemo:['Jaza taarifa za majaribio','Use demo details','Utiliser les identifiants de démo'],
 phoneError:['Weka nambari halali ya simu ya Tanzania.','Enter a valid Tanzanian mobile number.','Saisissez un numéro mobile tanzanien valide.'],
 pinError:['Weka PIN yenye tarakimu 4.','Enter a 4-digit PIN.','Saisissez un code PIN à 4 chiffres.'],
 credentials:['Tumia nambari ya simu na PIN za majaribio.','The phone number or PIN is incorrect. Use the demo details below.','Le numéro ou le code PIN est incorrect. Utilisez les identifiants de démo ci-dessous.'],
 signedIn:['Umeingia kwenye akaunti ya majaribio.','Signed in to the demo account.','Connexion au compte de démonstration réussie.'],
 signedOut:['Umetoka kwenye akaunti.','You’re signed out.','Vous êtes déconnecté.'],
 receiptError:['Risiti haikupakuliwa. Jaribu tena.','The receipt could not be downloaded. Try again.','Le téléchargement du reçu a échoué. Réessayez.'],
 pdf:['Pakua risiti ya PDF','Download PDF receipt','Télécharger le reçu PDF'], pdfNote:['Risiti ya majaribio. Hakuna malipo halisi yaliyofanyika.','Demo receipt. No real payment was processed.','Reçu de démonstration. Aucun paiement réel n’a été effectué.'],
 after:['Kiasi kitakachobaki baada ya uthibitisho','Amount still due after confirmation','Montant restant dû après confirmation'], paidAmount:['Kiasi kilicholipwa','Amount paid','Montant payé'], statusDetail:['Matokeo ya malipo','Payment result','Résultat du paiement'],
 missing:['Jaza sehemu hii.','Complete this field.','Renseignez ce champ.'], invalidChoice:['Chagua chaguo halali.','Select a valid option.','Choisissez une option valide.'],
 messageError:['Andika ujumbe wa herufi 5 hadi 400.','Enter a message of 5 to 400 characters.','Saisissez un message de 5 à 400 caractères.'],
 locationError:['Andika mahali pa tukio (hadi herufi 100).','Enter the incident location (up to 100 characters).','Indiquez le lieu de l’incident (100 caractères maximum).'],
 timeError:['Weka tarehe na saa halali zisizo za baadaye.','Enter a valid date and time that isn’t in the future.','Saisissez une date et une heure valides, sans date future.'],
 storageError:['Mabadiliko hayakuhifadhiwa. Jaribu tena.','Your changes couldn’t be saved. Try again.','Les modifications n’ont pas été enregistrées. Réessayez.']
});
const paths = {home:'<path d="m3 10 9-7 9 7v10H3z"/><path d="M9 20v-6h6v6"/>',payments:'<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20m-15 5h3"/>',lease:'<path d="M5 3h10l4 4v14H5zm9 0v5h5M8 12h8m-8 4h8"/>',alerts:'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>',help:'<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.6 2.6 0 1 1 4.1 2.1c-1.2.8-1.6 1.2-1.6 2.4m0 3h.01"/>',schedule:'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-14 5h3m4 0h3"/>',vehicle:'<path d="m4 12 2-5c.3-.7 1-1 2-1h8c1 0 1.7.3 2 1l2 5m-16 0h16c.6 0 1 .5 1 1v5H3v-5c0-.5.4-1 1-1m1 6v2m14-2v2M6 15h2m8 0h2"/>',chevron:'<path d="m9 6 6 6-6 6"/>'};
const icon = name => '<svg viewBox="0 0 24 24" aria-hidden="true">'+paths[name]+'</svg>';
const key = 'malimwendo-driver-v1';
const initial = {language:'sw', transactions:[], seen:[], tickets:[]};
let state;
try {state = {...initial,...JSON.parse(localStorage.getItem(key))};} catch {state = {...initial};}
const driverRouteBase=document.querySelector('meta[name="kasiev-route-base"]')?.content;
const driverEntry=document.querySelector('meta[name="kasiev-entry"]')?.content;
if(driverEntry&&driverEntry!=='showcase'&&location.hash!=='#driver')history.replaceState(null,'',location.pathname+location.search+'#driver');
let page = ['home','payments','lease','alerts','help'].includes(driverEntry)?driverEntry:'home', draft, timer;
const demoPhone = '+255700000048', demoPin = '1048';
const sessionKey = 'malimwendo-driver-session';
let signedIn = false;
try {signedIn = sessionStorage.getItem(sessionKey)==='yes';} catch {}
function setSession(active){
 signedIn=active;
 try {if(active)sessionStorage.setItem(sessionKey,'yes');else sessionStorage.removeItem(sessionKey);} catch {}
}
function persist(updated){
 try {localStorage.setItem(key,JSON.stringify(updated));state=updated;return true;}
 catch {return false;}
}

const store = () => {try {localStorage.setItem(key,JSON.stringify(state));} catch {}};
const t = name => copy[name][['sw','en','fr'].indexOf(state.language)];
const locale = () => ({sw:'sw-TZ',en:'en-TZ',fr:'fr-FR'}[state.language]);
const number = value => new Intl.NumberFormat(locale()).format(value);
const money = value => 'TZS '+number(value);
const date = value => new Intl.DateTimeFormat(locale(),{day:'numeric',month:'short',year:'numeric',timeZone:'Africa/Dar_es_Salaam'}).format(new Date(value));
Object.assign(copy,{
 regular:['Awamu ya kila siku','Daily instalment','Échéance quotidienne'],
 arrears:['Malimbikizo','Arrears','Arriérés'],
 dailyToday:['Inadaiwa leo','Due today','À payer aujourd’hui'],
 dailyAlert:['Kikumbusho cha awamu ya kila siku','Daily instalment reminder','Rappel de l’échéance quotidienne']
});
const installment = dailyLease.amount, count = dailyLease.count, total = installment*count;
const scheduleDate = dailyLease.date;
const moneyPaid = () => dailyLease.baselinePaid+dailyLease.confirmed(state.transactions);
const due = () => dailyLease.due(moneyPaid());
const arrears = () => dailyLease.arrears(moneyPaid());
const pending = () => state.transactions.find(item=>item.status==='pending');
const baseline = [{id:'MW-26008',date:'2026-11-24T08:00:00Z',amount:250000,method:'M-Pesa',status:'success'},...Array.from({length:7},(_,index)=>({id:'MW-2600'+(index+1),date:new Date(Date.UTC(2026,3+index,5)).toISOString(),amount:300000,method:index%2?'Airtel Money':'M-Pesa',status:'success'})).reverse()];
const transactions = () => [...state.transactions,...baseline];
const navItems = ['home','payments','lease','alerts','help'];
const methods = ['M-Pesa','Airtel Money','Mixx by Yas','Card'];
const gateways = ['ClickPesa','Pesapal','PayIt'];
const channels = gateway => gateway==='PayIt'?methods.slice(0,3):methods;
const methodText = method => method==='Card'?t('cardPay'):method;
const escape = value => String(value).replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
const go = (target, label=target, className='link') => '<button class="'+className+'" data-go="'+target+'">'+t(label)+'</button>';
const act = (action,label,className='link',glyph='') => '<button class="'+className+'" data-act="'+action+'">'+(glyph?icon(glyph):'')+t(label)+'</button>';
const heading = (title,sub='') => '<div class="intro"><h1>'+t(title)+'</h1>'+(sub?'<p class="muted">'+sub+'</p>':'')+'</div>';
const section = (title,body,link='') => '<section class="section"><div class="section-title"><h2>'+t(title)+'</h2>'+link+'</div>'+body+'</section>';
const tile = name => '<span class="tile">'+icon(name)+'</span>';
const row = (name,title,sub,end='',action='') => {
 const content = tile(name)+'<span class="row-copy"><strong>'+title+'</strong>'+ (sub?'<small>'+sub+'</small>':'')+'</span>'+end;
 return action ? '<button class="row" data-act="'+action+'">'+content+'</button>' : '<div class="row">'+content+'</div>';
};
const pill = (label,type='') => '<span class="pill '+type+'">'+t(label)+'</span>';
const statusPill = status => pill(status,status==='pending'?'warn':status==='failed'?'fail':'');
const txnRow = item => row('payments',methodText(item.method),date(item.date)+' · '+t(item.status),'<span class="value">'+money(item.amount)+'</span>','txn:'+item.id);
const progress = () => {
 const paid = moneyPaid();
 const percentage = Math.round(100*paid/total);
 return '<div class="card"><div class="section-title"><strong>'+Math.min(count,Math.floor(paid/installment))+' / '+count+' '+t('installments')+'</strong><strong>'+percentage+'%</strong></div><div class="bar" role="progressbar" aria-label="'+t('progress')+'" aria-valuenow="'+percentage+'"><span style="width:'+percentage+'%"></span></div><p class="muted">'+money(paid)+' '+t('paid').toLowerCase()+'</p></div>';
};
const payButton = () => pending()?act('txn:'+pending().id,'pending','primary','payments'):due()?act('pay','pay','primary','payments'):'<p class="muted">'+t('noDue')+'</p>';
const amountCard = () => '<section class="hero"><div class="overline">'+t('due')+'</div><div class="amount"><span>TZS</span> '+number(due())+'</div><div class="pair"><small>'+t('dailyToday')+' · '+money(due()-arrears())+'</small>'+(arrears()?pill('overdue','warn'):pill(due()?'dueState':'current'))+'</div>'+(arrears()?'<small>'+t('arrears')+' · '+money(arrears())+'</small>':'')+(due()||pending()?payButton():'')+'</section>';
const stats = () => '<div class="stats"><div class="card"><small>'+t('remaining')+'</small><strong>'+money(total-moneyPaid())+'</strong></div><div class="card"><small>'+t('regular')+'</small><strong>'+money(installment)+'</strong></div></div>';
const quick = (action,label,glyph) => '<button class="card quick" data-act="'+action+'">'+tile(glyph)+t(label)+'</button>';
const views = {
 home:()=>'<div class="intro"><div class="overline">'+t('driver')+' · Dar es Salaam</div><h1>'+t('greeting')+'</h1><p class="muted">MM-DR-1048 · T 208 EVL</p></div>'+amountCard()+stats()+section('progress',progress(),go('lease','view'))+section('quick','<div class="actions">'+quick('schedule','schedule','schedule')+quick('incident','incident','help')+'</div>')+section('history','<div class="card">'+transactions().slice(0,2).map(txnRow).join('')+'</div>',go('payments','view')),
 payments:()=>heading('payments')+amountCard()+section('history','<div class="card">'+transactions().map(txnRow).join('')+'</div>',act('receipts','receipts')),
 lease:()=>heading('lease','MM-LTO-1048 · '+t('duration'))+progress()+stats()+section('summary','<div class="card">'+row('vehicle',t('vehicle'),'Mali E-Three · T 208 EVL',icon('chevron'),'vehicle')+row('lease',t('contract'),money(total),icon('chevron'),'contract')+row('schedule',t('schedule'),t('duration'),icon('chevron'),'schedule')+'</div>')+section('progress','<div class="card"><ol class="timeline"><li><strong>'+t('delivered')+'</strong><small>'+date('2026-03-28')+'</small></li><li><strong>'+t('active')+'</strong><small>'+money(total-moneyPaid())+'</small></li><li><strong>'+t('transfer')+'</strong><small>'+t('transferInfo')+'</small></li></ol></div>'),
 alerts:()=>heading('alerts')+'<div class="section-title">'+act('read-all','mark')+'</div><div class="card">'+notices().map(notice=>row('alerts',t(notice.title),notice.text??t(notice.message),state.seen.includes(notice.id)?icon('chevron'):'<span class="pill">●</span>','notice:'+notice.id)).join('')+'</div>',
 help:()=>heading('help')+'<div class="card">'+row('help',t('agent'),'Dar Kwanza Mobility · '+t('phoneDemo'),icon('chevron'),'agent')+row('help',t('incident'),'',icon('chevron'),'incident')+'</div>'+section('request',act('support','request','primary','help'))+(state.tickets.length?section('support','<div class="card">'+state.tickets.map(item=>row('help',t(item.topic),item.id,pill(item.incident?'draft':'open'),'ticket:'+item.id)).join('')+'</div>'):'')+ '<section class="card section app-faq"><h2>'+landingText(...faqHeading)+'</h2>'+faqList(['sw','en','fr'].indexOf(state.language))+'</section>'+act('signout','signout','secondary signout')
};
const originalLease=views.lease,originalHelp=views.help;
views.lease=()=>originalLease()+evAgreement(state.language,{id:'MM-LTO-1048',plate:'T 208 EVL'})+evBattery(state.language,'T 208 EVL');
views.help=()=>'<section class="card"><a class="link" href="tel:+255700000065">'+landingText('Piga simu kwa wakala','Call sample Agent','Appeler l’agent de démonstration')+'</a> · '+act('support','chatDemo')+'</section>'+originalHelp();
Object.assign(copy,{
 chatDemo:['Anza ombi la mazungumzo','Start a demo chat request','Démarrer une demande de chat démo'],
 batteryNotice:['Arifa ya betri','Battery alert','Alerte batterie'],batteryNoticeText:['Arifa ya mfano: chaji ilishuka chini ya 20%.','Sample event: charge fell below 20%.','Événement fictif : charge inférieure à 20 %.'],
 serviceNotice:['Kikumbusho cha huduma','Service reminder','Rappel d’entretien'],serviceNoticeText:['Ukaguzi wa gari umepangwa na wakala.','Your Agent scheduled a sample vehicle inspection.','Votre agent a programmé une inspection fictive.'],
 gpsNotice:['Arifa ya eneo','Geofence notification','Notification de géorepérage'],gpsNoticeText:['Gari lako liliingia eneo la huduma la mfano.','Your vehicle entered a sample service zone.','Votre véhicule est entré dans une zone de service fictive.']
});
document.addEventListener('click',event=>{const button=event.target.closest('[data-agreement-print]');if(signedIn&&button)evAgreementDownload(button,state.language)});
function notices(){
 return [...state.transactions.map(item=>({id:item.id,title:item.status==='success'?'settled':item.status,message:item.status==='success'?'received':item.status==='failed'?'paymentError':'pendingInfo',txn:item})),...(due()?[{id:'daily-'+dailyLease.today(),title:'dailyAlert',text:money(installment)+' · '+t('dailyToday')+' '+money(due()-arrears())+' · '+t('arrears')+' '+money(arrears())}]:[]),{id:'bms-sample',title:'batteryNotice',message:'batteryNoticeText'},{id:'svc-sample',title:'serviceNotice',message:'serviceNoticeText'},{id:'gps-sample',title:'gpsNotice',message:'gpsNoticeText'},{id:'welcome',title:'welcome',message:'welcomeText'}];
}
const driverParams=new URLSearchParams(location.search);
const embeddedDriver=driverParams.has('embedded');
document.documentElement.classList.toggle('embedded-app',embeddedDriver);
if(embeddedDriver||location.hash==='#driver'){
 const language=driverParams.get('lang');
 if(['sw','en','fr'].includes(language))state.language=language;
}
function login(){
 return (embeddedDriver?'':landingButton('‹ '+t('backWelcome'),'link landing-back','landing'))+'<div class="auth-flow"><section class="hero login-hero"><img class="brand" src="brand.webp" alt="Kasi EV, powered by ENERSCI Ltd" width="480" height="273"><h1>'+t('login')+'</h1><p>'+t('loginIntro')+'</p></section><div class="card login-card"><form id="login-form" novalidate><label>'+t('phone')+'<input name="phone" value="'+(driverParams.has('demo')?demoPhone:'')+'" type="tel" inputmode="tel" maxlength="22" required autocomplete="off" placeholder="+255"></label><label>'+t('pin')+'<input name="pin" value="'+(driverParams.has('demo')?demoPin:'')+'" type="password" inputmode="numeric" maxlength="4" required autocomplete="off"></label><button class="primary">'+t('login')+'</button></form><div class="demo-account"><strong>'+t('demoLogin')+'</strong><div>'+demoPhone+' · PIN '+demoPin+'</div>'+act('fill-demo','useDemo')+'</div></div></div>';
}
const originalHeader = $('header-main').innerHTML;
function openApp(){
 if(driverRouteBase&&driverEntry==='showcase'){location.assign(driverRouteBase+'/sign-in'+location.search);return;}
 if(location.hash==='#driver'){render();return;}
 location.hash='driver';
}
function render(){
 const showLanding=!embeddedDriver&&location.hash!=='#driver';
 document.querySelector('.app').classList.toggle('landing-mode',showLanding);
 document.querySelector('.app').classList.toggle('auth-mode',!showLanding&&!signedIn);
 $('header-main').innerHTML=showLanding?landingHeader():originalHeader;
 document.documentElement.lang=state.language;
 $('language').hidden=embeddedDriver;
 $('language').value=state.language;
 $('bell').hidden=showLanding||!signedIn;
 $('nav').hidden=showLanding||!signedIn;
 $('screen').innerHTML=showLanding?renderLanding():'<div class="screen-in">'+(signedIn?views[page]():login())+'<p class="demo">'+t('demo')+'</p>'+'</div>';
 $('nav').setAttribute('aria-label',t('driver'));
 $('nav').innerHTML=navItems.map(item=>'<button data-go="'+item+'"'+(item===page?' aria-current="page"':'')+'>'+icon(item)+t(item)+'</button>').join('');
 $('bell').setAttribute('aria-label',t('alerts'));
 $('bell').innerHTML=icon('alerts')+(notices().some(item=>!state.seen.includes(item.id))?'<span class="dot"></span>':'');
}
function clearError(field){
 const error=document.getElementById(field.form.id+'-'+field.name+'-error');
 if(!error)return;
 error.remove();
 field.removeAttribute('aria-invalid');
 field.removeAttribute('aria-describedby');
}
function formError(form,name,label){
 const field=form.elements[name];
 if(!field?.insertAdjacentElement)return toast(label);
 clearError(field);
 const error=document.createElement('span');
 error.id=form.id+'-'+name+'-error';
 error.className='field-error';
 error.setAttribute('role','alert');
 error.textContent=t(label);
 field.setAttribute('aria-invalid','true');
 field.setAttribute('aria-describedby',error.id);
 field.insertAdjacentElement('afterend',error);
 field.focus();
}
function modal(title,body){
 $('sheet').innerHTML='<div class="sheet-title"><h2 id="sheet-heading">'+t(title)+'</h2><button class="close" data-act="close" aria-label="'+t('close')+'">×</button></div>'+body;
 $('sheet').querySelectorAll('form').forEach(form=>form.noValidate=true);
 $('modal').setAttribute('aria-labelledby','sheet-heading');
 if(!$('modal').open) $('modal').showModal();
 $('sheet-heading').tabIndex=-1;
 $('sheet-heading').focus();
}
function toast(label){
 $('toast').textContent=t(label);
 clearTimeout(timer);
 timer=setTimeout(()=>$('toast').textContent='',3200);
}
function renderChannels(gateway, current){
 const available=channels(gateway);
 const selected=available.includes(current)?current:available[0];
 return available.map(method=>'<label class="method"><input type="radio" name="method" value="'+method+'" '+(method===selected?'checked':'')+'> '+methodText(method)+'</label>').join('');
}
function payForm(){
 if(pending()) return toast('pendingBlock');
 if(!due()) return toast('noDue');
 modal('pay','<form id="pay-form"><p class="muted">'+t('payIntro')+'</p><label>'+t('amount')+'<input name="amount" type="number" inputmode="numeric" min="1" max="'+due()+'" step="1" required value="'+(draft?.amount??due())+'"></label><label>'+t('gateway')+'<select name="gateway">'+gateways.map(gateway=>'<option '+(gateway===draft?.gateway?'selected':'')+'>'+gateway+'</option>').join('')+'</select></label><fieldset><legend>'+t('method')+'</legend><div id="channels">'+renderChannels(draft?.gateway??gateways[0],draft?.method)+'</div></fieldset><button class="primary">'+t('review')+'</button><p class="demo">'+t('demo')+'</p></form>');
}
function review(){
 modal('review','<form id="confirm-form"><div class="card">'+row('payments',money(draft.amount),draft.gateway+' · '+methodText(draft.method))+'<p class="muted review-balance">'+t('after')+' · <strong>'+money(due()-draft.amount)+'</strong></p></div><label>'+t('outcome')+'<select name="outcome">'+['success','pending','failed'].map(item=>'<option value="'+item+'">'+t(item)+'</option>').join('')+'</select></label><button class="primary">'+t('confirm')+'</button>'+act('pay-back','back','secondary')+'<p class="demo">'+t('demo')+'</p></form>');
}
function details(item){
 const style=item.status==='success'?'':item.status==='pending'?'warn':'fail';
 const message=item.status==='success'?'received':item.status==='pending'?'pendingInfo':'paymentError';
 const actions=item.status==='success'?act('receipt:'+item.id,'pdf','primary'):
  item.status==='pending'?act('resolve:'+item.id,'resolve','primary'):
  due()&&!pending()?act('pay','pay','primary'):'';
 modal('statusDetail','<p class="feedback '+style+'" role="status"><strong>'+t(item.status)+'</strong><br>'+t(message)+'</p><div class="card">'+row('payments',money(item.amount),(item.gateway?item.gateway+' · ':'')+methodText(item.method))+row('lease',t('ref'),item.id)+row('schedule',t('date'),date(item.date))+'</div><div class="section result-actions">'+actions+act('close','close','secondary')+'</div>');
}
function download(contents,filename,type='text/plain;charset=utf-8'){
 const url=URL.createObjectURL(new Blob([contents],{type}));
 const link=document.createElement('a');
 link.href=url;
 link.download=filename;
 link.click();
 setTimeout(()=>URL.revokeObjectURL(url),1000);
}
async function receipt(item){
 if(item.status!=='success')return;
 const timestamp=new Intl.DateTimeFormat(locale(),{dateStyle:'medium',timeStyle:'short',timeZone:'Africa/Dar_es_Salaam'}).format(new Date(item.date));
 try {
 const response=await fetch("brand-receipt.jpg");
 if(!response.ok)throw new Error("Receipt logo unavailable");
 const brand=await response.arrayBuffer();
 const contents=paymentReceiptPdf({
  brand,
  title:t('receipt'), amountLabel:t('paidAmount'), amount:money(item.amount), status:t('success'), note:t('pdfNote'),
  rows:[[t('ref'),item.id],[t('date'),timestamp+' EAT'],[t('driver'),'Amina M. / MM-DR-1048'],[t('lease'),'MM-LTO-1048'],[t('plate'),'T 208 EVL'],[t('method'),methodText(item.method)],...(item.gateway?[[t('gateway'),item.gateway]]:[])]
 });
 download(contents,'KasiEV-Receipt-'+item.id+'.pdf','application/pdf');
 }catch{toast('receiptError');}
}
function schedule(){
 const start=Math.max(0,Math.floor(moneyPaid()/installment)-3);
 modal('schedule','<div class="card schedule">'+Array.from({length:count-start},(_,offset)=>{
  const index=start+offset;
  const covered=Math.min(installment,Math.max(0,moneyPaid()-installment*index));
  const status=covered===installment?'paid':covered>0?'partial':index<dailyLease.scheduled()-1?'overdue':index<dailyLease.scheduled()?'dueState':'next';
  return row('schedule',date(scheduleDate(index)),money(installment),pill(status,status==='overdue'||status==='dueState'?'warn':''));
 }).join('')+'</div>');
}
document.addEventListener('click',event=>{
 const button=event.target.closest('[data-go],[data-act]');
 if(!button)return;
 if(!signedIn&&button.dataset.act!=='fill-demo')return;
 if(button.dataset.go){
  if(driverRouteBase&&['home','payments','lease','alerts','help'].includes(button.dataset.go)){location.assign(driverRouteBase+'/'+button.dataset.go+location.search);return;}
  page=button.dataset.go;
  render();
  window.scrollTo(0,0);
  $('screen').focus({preventScroll:true});
  return;
 }
 event.preventDefault();
 const [action,id]=button.dataset.act.split(':');
 const item=id?transactions().find(entry=>entry.id===id):null;
 switch(action){
  case 'fill-demo': {
   const form=$('login-form');
   form.elements.phone.value=demoPhone;
   form.elements.pin.value=demoPin;
   clearError(form.elements.phone);
   clearError(form.elements.pin);
   form.querySelector('button').focus();
   break;
  }
  case 'signout':
   setSession(false); draft=null; page='home'; render(); window.scrollTo(0,0); $('screen').focus(); toast('signedOut'); break;
  case 'close': $('modal').close(); break;
  case 'pay': draft=null; payForm(); break;
  case 'pay-back': payForm(); break;
  case 'txn': details(item); break;
  case 'receipt': if(item?.status==='success')receipt(item); break;
  case 'resolve':
   if(item?.status!=='pending')break;
   const confirmed={...item,status:'success',date:new Date().toISOString()};
   if(!persist({...state,transactions:state.transactions.map(entry=>entry.id===id?confirmed:entry),seen:state.seen.filter(value=>value!==id)}))return toast('storageError');
   render();details(confirmed);break;
  case 'schedule': schedule(); break;
  case 'receipts': {
   const paid=transactions().filter(entry=>entry.status==='success');
   modal('receipts','<div class="card schedule">'+(paid.length?paid.map(txnRow).join(''):'<p>'+t('noReceipts')+'</p>')+'</div>');break;
  }
  case 'vehicle': modal('vehicle','<div class="card">'+row('vehicle',t('model'),'Mali E-Three')+row('lease',t('plate'),'T 208 EVL')+row('lease',t('vin'),'MWYEV3A1234567890')+row('schedule',t('vehicleInfo'),date('2026-03-28'))+'</div>');break;
  case 'contract': modal('contract','<div class="card">'+row('lease',t('ref'),'MM-LTO-1048')+row('schedule',t('duration'),date(scheduleDate(0))+' – '+date(scheduleDate(count-1)))+row('payments',t('total'),money(total))+row('payments',t('remaining'),money(total-moneyPaid()))+'</div><p class="muted section">'+t('transferInfo')+'</p><div class="section">'+act('agreement','agreement','secondary')+'</div>');break;
  case 'agreement':
   download(['KasiEV · ENERSCI',t('agreement')+' · MM-LTO-1048','Amina M. · T 208 EVL',t('duration'),t('total')+' '+money(total),t('regular')+' '+money(installment),t('transferInfo'),t('demo')].join('\n'),'MM-LTO-1048-demo.txt');break;
  case 'incident':
   modal('incident','<form id="incident-form"><label>'+t('topic')+'<select name="topic">'+['breakdown','accident','theft'].map(topic=>'<option value="'+topic+'">'+t(topic)+'</option>').join('')+'</select></label><label>'+t('when')+'<input type="datetime-local" name="when" required></label><label>'+t('location')+'<input name="location" required maxlength="100"></label><label>'+t('message')+'<textarea name="message" required minlength="5" maxlength="400" rows="3"></textarea></label><label>'+t('photo')+'<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><button class="primary">'+t('saveDraft')+'</button></form>');break;
  case 'read-all': state.seen=notices().map(item=>item.id);store();render();break;
  case 'notice': {
   const notice=notices().find(entry=>entry.id===id);
   state.seen=[...new Set([...state.seen,id])];store();render();
   if(notice.txn)details(notice.txn);else modal(notice.title,'<p>'+(notice.text??t(notice.message))+'</p>');
   break;
  }
  case 'agent': modal('agent','<div class="card">'+row('help','Dar Kwanza Mobility',t('phoneDemo'))+'</div><div class="section">'+act('support','request','primary')+'</div>');break;
  case 'support': modal('request','<form id="support-form"><label>'+t('topic')+'<select name="topic">'+['payments','lease','issue','other'].map(topic=>'<option value="'+topic+'">'+t(topic)+'</option>').join('')+'</select></label><label>'+t('message')+'<textarea name="message" required minlength="5" maxlength="400" rows="4"></textarea></label><button class="primary">'+t('send')+'</button></form>');break;
  case 'ticket': {
   const ticket=state.tickets.find(entry=>entry.id===id);
   modal('support','<div class="card">'+row('help',t(ticket.topic),ticket.id,pill(ticket.incident?'draft':'open'))+'<p>'+escape(ticket.message)+'</p>'+(ticket.incident?'<p class="muted">'+escape(ticket.location)+' · '+date(ticket.when+'+03:00')+' · '+escape(ticket.when.slice(11))+' EAT</p>':'')+(ticket.photo?'<img class="incident-photo" alt="'+t('photo')+'" src="'+escape(ticket.photo)+'">':'')+'</div>');break;
  }
 }
});
document.addEventListener('input',event=>{if(event.target.form&&event.target.name)clearError(event.target);});
document.addEventListener('change',event=>{
 if(event.target.form?.id==='pay-form'&&event.target.name==='gateway'){
  const current=event.target.form.elements.method.value;
  $('channels').innerHTML=renderChannels(event.target.value,current);
 }
});
document.addEventListener('submit',async event=>{
 event.preventDefault();
 const form=event.target;
 const data=new FormData(form);
 if(form.id==='login-form'){
  const phone=data.get('phone').trim().replace(/[ ()-]/g,'').replace(/^0/,'+255').replace(/^255/,'+255');
  const pin=data.get('pin');
  if(!/^\+255[67]\d{8}$/.test(phone))return formError(form,'phone','phoneError');
  if(!/^\d{4}$/.test(pin))return formError(form,'pin','pinError');
  if(phone!==demoPhone||pin!==demoPin)return formError(form,'pin','credentials');
  setSession(true); page='home'; render(); window.scrollTo(0,0); $('screen').focus(); toast('signedIn');
  return;
 }
 if(!signedIn)return;
 if(form.id==='pay-form'){
  const amount=Number(data.get('amount'));
  const gateway=data.get('gateway'),method=data.get('method');
  if(!Number.isSafeInteger(amount)||amount<1||amount>due())return formError(form,'amount','range');
  if(!gateways.includes(gateway))return formError(form,'gateway','invalidChoice');
  if(!channels(gateway).includes(method))return toast('invalidChoice');
  draft={amount,method,gateway};
  review();
 }else if(form.id==='confirm-form'){
  if(pending())return toast('pendingBlock');
  if(!draft||draft.amount>due())return toast('range');
  const status=data.get('outcome');
  if(!['success','pending','failed'].includes(status))return formError(form,'outcome','invalidChoice');
  const item={...draft,id:'MW-D'+String(Date.now()),date:new Date().toISOString(),status};
  if(!persist({...state,transactions:[item,...state.transactions]}))return toast('storageError');
  draft=null;
  render();details(item);
 }else if(form.id==='incident-form'){
  const file=data.get('photo');
  const message=data.get('message').trim();
  const location=data.get('location').trim();
  const when=data.get('when'),topic=data.get('topic');
  const incidentTime=Date.parse(when+'+03:00');
  if(!['breakdown','accident','theft'].includes(topic))return formError(form,'topic','invalidChoice');
  if(!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(when)||!Number.isFinite(incidentTime)||incidentTime>Date.now())return formError(form,'when','timeError');
  if(!location||location.length>100)return formError(form,'location','locationError');
  if(message.length<5||message.length>400)return formError(form,'message','messageError');
  if(file.size&&(file.size>1024*1024||!['image/jpeg','image/png','image/webp'].includes(file.type)))return formError(form,'photo','badPhoto');
  const submit=form.querySelector('button.primary');
  submit.disabled=true;
  try {
   const photo=file.size?await new Promise((resolve,reject)=>{
    const reader=new FileReader();
    reader.onload=()=>resolve(reader.result);
    reader.onerror=reject;
    reader.readAsDataURL(file);
   }):'';
   const ticket={id:'INC-'+Date.now(),incident:true,topic:data.get('topic'),message,location,when:data.get('when'),photo};
   const updated={...state,tickets:[ticket,...state.tickets]};
   localStorage.setItem(key,JSON.stringify(updated));
   state=updated;
   page='help';render();
   $('modal').close();
   toast('draftSaved');
  }catch{toast('attachmentError');}
  finally{submit.disabled=false;}
 }else if(form.id==='support-form'){
  const message=data.get('message').trim(),topic=data.get('topic');
  if(!['payments','lease','issue','other'].includes(topic))return formError(form,'topic','invalidChoice');
  if(message.length<5||message.length>400)return formError(form,'message','messageError');
  const ticket={id:'SUP-'+Date.now(),topic,message};
  if(!persist({...state,tickets:[ticket,...state.tickets]}))return toast('storageError');
  render();$('modal').close();toast('saved');
 }
});
$('language').addEventListener('change',event=>{
 state.language=event.target.value;
 store();render();
});
window.addEventListener('hashchange',()=>{
 render();
 window.scrollTo(0,0);
 $('screen').focus({preventScroll:true});
});
document.addEventListener('DOMContentLoaded',render,{once:true});
