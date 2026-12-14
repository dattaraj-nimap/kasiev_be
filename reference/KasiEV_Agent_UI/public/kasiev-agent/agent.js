'use strict';
const labels = {
 owner:['Mmiliki wa wakala','Agent Director','Responsable d’agence'],
 collector:['Mkusanyaji','Collection Agent','Agent de recouvrement'],
 select:['Chagua nafasi yako','Choose your role','Choisissez votre rôle'],
 login:['Ingia','Sign in','Se connecter'],
 logout:['Ondoka','Sign out','Se déconnecter'],
 demo:['Tumia taarifa za majaribio','Use demo details','Utiliser les identifiants de démo'],
 phone:['Simu','Mobile number','Téléphone'],
 pin:['PIN ya tarakimu 4','4-digit PIN','Code PIN à 4 chiffres'],
 invalid:['Hakiki nambari na PIN za majaribio.','Check the demo number and four-digit PIN.','Vérifiez le numéro de démonstration et le code PIN à quatre chiffres.'],
 intro:['Fuatilia mikataba, madeni na makusanyo.','Track leases, arrears and collections.','Suivez les contrats, les impayés et les encaissements.'],
 summary:['Muhtasari','Overview','Synthèse'],
 queue:['Madeni','Dues','Échéances'],
 alerts:['Arifa','Alerts','Alertes'],
 overdue:['Yamechelewa','Overdue','En retard'],
 today:['Yanadaiwa leo','Due today','À payer aujourd’hui'],
 upcoming:['Yanayofuata','Upcoming','À venir'],
 current:['Hakuna deni','Current','À jour'],
 all:['Zote','All','Tout'],
 leases:['Mikataba hai','Active leases','Contrats actifs'],
 collected:['Yaliyopokelewa mwezi huu','Confirmed this month','Confirmé ce mois'],
 assigned:['Mikataba uliyopewa','Assigned leases','Contrats attribués'],
 due:['Kiasi kinachodaiwa','Amount due','Montant dû'],
 balance:['Salio la mkataba','Lease balance','Solde du contrat'],
 contract:['Mkataba','Lease','Contrat'],
 none:['Hakuna rekodi.','No matching records.','Aucun résultat.'],
 follow:['Rekodi ufuatiliaji','Log a follow-up','Enregistrer un suivi'],
 history:['Historia ya ufuatiliaji','Follow-up history','Historique des suivis'],
 note:['Maelezo','Note','Note'],
 next:['Tarehe ya ahadi (hiari)','Promise date (optional)','Date promise (facultatif)'],
 saved:['Ufuatiliaji umehifadhiwa kwenye kifaa hiki.','Follow-up saved on this device.','Suivi enregistré sur cet appareil.'],
 validation:['Andika herufi 5–300. Tarehe ya ahadi iwe leo au baadaye.','Enter 5–300 characters. A promise date must be today or later.','Saisissez 5 à 300 caractères. La date promise doit être aujourd’hui ou ultérieure.'],
 storage:['Rekodi haikuhifadhiwa. Jaribu tena.','Could not save the follow-up. Try again.','Impossible d’enregistrer le suivi. Réessayez.'],
 warning:['Mfano · Data na malipo ya majaribio','Prototype · Sample records and payments','Prototype · Données et paiements de démonstration'],
 team:['Dar Kwanza Mobility','Dar Kwanza Mobility','Dar Kwanza Mobility'],
 back:['Rudi','Back','Retour'],
 filter:['Chuja kwa hali','Filter by status','Filtrer par statut'],
 daily:['Awamu ya kila siku','Daily instalment','Échéance quotidienne'],
 arrears:['Malimbikizo','Arrears','Arriérés'],
 outcome:['Aina ya ufuatiliaji','Follow-up type','Type de suivi'],
 call:['Simu imepigwa','Call logged','Appel consigné'],
 visit:['Ziara imerekodiwa','Visit logged','Visite consignée'],
 promise:['Ahadi ya malipo','Payment promise','Promesse de paiement'],
 dispute:['Hoja ya malipo','Payment dispute','Contestation du paiement'],
 promiseError:['Weka tarehe ya ahadi.','Enter a promised payment date.','Indiquez la date promise.'],
 copyReminder:['Nakili kikumbusho','Copy reminder','Copier le rappel'],
 reminderCopied:['Kikumbusho kimenakiliwa.','Reminder copied.','Rappel copié.'],
 help:['Msaada','Help','Aide'],
 location:['Eneo la dereva (mfano)','Driver location (sample)','Lieu du conducteur (exemple)'],
 maps:['Fungua Ramani','Open Maps','Ouvrir Maps'],
 reminder:['Ufuatiliaji wa malipo','Payment follow-up','Suivi du paiement']
};
const params = new URLSearchParams(location.search);
document.documentElement.classList.toggle('embedded-app',params.has('embedded'));
const language = params.get('lang')??'sw';
const index = Math.max(0,['sw','en','fr'].indexOf(language));
const t = key => labels[key][index];
document.documentElement.lang=['sw','en','fr'][index];
const locale=['sw-TZ','en-TZ','fr-FR'][index];
const money = amount => 'TZS '+new Intl.NumberFormat(locale).format(amount);
const records = [
 {id:'1048',name:'Amina M.',plate:'T 208 EVL',due:50000,balance:4850000,paid:250000,days:-21,assigned:true},
 {id:'1062',name:'Juma K.',plate:'T 332 EVL',due:180000,balance:5580000,paid:120000,days:-5,assigned:true},
 {id:'1074',name:'Neema P.',plate:'T 445 EVL',due:300000,balance:6300000,paid:0,days:0,assigned:true},
 {id:'1086',name:'Baraka S.',plate:'T 520 EVL',due:150000,balance:4950000,paid:150000,days:3,assigned:true},
 {id:'1104',name:'Salma A.',plate:'T 649 EVL',due:275000,balance:6575000,paid:25000,days:-12,assigned:false},
 {id:'1110',name:'Daudi R.',plate:'T 706 EVL',due:0,balance:4500000,paid:300000,days:8,assigned:false}
];
const driverLocations={
 '1048':['Kariakoo Market, Dar es Salaam',-6.8194,39.2748],
 '1062':['Ubungo Terminal, Dar es Salaam',-6.7953,39.2109],
 '1074':['Mwenge Market, Dar es Salaam',-6.7717,39.2270],
 '1086':['Mlimani City, Dar es Salaam',-6.7756,39.2192],
 '1104':['Makumbusho Village Museum, Dar es Salaam',-6.7759,39.2515],
 '1110':['Posta, Dar es Salaam',-6.8171,39.2895]
};
const accounts={owner:{phone:'+255700000065',pin:'2065'},manager:{phone:'+255700000066',pin:'2066'},collector:{phone:'+255700000072',pin:'2072'}};
const statuses=['all','overdue','today','upcoming','current'];
const get=id=>document.getElementById(id);
const main=get('agent-main'), nav=get('agent-nav');
const storeKey='malimwendo-agent-followups';
const sessionKey='malimwendo-agent-role';
const requestedRole=Object.hasOwn(accounts,params.get('role'))?params.get('role'):null;
const agentRouteBase=document.querySelector('meta[name="kasiev-route-base"]')?.content;
const agentEntry=document.querySelector('meta[name="kasiev-entry"]')?.content;
const agentPages={"summary": "summary", "queue": "collections", "alerts": "alerts", "help": "help", "detail": "driver-detail"};
let role=requestedRole??'owner', autoFill=params.has('demo'), signed=false, view=Object.keys(agentPages).find(key=>agentPages[key]===agentEntry&&key!=='detail')??'summary', filter='all', selected=agentEntry==='driver-detail'?params.get('driver'):null, message='';
let notes={};
const managementRole=()=>['owner','manager'].includes(role);
labels.manager=['Meneja','Manager','Gérant'];
try {
 const storedRole=sessionStorage.getItem(sessionKey);
 if(Object.hasOwn(accounts,storedRole)&&(!requestedRole||requestedRole===storedRole)){role=storedRole;signed=true;}
 notes=JSON.parse(localStorage.getItem(storeKey))||{};
}catch{}
const esc=value=>String(value).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function scope(){
 let payments=[];
 try{payments=JSON.parse(localStorage.getItem('malimwendo-driver-v1'))?.transactions??[];}catch{}
 const paid=dailyLease.baselinePaid+dailyLease.confirmed(payments);
 return records.filter(record=>managementRole()||record.assigned).map(record=>{
  if(record.id!=='1048')return {...record,arrears:record.days<0?Math.max(0,record.due-dailyLease.amount):0};
  const arrears=dailyLease.arrears(paid);
  const due=dailyLease.due(paid);
  const month=dailyLease.today().slice(0,7);
  const paidThisMonth=dailyLease.confirmed(payments.filter(payment=>payment.date&&new Date(payment.date).toLocaleDateString('sv-SE',{timeZone:'Africa/Dar_es_Salaam'}).startsWith(month)));
  return {...record,arrears,due,balance:dailyLease.balance(paid),paid:(month==='2026-11'?250000:0)+paidThisMonth,days:arrears?-Math.ceil(arrears/dailyLease.amount):0};
 });
}
const status=record=>!record.due?'current':record.days<0?'overdue':record.days===0?'today':'upcoming';
const sorted=list=>[...list].sort((a,b)=>a.days-b.days);
const today=dailyLease.today;
const outcomes=['call','visit','promise','dispute'];
const navIcons={help:'<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 4.2 2.7c-.9.5-1.2 1-1.2 2m0 3h.01"/>',summary:'<path d="M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z"/>',queue:'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18m-15 5h4"/>',alerts:'<path d="M18 8a6 6 0 0 0-12 0c0 6-3 6-3 9h18c0-3-3-3-3-9m-8 12a2 2 0 0 0 4 0"/>'};
const button=(key,action,style='secondary')=>'<button type="button" class="'+style+'" data-action="'+action+'">'+t(key)+'</button>';
const card=(label,value)=>'<div><small>'+t(label)+'</small><strong>'+value+'</strong></div>';
const entry=record=>'<button type="button" class="agent-entry" data-record="'+record.id+'"><span><strong>'+record.name+'</strong><small>MM-LTO-'+record.id+' · '+record.plate+'</small></span><span><strong>'+money(record.due)+'</strong><small>'+t(status(record))+'</small></span></button>';
function login(){
 const account=accounts[role];
 return '<div class="auth-flow"><section class="hero agent-login"><h1>'+t('select')+'</h1><p>'+t('intro')+'</p></section><div class="agent-roles">'+Object.keys(accounts).map(key=>'<button type="button" class="secondary" data-role="'+key+'" aria-pressed="'+(key===role)+'">'+t(key)+'</button>').join('')+'</div><div class="card"><form id="agent-login" novalidate><label>'+t('phone')+'<input type="tel" name="phone" value="'+(autoFill?account.phone:'')+'" maxlength="18" required></label><label>'+t('pin')+'<input name="pin" value="'+(autoFill?account.pin:'')+'" type="password" inputmode="numeric" maxlength="4" required></label><button class="primary">'+t('login')+'</button><p class="agent-status agent-error" id="agent-error" role="alert" hidden></p></form><div class="demo-account">'+account.phone+' · PIN '+account.pin+'<br>'+button('demo','fill','link')+'</div></div></div>';
}
function overview(list){
 const overdue=list.filter(record=>status(record)==='overdue');
 const dueToday=list.filter(record=>status(record)==='today');
 const sum=(items,key)=>items.reduce((total,record)=>total+record[key],0);
 const metrics=card(managementRole()?'leases':'assigned',list.length)+card('collected',money(sum(list,'paid')))+card('overdue',money(sum(overdue,'arrears')))+card('today',money(sum([...overdue,...dueToday],'due')-sum(overdue,'arrears')));
 return '<div class="hero"><p class="overline">'+t(role)+'</p><h1>'+t('summary')+'</h1><small>'+t('team')+'</small></div><div class="agent-grid">'+metrics+'</div><section class="card agent-card"><h2>'+t('reminder')+'</h2>'+rows(sorted([...overdue,...dueToday]))+'</section><div class="agent-actions">'+button('logout','logout')+'</div>';
}
function rows(list){return list.length?list.map(entry).join(''):'<p class="muted">'+t('none')+'</p>';}
function queue(list){
 return '<h1>'+t('queue')+'</h1><label class="agent-toolbar">'+t('filter')+' <select id="agent-filter">'+statuses.map(key=>'<option value="'+key+'"'+(key===filter?' selected':'')+'>'+t(key)+'</option>').join('')+'</select></label><section class="card">'+rows(sorted(list).filter(record=>filter==='all'||status(record)===filter))+'</section>';
}
function alerts(list){
 return '<h1>'+t('alerts')+'</h1>'+['overdue','today','upcoming'].map(key=>'<section class="card agent-card"><h2>'+t(key)+'</h2>'+rows(sorted(list).filter(record=>status(record)===key))+'</section>').join('');
}
function mapsCard(record){
 const spot=driverLocations[record.id];
 const destination=encodeURIComponent(spot.slice(1).join(','));
 return '<section class="card agent-card"><h2>'+t('location')+'</h2><p class="muted">'+spot[0]+'</p><div class="agent-actions"><a class="secondary maps-link" href="https://www.google.com/maps/dir/?api=1&amp;destination='+destination+'" target="_blank" rel="noopener">'+t('maps')+' ↗</a></div></section>';
}
function details(record){
 const history=(notes[record.id]||[]).map(item=>'<div class="agent-log">'+(outcomes.includes(item.kind)?'<strong>'+t(item.kind)+'</strong><br>':'')+esc(item.note)+'<small>'+esc(item.who)+' · '+esc(item.date)+(item.next?' · '+esc(item.next):'')+'</small></div>').join('');
 return button('back','back','link')+'<div class="hero"><small>MM-LTO-'+record.id+' · '+record.plate+'</small><h1>'+record.name+'</h1><small>'+t(status(record))+' · '+t('due')+'</small><p class="agent-balance">'+money(record.due)+'</p></div><div class="agent-grid">'+card('balance',money(record.balance))+card('daily',money(dailyLease.amount))+card('arrears',money(record.arrears))+card('collected',money(record.paid))+'</div><div class="agent-actions">'+button('copyReminder','copy')+'</div>'+mapsCard(record)+'<section class="card agent-card"><h2>'+t('history')+'</h2>'+(history||'<p class="muted">'+t('none')+'</p>')+'</section><section class="card agent-card"><h2>'+t('follow')+'</h2><form id="follow-form" novalidate><label>'+t('outcome')+'<select name="kind">'+outcomes.map(key=>'<option value="'+key+'">'+t(key)+'</option>').join('')+'</select></label><label>'+t('note')+'<textarea name="note" rows="3" minlength="5" maxlength="300" required></textarea></label><label>'+t('next')+'<input name="next" type="date" min="'+today()+'"></label><button class="primary">'+t('follow')+'</button><p class="agent-status agent-error" id="agent-error" role="alert" hidden></p></form></section>';
}
const recoveryKey='kasi-ev-demo-recovery';
function recoveryLog(){
 try{return JSON.parse(localStorage.getItem(recoveryKey))??{}}catch{return {}}
}
function agentLaunchPanel(list,record){
 const L=(...a)=>evText(language,...a);
 if(record){
  if(!managementRole())return '';
  const previous=recoveryLog()[record.id];
  const recovery='<section class="card section"><h2>'+L('Mapitio ya usalama','Vehicle security review','Examen de sécurité du véhicule')+'</h2><p class="muted">'+L('Onyesho pekee. Hakuna amri kwa gari.','Simulation only. No command is sent to a vehicle.','Simulation uniquement. Aucune commande véhicule.')+'</p>'+(previous?'<p class="feedback">'+esc(previous.kind)+' · '+esc(previous.reason)+'</p>':'')+'<form id="security-review"><label>'+L('Ombi','Request','Demande')+'<select name="kind"><option value="Start-inhibit review">'+L('Zuia kuanza (mapitio)','Review a start-inhibit request','Examiner un blocage du démarrage')+'</option><option value="Reconnection review">'+L('Ruhusu kuanza (mapitio)','Review a reconnection request','Examiner une reconnexion')+'</option></select></label><label>'+L('Sababu','Reason','Motif')+'<textarea name="reason" required minlength="8" maxlength="240"></textarea></label><button type="submit" class="secondary">'+L('Hifadhi ombi la majaribio','Save demo review request','Enregistrer la demande fictive')+'</button></form></section>';
  return evAgreement(language,{id:'MM-LTO-'+record.id,plate:record.plate})+evBattery(language,record.plate,Number(record.id))+recovery;
 }
 if(view==='summary'&&managementRole())return evAgreement(language,{id:'KASI-ENERSCI-AGT-001',organisation:true});
 if(view==='alerts')return '<section class="card section"><h2>'+L('Arifa za magari','Fleet alerts','Alertes de flotte')+'</h2><p class="muted">'+L('Arifa za eneo, betri na huduma kwa magari uliyopewa.','Sample geofence, battery and service events for your assigned vehicles.','Événements fictifs de zone, batterie et entretien pour les véhicules attribués.')+'</p><ul class="timeline">'+list.slice(0,3).map((item,i)=>'<li><strong>'+esc(item.plate)+'</strong><small>'+[L('Kutoka eneo','Geofence exit','Sortie de zone'),L('Chaji ndogo','Low charge','Batterie faible'),L('Huduma inayofuata','Service due','Entretien prévu')][i]+'</small></li>').join('')+'</ul></section>';
 return '';
}
document.addEventListener('submit',event=>{
 if(event.target.id!=='security-review')return;
 event.preventDefault();
 if(!signed||!managementRole()||!scope().some(item=>item.id===selected))return;
 const data=new FormData(event.target),reason=String(data.get('reason')??'').trim(),kind=data.get('kind');
 if(reason.length<8||reason.length>240||!['Start-inhibit review','Reconnection review'].includes(kind))return;
 const log=recoveryLog();log[selected]={kind,reason,date:today(),role};
 try{localStorage.setItem(recoveryKey,JSON.stringify(log));render()}catch{}
});
document.addEventListener('click',event=>{const button=event.target.closest('[data-agreement-print]');if(signed&&managementRole()&&button)evAgreementDownload(button,language)});
function render(){
 main.closest('.app').classList.toggle('auth-mode',!signed);
 get('role').textContent=signed?t(role):t('team');
 nav.hidden=!signed;
 nav.setAttribute('aria-label',t(role));
 nav.innerHTML=['summary','queue','alerts','help'].map(key=>'<button data-view="'+key+'"'+(view===key&&!selected?' aria-current="page"':'')+'><svg viewBox="0 0 24 24" aria-hidden="true">'+navIcons[key]+'</svg>'+t(key)+'</button>').join('');
 const list=scope();
 const record=list.find(item=>item.id===selected);
 const content=!signed?login():record?details(record):{summary:overview,queue,alerts,help:()=>'<h1>'+t('help')+'</h1><section class="card app-faq"><h2>'+faqHeading[index]+'</h2>'+faqList(index)+'</section>'}[view](list);
 main.innerHTML=(message?'<p class="feedback" role="status">'+t(message)+'</p>':'')+content+(signed?agentLaunchPanel(list,record):'')+'<p class="demo">'+t('warning')+'</p>';
}
function refresh(){render();window.scrollTo(0,0);main.focus({preventScroll:true});}
document.addEventListener('click',event=>{
 const control=event.target.closest('button');
 if(!control)return;
 const {role:requestedRole,action,view:nextView,record}=control.dataset;
 message='';
 if(!signed){
  if(Object.hasOwn(accounts,requestedRole)){role=requestedRole;autoFill=true;render();document.querySelector('[data-role="'+role+'"]').focus();}
  if(action==='fill'){
   const form=get('agent-login');
   form.elements.phone.value=accounts[role].phone;
   form.elements.pin.value=accounts[role].pin;
   get('agent-error').hidden=true;
   form.querySelector('button').focus();
  }
  return;
 }
 if(action==='copy'){
  const item=scope().find(record=>record.id===selected);
  if(!item)return;
  const reminder=item.name+' · MM-LTO-'+item.id+' · '+t('daily')+' '+money(dailyLease.amount)+' · '+t('due')+' '+money(item.due);
  if(navigator.clipboard){
   navigator.clipboard.writeText(reminder).then(()=>{if(selected===item.id){message='reminderCopied';render();}}).catch(()=>showReminder(reminder));
  }else showReminder(reminder);
  return;
 }
 if(action==='logout'){
  signed=false;selected=null;view='summary';filter='all';
  try{sessionStorage.removeItem(sessionKey);}catch{}
 }else if(nextView){
  if(agentRouteBase&&Object.hasOwn(agentPages,nextView)){location.assign(agentRouteBase+'/'+agentPages[nextView]+location.search);return;}
  view=nextView;selected=null;}
 else if(record&&scope().some(item=>item.id===record)){
  if(agentRouteBase){const query=new URLSearchParams(location.search);query.set('driver',record);location.assign(agentRouteBase+'/driver-detail?'+query);return;}
  selected=record;
 }
 else if(action==='back'){if(agentRouteBase&&agentEntry==='driver-detail'){const query=new URLSearchParams(location.search);query.delete('driver');location.assign(agentRouteBase+'/collections?'+query);return;}selected=null;}
 else return;
 refresh();
});
document.addEventListener('change',event=>{
 if(event.target.id==='agent-filter'&&statuses.includes(event.target.value)){
  filter=event.target.value;render();get('agent-filter').focus();
 }
});
function showReminder(text){
 const area=document.createElement('textarea');
 area.value=text;area.readOnly=true;area.setAttribute('aria-label',t('reminder'));
 main.prepend(area);area.select();
}
function formError(key,field){
 const error=get('agent-error');
 error.textContent=t(key);error.hidden=false;field.focus();
}
document.addEventListener('submit',event=>{
 event.preventDefault();
 const form=event.target;
 const data=new FormData(form);
 if(form.id==='agent-login'&&!signed){
  const phone=data.get('phone').trim().replace(/[ ()-]/g,'').replace(/^0/,'+255').replace(/^255/,'+255');
  if(phone!==accounts[role].phone)return formError('invalid',form.elements.phone);
  if(data.get('pin')!==accounts[role].pin)return formError('invalid',form.elements.pin);
  signed=true;
  try{sessionStorage.setItem(sessionKey,role);}catch{}
  refresh();return;
 }
 if(form.id!=='follow-form'||!signed||!scope().some(item=>item.id===selected))return;
 const note=data.get('note').trim(), next=data.get('next'),kind=data.get('kind');
 if(!outcomes.includes(kind))return formError('validation',form.elements.kind);
 if(kind==='promise'&&!next)return formError('promiseError',form.elements.next);
 if(note.length<5||note.length>300)return formError('validation',form.elements.note);
 if(next&&(!/^\d{4}-\d{2}-\d{2}$/.test(next)||next<today()))return formError('validation',form.elements.next);
 const updated={...notes,[selected]:[{note,next,kind,date:today(),who:t(role)},...(notes[selected]||[])]};
 try{localStorage.setItem(storeKey,JSON.stringify(updated));}catch{return formError('storage',form.elements.note);}
 notes=updated;message='saved';refresh();
});
render();
