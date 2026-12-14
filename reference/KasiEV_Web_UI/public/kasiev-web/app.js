'use strict';
const app=document.querySelector('#app'), toast=document.querySelector('#toast');
const tr=(sw,en,fr)=>[sw,en,fr][lang];
const read=(k,f)=>{try{return JSON.parse(localStorage.getItem('mm3-'+k))??f}catch{return f}};
const save=(k,v)=>localStorage.setItem('mm3-'+k,JSON.stringify(v));
let lang=read('lang',0), session=sessionStorage.getItem('mm-role'), db=makeSeed();
const baseRows=new Map(Object.values(db).flat().map(r=>[r.id,JSON.stringify(r)]));
for(const [k,changes] of Object.entries(read('delta',{}))){
 if(!Object.hasOwn(db,k))continue;
 const changed=new Map(changes.map(r=>[r.id,r]));
 const original=new Set(db[k].map(r=>r.id));
 db[k]=[...changes.filter(r=>!original.has(r.id)),...db[k].map(r=>changed.get(r.id)??r)];
}
const accessRules=read('permissions',{});
const roleDefaults=Object.fromEntries(Object.entries(roles).map(([k,r])=>[k,{read:[...r.read],write:[...r.write]}]));
function applyAccess(){for(const [k,r] of Object.entries(roles)){r.read=primaryKeys.filter(m=>accessRules[k]?.[m]?.read??roleDefaults[k].read.includes(m));r.write=r.read.filter(m=>(accessRules[k]?.[m]?.write??roleDefaults[k].write.includes(m))&&m!=='audit')}}
applyAccess();
if(!Object.hasOwn(roles,session))session=null;
let nav={p:0}, timer, chosen='';
const t=a=>a[lang];
const h=s=>String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[ch]);
const route=(...parts)=>'#'+parts.map(encodeURIComponent).join('/');
const handoffBase=document.querySelector('meta[name="kasiev-route-base"]')?.content;
const handoffEntry=document.querySelector('meta[name="kasiev-entry"]')?.content;
const handoffPages={"": "overview", "login": "sign-in", "forgot": "password-reset", "apply": "agent-application", "driver-apply": "driver-application", "workspace": "dashboard", "reports": "reports", "access": "access-control", "notifications": "notifications", "agents": "agents", "vehicles": "vehicles", "quotes": "quotes", "sales": "sales", "drivers": "drivers", "agreements": "agreements", "handovers": "handovers", "installments": "installments", "payments": "payments", "reconciliation": "reconciliation", "arrears": "arrears", "clearance": "clearance", "tracking": "tracking", "geofences": "geofences", "alerts": "alerts", "service": "service", "support": "support", "masters": "masters", "users": "users", "audit": "audit", "insurance": "insurance", "mileage": "mileage", "battery": "battery", "devices": "devices", "contracts": "contracts"};
if(handoffEntry&&!location.hash){
 const initial=Object.entries(handoffPages).find(([key,page])=>page===handoffEntry)?.[0];
 if(initial)history.replaceState(null,'',location.pathname+location.search+'#'+initial);
}
function handoffGo(hash){
 if(!handoffBase)return false;
 const key=decodeURIComponent(hash.slice(1).split('/')[0]);
 const target=handoffPages[key];
 if(!target)return false;
 const path=new URL(handoffBase+'/'+target,location.origin).pathname;
 if(location.pathname===path)return false;
 location.assign(handoffBase+'/'+target+(hash.includes('/')?hash:''));
 return true;
}
const go=(...parts)=>{const url=route(...parts);if(handoffGo(url))return;if(location.hash===url)draw();else location.hash=url};
const today=()=>new Date().toISOString().slice(0,10);
const money=n=>'TZS '+new Intl.NumberFormat(['sw-TZ','en-TZ','fr-FR'][lang]).format(Number(n)||0);
const demoEmail=k=>k+'@malimwendo.demo', demoPassword=k=>'Demo-'+k+'-26';
const label=k=>t(modules[k].title);
const readable=k=>session&&roles[session].read.includes(k);
const writable=k=>session&&roles[session].write.includes(k);
const creatable=k=>writable(k)&&!(session==='finance'&&k==='sales')&&!(session==='reviewer'&&['agreements','drivers'].includes(k));
const amountField=k=>['amount','deposit','installment'].includes(k);
const scoped=()=>['agent','driver'].includes(session);
const canSee=(k,r)=>readable(k)&&r&&(!scoped()||(session==='agent'?r.agent===0:r.driver===0));
const records=k=>readable(k)?(scoped()?db[k].filter(r=>canSee(k,r)):db[k]):[];
const permits=(k,action)=>readable(k)&&(accessRules[session]?.[k]?.[action]??(action==='export'||writable(k)));
const record=(k,id)=>records(k).find(r=>r.id===id);
const any=(k,id)=>db[k].find(r=>r.id===id);
const status=s=>t(stages[s]??stages.open);
const badge=s=>'<span class="badge '+(['overdue','exception','offline','open','review','draft'].includes(s)?'warn':s==='rejected'?'fail':'')+'">'+status(s)+'</span>';
const pic=(f,cls='',alt='')=>f?'<img class="'+cls+'" src="'+h(f)+'" alt="'+h(alt)+'">':'';
const brand=()=>pic('brand.webp','brand','Kasi EV, powered by ENERSCI Ltd');
const button=(a,txt,cls='',more='')=>'<button type="button" class="'+cls+'" data-act="'+a+'" '+more+'>'+txt+'</button>';
const linkButton=(parts,txt,cls='',title='')=>button('go',txt,cls,'data-route="'+h(route(...parts))+'" title="'+h(title)+'"'+(title?' aria-label="'+h(title)+'"':''));
let language=()=>'<select id="language" aria-label="Language"><option value="0" '+(lang===0?'selected':'')+'>Kiswahili</option><option value="1" '+(lang===1?'selected':'')+'>English</option><option value="2" '+(lang===2?'selected':'')+'>Français</option></select>';
const demo=()=>tr('Onyesho · Data za mfano','Demo · Sample data','Démo · Données fictives');
const footer=()=>'<footer class="footer">© 2026 KasiEV by ENERSCI · '+demo()+'</footer>';
const loginText=()=>tr('Ingia','Log in','Connexion');
function notice(s){clearTimeout(timer);toast.textContent=s;timer=setTimeout(()=>toast.textContent='',3000)}
function header(action=true){return '<header class="top dark"><a href="#" aria-label="KasiEV">'+brand()+'</a><div class="tools">'+language()+(action?linkButton([session?'workspace':'login'],session?tr('Fungua dashibodi','Open workspace','Ouvrir l’espace'):loginText(),'mint'):'')+'</div></header>'}
const lifecycle=[
 ['agents','person0.webp',['Hakiki mawakala na uza magari ya umeme.','Verify Agents and sell electric vehicles.','Vérifiez les agents et vendez des véhicules électriques.']],
 ['agreements','person1.webp',['Sajili madereva, saini mikataba na kabidhi magari.','Onboard Drivers, sign leases and hand over vehicles.','Inscrivez les conducteurs, signez les contrats et remettez les véhicules.']],
 ['payments','person2.webp',['Fuatilia awamu, linganisha malipo na toa risiti.','Track instalments, reconcile payments and issue receipts.','Suivez les échéances, rapprochez les paiements et émettez les reçus.']],
 ['tracking','hero.webp',['Simamia magari, huduma na uhamisho wa umiliki.','Manage fleet activity, service and ownership transfers.','Gérez la flotte, l’entretien et les transferts de propriété.']]
];
function home(){return header().replace('class="top dark"','class="top site-top"')+'<main class="public-home"><div class="public-hero"><picture class="mobility-photo">'+pic('hero.webp','','')+'</picture><div class="shell hero"><section class="pitch"><div class="eyebrow">'+tr('Uhamaji wa umeme · Tanzania','Electric mobility · Tanzania','Mobilité électrique · Tanzanie')+'</div><h1>'+tr('Ufadhili wa magari.<br><em>Umiliki kwa awamu.</em>','Electric mobility.<br><em>A path to ownership.</em>','Financez le trajet.<br><em>Devenez propriétaire.</em>')+'</h1><p>'+tr('KasiEV inaunganisha mauzo ya ENERSCI, ukodishaji wa magari kwa madereva, makusanyo na usimamizi wa magari katika mfumo mmoja.','KasiEV connects ENERSCI vehicle sales, Driver lease-to-own, collections and fleet operations in one platform.','KasiEV réunit les ventes ENERSCI, la location avec option d’achat, les encaissements et la gestion de flotte.')+'</p><div class="row">'+linkButton([session?'workspace':'login'],loginText()+' →','mint')+linkButton(['apply'],tr('Omba kuwa wakala','Apply as an Agent','Devenir agent'),'ghost')+'</div></section></div></div><div class="strip"><strong>ENERSCI · Tanzania</strong><span>'+tr('Mauzo → Ukodishaji → Malipo → Umiliki','Sale → Lease → Payment → Ownership','Vente → Location → Paiement → Propriété')+'</span><span>Kiswahili · English · Français</span></div><section class="section shell"><div class="eyebrow">KasiEV</div><h2>'+tr('Safari nzima ya gari','The full vehicle journey','Le parcours complet du véhicule')+'</h2><div class="cards">'+lifecycle.map(([k,f,copy])=>'<article class="card">'+pic(f)+'<div><h3>'+label(k)+'</h3><p>'+t(copy)+'</p></div></article>').join('')+'</div></section></main>'+footer()}
function publicPreview(){
 const labels=['vehicles','agreements','payments','tracking'];
 return '<div class="product-stage"><div class="product-window"><div class="product-bar"><span>KasiEV <small>· ENERSCI</small></span><span class="product-dots" aria-hidden="true">•••</span></div><div class="product-cover" role="img" aria-label="'+tr('Magari ya umeme ya KasiEV','KasiEV electric vehicles','Véhicules électriques KasiEV')+'"></div><div class="product-body"><h2>'+tr('Muhtasari wa uendeshaji','Operations overview','Vue des opérations')+'</h2><div class="product-grid">'+labels.map(k=>'<div><span aria-hidden="true">'+modules[k].icon+'</span><strong>'+label(k)+'</strong></div>').join('')+'</div></div></div></div>';
}
function demoRolePicker(){
 const group=(name,keys)=>'<optgroup label="'+h(name)+'">'+keys.map(k=>'<option value="'+k+'" '+(k===chosen?'selected':'')+'>'+h(t(roles[k].title))+'</option>').join('')+'</optgroup>';
 return '<div class="demo-picker"><label for="demo-role">'+tr('Jukumu la onyesho','Demo role','Rôle de démonstration')+'</label><select id="demo-role"><option value="">'+tr('Chagua jukumu','Choose a role','Choisissez un rôle')+'</option>'+group('ENERSCI',Object.keys(roles).filter(k=>!['agent','driver'].includes(k)))+group(tr('Mawakala na madereva','Agents and drivers','Agents et conducteurs'),['agent','driver'])+'</select>'+button('role',tr('Fungua onyesho','Open demo','Ouvrir la démo')+' ↗','primary','id="open-demo" data-role="'+h(chosen??'')+'" '+(!chosen?'disabled':''))+'</div>';
}
function sectionArtwork(page){
 const images={commercial:'bike-detail.webp',leases:'person1.webp',finance:'person2.webp',fleet:'trike-detail.webp',admin:'person3.webp'};
 return images[modules[page]?.g]??(page==='reports'?'person2.webp':page==='access'?'person3.webp':'hero.webp');
}
function login(){
 const signIn=tr('Ingia katika nafasi yako','Sign in to your workspace','Connectez-vous à votre espace');
 const access=tr('Tumia akaunti yako au chagua jukumu la onyesho.','Use your account or choose a demo role.','Utilisez votre compte ou choisissez un rôle de démonstration.');
 return header(false).replace('class="top dark"','class="top site-top"')+`<main class="access-page"><div class="access-shell"><section class="access-story"><div class="eyebrow">KasiEV · ENERSCI</div><h2>${tr('Ufadhili na uendeshaji wa magari pamoja.','Fleet finance and operations, connected.','Finance et gestion de flotte réunies.')}</h2><div class="access-story-links">${[['agreements',tr('Mikataba','Leases','Contrats')],['payments',tr('Makusanyo','Collections','Encaissements')],['tracking',tr('Magari na GPS','Fleet & GPS','Flotte et GPS')]].map(([k,name])=>'<span><b aria-hidden="true">'+modules[k].icon+'</b> '+name+'</span>').join('')}</div></section><section class="access-card"><h1>${signIn}</h1><p class="muted">${access}</p><form id="loginForm"><div class="fields"><label>${t(F.email)}<input autocomplete="username" type="email" required name="email"></label><label>${tr('Nenosiri','Password','Mot de passe')}<input autocomplete="current-password" type="password" required name="password"></label></div><div class="row"><button class="primary">${loginText()} →</button>${linkButton(['forgot'],tr('Umesahau nenosiri?','Forgot password?','Mot de passe oublié ?'),'inline')}</div><p id="formMessage" role="alert"></p></form>${demoRolePicker()}</section></div><nav class="access-links" aria-label="${tr('Usajili','Registration','Inscription')}">${linkButton([],tr('← Mwanzo','← Back to overview','← Retour à l’aperçu'),'inline')}${linkButton(['apply'],tr('Omba kuwa wakala','Apply as an Agent','Devenir agent'),'inline')}${linkButton(['driver-apply'],tr('Sajili dereva','Register as a Driver','S’inscrire comme conducteur'),'inline')}</nav></main>`;
}
function forgot(){return header(false)+'<main class="section shell"><section class="panel" style="max-width:520px"><h1>'+tr('Weka upya nenosiri','Reset password','Réinitialiser le mot de passe')+'</h1><p class="muted">'+tr('Weka barua pepe ya akaunti ili kuona uthibitisho wa onyesho.','Enter the account email to preview the reset confirmation.','Saisissez le courriel du compte pour voir la confirmation de démonstration.')+'</p><form id="reset"><label>'+t(F.email)+'<input type="email" required name="email"></label><div class="row" style="margin-top:12px"><button class="primary">'+tr('Omba kiungo','Request reset link','Demander un lien')+'</button>'+linkButton(['login'],loginText(),'inline')+'</div><p id="formMessage" role="status"></p></form></section></main>'}
function appForm(kind='agents'){const r={id:'',fields:{}};return header(false)+'<main class="section shell"><section class="panel" style="max-width:780px"><h1>'+(kind==='drivers'?tr('Usajili wa dereva','Driver registration','Inscription conducteur'):tr('Ombi la wakala','Agent application','Demande agent'))+'</h1><p class="muted">'+tr('Weka taarifa za biashara ili ENERSCI ihakiki ombi lako. Tumia data za mfano.','Submit business details for ENERSCI review. Use sample data.','Soumettez les informations de l’entreprise pour examen par ENERSCI. Utilisez des données fictives.')+'</p>'+editor(kind,r,true)+'</section></main>'}
const navnames={workspace:['Dashibodi','Dashboard','Tableau de bord'],reports:['Ripoti','Reports','Rapports'],access:['Ruhusa','Access controls','Contrôles d’accès'],notifications:['Arifa','Notifications','Notifications']};
function sidebar(page){
 const rr=roles[session];
 return '<aside class="side" id="sidebar">'+brand()+'<div class="sideRole">'+h(t(rr.title))+'</div>'+linkButton(['workspace'],'◫ &nbsp; '+t(navnames.workspace),page==='workspace'?'active':'')+Object.entries(groups).map(([g,title])=>{
 const keys=rr.read.filter(k=>modules[k].g===g);return keys.length?'<details '+(modules[page]?.g===g||page==='workspace'?'open':'')+'><summary>'+t(title)+'</summary>'+keys.map(k=>linkButton([k],modules[k].icon+' &nbsp; '+label(k),page===k?'active':'')).join('')+'</details>':'';
 }).join('')+linkButton(['reports'],'↗ &nbsp; '+t(navnames.reports),page==='reports'?'active':'')+(session==='admin'?linkButton(['access'],'⚿ &nbsp; '+t(navnames.access),page==='access'?'active':''):'')+'</aside>';
}
function workspace(page,title,body,headerActions=''){
 return '<div class="layout">'+sidebar(page)+'<div class="workspace"><header class="bar">'+button('menu','☰','mobileMenu','aria-label="Menu"')+'<span class="eyebrow">Tanzania · ENERSCI</span><div class="tools">'+language()+linkButton(['notifications'],'♧','',''+t(navnames.notifications))+button('signout',tr('Toka','Sign out','Déconnexion'))+'</div></header><main class="content"><div class="heading section-banner" style="--section-art:url('+sectionArtwork(page)+')"><div><div class="eyebrow">'+(modules[page]?t(groups[modules[page].g]):demo())+'</div><h1>'+h(title)+'</h1></div><div class="row">'+headerActions+'</div></div><div class="grid"><div class="main">'+body+'</div>'+help(page)+'</div></main></div></div>';
}
function help(page){
 const steps=modules[page]?.flow;
 return '<aside class="help"><div class="eyebrow">'+tr('Mwongozo','Quick guide','Guide rapide')+'</div><h3>'+tr('Jinsi inavyofanya kazi','How it works','Comment ça marche')+'</h3><p>'+ (steps?tr('Tafuta rekodi, fungua maelezo na fuata hatua zilizo hapa chini. Vitendo hutegemea jukumu lako.','Search the list, open a record and follow its status. Available actions depend on your role.','Recherchez et ouvrez un dossier, puis suivez son statut. Les actions dépendent de votre rôle.'):tr('Chagua moduli kwenye menyu ili kufungua rekodi na kuona hatua zinazofuata.','Choose a module from the menu to open records and see their next steps.','Choisissez un module dans le menu pour ouvrir les dossiers et voir les prochaines étapes.'))+'</p>'+(steps?'<ol>'+steps.map(s=>'<li>'+status(s)+'</li>').join('')+'</ol>':'')+(page==='tracking'?'<p>'+tr('Ramani na maeneo ni za mfano.','Map and locations are simulated.','La carte et les positions sont simulées.')+'</p>':'')+'<hr style="border:0;border-top:1px solid var(--line)"><p>'+demo()+'</p>'+(readable('support')&&page!=='support'?linkButton(['support'],label('support'),'inline'):'')+'</aside>';
}
function metrics(keys){return keys.slice(0,4).map(k=>{
 const rs=records(k),sum=k==='payments'?rs.filter(r=>r.status==='paid').reduce((n,r)=>n+Number(r.fields.amount),0):null;
 return '<article class="kpi"><small>'+modules[k].icon+' '+label(k)+'</small><b>'+(sum===null?rs.length:money(sum))+'</b>'+linkButton([k],tr('Fungua','Open','Ouvrir')+' →','inline mutedButton')+'</article>';
 }).join('')}
function dashboard(){
 const keys=roles[session].read, highlights={admin:['agents','vehicles','agreements','payments'],management:['sales','agreements','payments','tracking'],commercial:['agents','vehicles','quotes','sales'],reviewer:['agents','drivers','agreements','clearance'],finance:['payments','reconciliation','arrears','installments'],fleet:['vehicles','tracking','alerts','service'],support:['support','alerts'],auditor:['audit','sales','payments','reconciliation'],agent:['drivers','agreements','payments','arrears'],driver:['vehicles','installments','payments','clearance']}[session].filter(readable), focus=highlights[0]??keys[0];
 if(!focus)return workspace('workspace',t(navnames.workspace),'<section class="panel">'+tr('Hakuna moduli zilizoidhinishwa.','No modules have been assigned.','Aucun module attribué.')+'</section>');
 const r=records(focus);
 const counts=regions.map(region=>r.filter(row=>row.fields.region===region).length);
 const useRegion=counts.some(Boolean);
 const buckets=useRegion?regions.map((region,i)=>[region,counts[i]]):modules[focus].flow.map(s=>[status(s),r.filter(row=>row.status===s).length]);
 const peak=Math.max(1,...buckets.map(([,n])=>n));
 const title=session==='driver'?people[0]:session==='agent'?firms[0]:t(roles[session].title);
 const split='<div class="split"><section class="panel"><h3>'+tr('Usambazaji wa rekodi','Record distribution','Répartition des dossiers')+'</h3><div class="chart" role="img" aria-label="'+h(label(focus))+'">'+buckets.map(([key,n])=>'<span title="'+h(key)+' · '+n+'" style="height:'+Math.round(n/peak*100)+'%"></span>').join('')+'</div><div class="metricline"><span>'+label(focus)+'</span><b>'+r.length+'</b></div></section><section class="panel"><h3>'+tr('Hatua za kazi','Workflow status','Suivi du traitement')+'</h3>'+modules[focus].flow.map(s=>{const n=r.filter(x=>x.status===s).length;return '<div class="metricline"><span>'+status(s)+'</span><b>'+n+'</b></div><div class="pipeline" data-state="'+s+'"><b style="width:'+(n/(r.length||1)*100)+'%"></b></div>'}).join('')+'</section></div>';
 return workspace('workspace',t(navnames.workspace),'<section class="banner"><div><div class="eyebrow">'+tr('Karibu KasiEV','Welcome to KasiEV','Bienvenue dans KasiEV')+'</div><h2>'+h(title)+'</h2><p>'+highlights.slice(0,3).map(label).join(' · ')+'</p></div>'+pic('hero.webp')+'</section><div class="kpis">'+metrics(highlights)+'</div>'+split+'<section class="panel"><div class="heading"><h3>'+label(focus)+'</h3>'+linkButton([focus],tr('Ona zote','View all','Tout afficher')+' →','inline')+'</div>'+table(focus,r.slice(0,5))+'</section>');
}
let table;
function showField(f,v){return v===''||v==null?'—':amountField(f)?money(v):f==='role'&&roles[v]?t(roles[v].title):v}
function editable(k,r){return writable(k)&&(!['complete','rejected','matched','paid','active'].includes(r.status)||(['masters','users'].includes(k)&&r.status==='active'))}
let list;
const required=['name','email','vin','plate','region','amount','due','driverRef','vehicleRef','agentRef','paymentRef','quoteRef','leaseRef','channel','reference'];
function field(k,f,r,pub){
 const value=r.fields[f]??'', name=t(F[f]), req=required.includes(f)&&!(k==='payments'&&f==='leaseRef')?'required':'', opt=(v,label)=>'<option value="'+h(v)+'" '+(String(value)===String(v)?'selected':'')+'>'+h(label)+'</option>';
 const options=f==='region'?regions:f==='channel'?['M-Pesa','Airtel Money','Mixx by Yas','Bank Transfer']:f==='role'?Object.keys(roles):f==='model'?['MM City E2','MM Cargo E3']:null;
 if(links[f]){
  const linked=links[f], candidates=readable(linked)?records(linked):[];
  const eligible=candidates.filter(x=>{
  if(x.id===value)return true;
  if(k==='agreements'&&f==='driverRef')return x.status==='approved';
  if(k==='payments'&&f==='leaseRef')return x.status==='active';
  if(k==='payments'&&f==='saleRef')return x.status==='sent';
  return true;
 });
  return '<label>'+name+'<select name="'+f+'" '+req+'>'+opt('','—')+eligible.map(x=>opt(x.id,x.id+' · '+x.fields.name)).join('')+(value&&!eligible.some(x=>x.id===value)?opt(value,value):'')+'</select></label>';
 }
 if(options) return '<label>'+name+'<select name="'+f+'" '+req+'>'+opt('','—')+options.map(v=>opt(v,f==='role'?t(roles[v].title):v)).join('')+'</select></label>';
 if(f==='notes')return '<label class="span">'+name+'<textarea name="notes" rows="3" maxlength="700">'+h(value)+'</textarea></label>';
 if(f==='attachment')return '<label class="span">'+name+'<input type="file" name="attachment" accept="image/*,.pdf"><small>'+h(r.file?.name??'PDF / JPEG / PNG · 2 MB')+'</small></label>';
 const numeric=amountField(f)||['term','battery','odometer','latitude','longitude','radius'].includes(f);
 const range=f==='latitude'?'min="-90" max="90" step="any"':f==='longitude'?'min="-180" max="180" step="any"':f==='battery'?'min="0" max="100"':f==='term'?'min="1" max="60"':numeric?'min="0" max="999999999999" step="1"':'maxlength="150"';
 const type=numeric?'number':['date','due'].includes(f)?'date':f==='email'?'email':f==='contact'?'tel':'text';
 return '<label>'+name+'<input name="'+f+'" type="'+type+'" value="'+h(value)+'" '+range+' '+req+'></label>';
}
let editor;
function related(k,r){
 const direct=Object.entries(links).filter(([f,target])=>r.fields[f]&&record(target,r.fields[f])).map(([f,target])=>[target,record(target,r.fields[f])]);
 const children=roles[session].read.filter(key=>key!==k).flatMap(key=>records(key).filter(row=>Object.entries(links).some(([f,target])=>target===k&&row.fields[f]===r.id)).map(row=>[key,row]));
 return [...new Map([...direct,...children].map(x=>[x[1].id,x])).values()];
}
let detail;
function scheduleHtml(r){
 if(!readable('installments'))return '';
 const rs=records('installments').filter(s=>s.fields.leaseRef===r.id);
 const balance=rs.filter(s=>s.status!=='paid').reduce((n,s)=>n+Number(s.fields.amount),0);
 return '<section class="panel"><div class="heading"><h3>'+label('installments')+'</h3><b>'+money(balance)+' '+tr('salio','balance','solde')+'</b></div>'+table('installments',rs)+'</section>';
}
function transitions(k,r,next){
 if(!writable(k)||(!editable(k,r)&&!(k==='sales'&&r.status==='paid')&&!(['users','masters'].includes(k)&&['active','disabled'].includes(r.status))))return [];
 const options=[];
 if(['users','masters'].includes(k)&&r.status==='active')options.push('disabled');
 if(['users','masters'].includes(k)&&r.status==='disabled')options.push('review');
 if(next&&modules[k].flow.includes(r.status)&&!(session==='agent'&&k==='agreements')&&!(session==='commercial'&&k==='sales'&&next==='paid')&&!(session==='commercial'&&k==='agents'&&next==='approved')&&!(k==='installments'&&next==='overdue'&&r.fields.due>today())&&!(k==='agreements'&&['active','complete'].includes(next))&&!(k==='payments'&&session==='driver'))options.push(next);
 if(k==='installments'&&['open','overdue'].includes(r.status)&&!options.includes('paid'))options.push('paid');
 if(k==='reconciliation'&&r.status==='review')options.push('exception');
 if(k==='reconciliation'&&r.status==='exception')options.push('review');
 if(['agents','drivers','quotes','agreements','clearance'].includes(k)&&['review','sent'].includes(r.status))options.push('rejected');
 return options.filter(s=>!['approved','rejected','matched','paid','active','complete','disabled'].includes(s)||permits(k,'approve'));
}
let reports;
let access;
function notifications(){
 const flags=['overdue','offline','exception','review','open'];
 return workspace('notifications',t(navnames.notifications),'<section class="panel">'+roles[session].read.flatMap(k=>records(k).filter(r=>flags.includes(r.status)).slice(0,3).map(r=>'<div class="metricline"><span>'+linkButton([k,r.id],h(r.id)+' · '+label(k),'inline')+'</span>'+badge(r.status)+'</div>')).join('')+'</section>');
}
function draw(){
 document.documentElement.lang=['sw','en','fr'][lang];
 const path=location.hash.slice(1).split('/').map(s=>{try{return decodeURIComponent(s)}catch{return s}});
 const [p,id,mode,source]=path;
 if(nav.key!==p)nav={key:p,p:0};
 if(['','login','forgot','apply','driver-apply'].includes(p)){app.innerHTML=p==='login'?login():p==='forgot'?forgot():p==='apply'?appForm():p==='driver-apply'?appForm('drivers'):home();return}
 if(!session){go('login');return}
 if(p==='workspace'){app.innerHTML=dashboard();return}
 if(p==='reports'){app.innerHTML=reports(p);return}
 if(p==='access'&&session==='admin'){app.innerHTML=access();return}
 if(p==='notifications'){app.innerHTML=notifications();return}
 if(!Object.hasOwn(modules,p)||!readable(p)){app.innerHTML=workspace('workspace',tr('Ufikiaji umezuiwa','Access restricted','Accès restreint'),'<section class="panel">'+linkButton(['workspace'],t(navnames.workspace),'primary')+'</section>');return}
 const r=id&&id!=='new'?record(p,id):null;
 if(id==='new'&&creatable(p)){
  const parent=mode&&links[mode]&&modules[p].fields.includes(mode)?record(links[mode],source):null;
  const fields=parent?{...parent.fields,[mode]:parent.id}:{}; delete fields.attachment;
  if(p==='payments')Object.assign(fields,{name:parent?.fields.name??'',amount:parent?.fields.installment??parent?.fields.amount??'',date:today()});
  if(p==='agreements')Object.assign(fields,{term:24,date:today()});
  app.innerHTML=workspace(p,tr('Rekodi mpya','New record','Nouveau dossier')+' · '+label(p),'<section class="panel">'+editor(p,{id:'',fields})+'</section>');return;
 }
 if(r&&mode==='edit'&&editable(p,r)){app.innerHTML=workspace(p,r.id+' · '+label(p),'<section class="panel">'+editor(p,r)+'</section>');return}
 app.innerHTML=r?detail(p,r):list(p);
}
function log(name,ref,note='',before='',after=''){
 const entity=primaryKeys.find(k=>ref.startsWith(modules[k].prefix+'-'))??'Access / Session';
 db.audit.unshift({id:newId('audit'),status:'complete',fields:{name,role:session??'agent',reference:ref,date:today(),notes:note,action:name,actor:session??'Public',entity,before,after},history:[]});
}
function newId(k){return modules[k].prefix+'-'+(Math.max(1000,...db[k].map(r=>Number(r.id.split('-')[1])||0))+1)}
function persist(){const delta={};for(const k of primaryKeys){const changed=db[k].filter(r=>JSON.stringify(r)!==baseRows.get(r.id));if(changed.length)delta[k]=changed}save('delta',delta)}
function loginRole(key){session=key;sessionStorage.setItem('mm-role',key);log('Login',key);persist();go('workspace')}
function download(blob,filename){
 const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=filename;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);
}
function exportCsv(k,selection=records(k)){
 const cols=modules[k].fields.filter(f=>f!=='attachment'), csv=v=>'"'+String(v??'').replace(/^[=+@-]/,"'$&").replace(/"/g,'""')+'"';
 const rows=[['ID',tr('Hali','Status','Statut'),...cols.map(f=>t(F[f]))],...selection.map(r=>[r.id,status(r.status),...cols.map(f=>r.fields[f])])];
 download(new Blob(['\ufeff'+rows.map(r=>r.map(csv).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'}),k+'.csv');
}
let jpeg;
let pdf;
const msg=(w,e,f)=>tr(w,e,f);
function error(s){const el=document.querySelector('#formMessage');if(el){el.textContent=s;el.className='notice danger'}else notice(s)}
function change(k,r,s,note=''){
 const before=r.status;
 r.status=s;r.history.push({date:today(),status:s,by:t(roles[session].title),note});
 log('Status: '+s,r.id,note,before,s);
}
function create(k,fields,s,owner,file){
 const r={id:newId(k),status:s,agent:owner.agent,driver:owner.driver,fields,photo:k==='vehicles'||k==='handovers'?(fields.model==='MM Cargo E3'?'trike.webp':'bike.webp'):'',history:[{date:today(),status:s,by:session?t(roles[session].title):'Public'}]};
 if(file)r.file=file;
 db[k].unshift(r);log('Created',r.id);return r;
}
function makeSchedule(lease){
 if(db.installments.some(r=>r.fields.leaseRef===lease.id))return;
 const wanted=Number(lease.fields.amount)-Number(lease.fields.deposit),term=Number(lease.fields.term),start=new Date((lease.fields.date||today())+'T00:00:00Z');
 for(let i=0;i<term;i++){
  const next=new Date(Date.UTC(start.getUTCFullYear(),start.getUTCMonth()+i+1,1));
  const end=new Date(Date.UTC(next.getUTCFullYear(),next.getUTCMonth()+1,0)).getUTCDate();
  next.setUTCDate(Math.min(start.getUTCDate(),end));
  const dueDate=lease.fields.plan==='Lump-sum purchase'?(lease.fields.due||lease.fields.date||today()):next.toISOString().slice(0,10);
  create('installments',{name:lease.fields.name+' · '+(i+1)+'/'+term,leaseRef:lease.id,due:dueDate,amount:Math.floor(wanted/term)+(i<wanted%term?1:0),notes:''},'open',lease);
 }
}
function applyPayment(r){
 const lease=any('agreements',r.fields.leaseRef),invoice=any('sales',r.fields.saleRef);
 if(invoice){
  const collected=db.payments.filter(x=>x.status==='paid'&&x.fields.saleRef===invoice.id).reduce((n,x)=>n+Number(x.fields.amount),0);
  if(collected>=Number(invoice.fields.amount)&&invoice.status==='sent')change('sales',invoice,'paid',r.id);
 }
 if(lease){
  let available=db.payments.filter(x=>x.status==='paid'&&x.fields.leaseRef===lease.id).reduce((n,x)=>n+Number(x.fields.amount),0);
  const schedule=db.installments.filter(x=>x.fields.leaseRef===lease.id).sort((a,b)=>a.fields.due.localeCompare(b.fields.due));
  for(const due of schedule){
   available-=Number(due.fields.amount);
   if(available>=0&&due.status!=='paid')change('installments',due,'paid',r.id);
  }
 }
}
function transition(k,r,s,note){
 const next=modules[k].flow[modules[k].flow.indexOf(r.status)+1];
 if(!transitions(k,r,next).includes(s))return;
 const field=r.fields, lease=any('agreements',field.leaseRef),vehicle=any('vehicles',field.vehicleRef);
 const fail=(sw,en,fr)=>{throw new Error(tr(sw,en,fr))};
 if(k==='contracts'&&s==='approved'&&!r.file)fail('Ambatisha mkataba uliosainiwa.','Attach the signed agreement before approval.','Joignez le contrat signé avant validation.');
 if(k==='devices'&&s==='active'&&!field.acceptance?.trim())fail('Weka ushahidi wa majaribio.','Record test evidence before commissioning.','Ajoutez la preuve des tests avant la mise en service.');
 if(k==='reconciliation'&&s==='matched'){
  const payment=any('payments',field.paymentRef);
  if(payment?.status!=='paid'||!field.statement||Number(field.variance)!==0||Number(payment.fields.amount)!==Number(field.amount))fail('Hakiki taarifa na tofauti ya kiasi.','A cleared payment, statement reference, matching amount and zero variance are required.','Un paiement confirmé, une référence de relevé, un montant identique et un écart nul sont requis.');
 }
 if(k==='quotes'&&s==='approved'){
  if(any('agents',field.agentRef)?.status!=='approved'||!vehicle||!['ready','reserved'].includes(vehicle.status)||db.quotes.some(x=>x!==r&&x.status==='approved'&&x.fields.vehicleRef===vehicle.id))fail('Wakala na gari lazima viwe tayari.','An approved Agent and an available vehicle are required.','Un agent approuvé et un véhicule disponible sont requis.');
  change('vehicles',vehicle,'reserved',r.id);
 }
 if(k==='sales'&&s==='sent'){
  const quote=any('quotes',field.quoteRef);
  if(!quote||quote.status!=='approved'||quote.fields.vehicleRef!==field.vehicleRef||quote.fields.agentRef!==field.agentRef||Number(quote.fields.amount)!==Number(field.amount)||db.sales.some(x=>x!==r&&x.fields.quoteRef===quote.id&&['sent','paid','complete'].includes(x.status)))fail('Chagua nukuu iliyoidhinishwa inayolingana.','Use a matching approved quotation that has not already been invoiced.','Utilisez un devis approuvé correspondant et encore non facturé.');
 }
 if(k==='sales'&&s==='paid'){
  const paid=db.payments.filter(p=>p.status==='paid'&&p.fields.saleRef===r.id).reduce((n,p)=>n+Number(p.fields.amount),0);
  if(paid<Number(field.amount))fail('Thibitisha malipo ya ankara kwanza.','Confirm invoice payments before marking this invoice paid.','Confirmez les paiements avant de marquer la facture payée.');
 }
 if(k==='sales'&&s==='complete'&&vehicle){
  vehicle.agent=r.agent;change('vehicles',vehicle,'complete',r.id);
 }
 if(k==='agreements'&&s==='approved'){
  if(any('drivers',field.driverRef)?.status!=='approved'||!db.sales.some(x=>x.status==='complete'&&x.fields.vehicleRef===field.vehicleRef&&x.fields.agentRef===field.agentRef)||db.agreements.some(x=>x!==r&&['active','approved'].includes(x.status)&&(x.fields.vehicleRef===field.vehicleRef||x.fields.driverRef===field.driverRef)))fail('Hitaji dereva aliyehakikiwa na gari lililouzwa kwa wakala huyu.','An approved Driver and a vehicle sold to this Agent are required. The Driver and vehicle must be free of other active leases.','Un conducteur approuvé et un véhicule vendu à cet agent sont requis. Aucun autre contrat actif ne doit leur être associé.');
 }
 if(k==='handovers'&&s==='complete'){
  if(!lease||lease.status!=='approved'||field.vehicleRef!==lease.fields.vehicleRef||field.driverRef!==lease.fields.driverRef||!r.file||!note.trim())fail('Hitaji mkataba ulioidhinishwa, picha na maelezo ya ukaguzi.','Select a matching approved lease, attach evidence, and enter inspection notes.','Sélectionnez un contrat approuvé correspondant et joignez une preuve et des notes d’inspection.');
  if(vehicle){vehicle.driver=lease.driver;vehicle.fields.odometer=field.odometer;vehicle.fields.battery=field.battery}
  change('agreements',lease,'active',r.id);makeSchedule(lease);
 }
 if(k==='payments'&&s==='paid'){
  if((lease?.status!=='active'&&any('sales',field.saleRef)?.status!=='sent')||!field.reference)fail('Unganisha malipo na mkataba au ankara.','Link this payment to a lease or invoice.','Associez ce paiement à un contrat ou une facture.');
 }
 if(k==='clearance'&&['approved','complete'].includes(s)){
  const schedule=db.installments.filter(x=>x.fields.leaseRef===lease?.id);
  if(!lease||lease.status!=='active'||lease.fields.vehicleRef!==field.vehicleRef||lease.fields.driverRef!==field.driverRef||!schedule.length||schedule.some(x=>x.status!=='paid'))fail('Lipa awamu zote kabla ya kuhamisha umiliki.','All instalments on the linked active lease must be paid before transfer.','Toutes les échéances du contrat actif doivent être payées avant le transfert.');
  if(s==='complete'){if(!r.file)fail('Ambatisha hati ya uhamisho.','Attach the ownership transfer document.','Joignez le document de transfert de propriété.');change('agreements',lease,'complete',r.id)}
 }
 change(k,r,s,note);
 if(k==='payments'&&s==='paid'){
  applyPayment(r);
  if(!db.reconciliation.some(x=>x.fields.paymentRef===r.id))create('reconciliation',{name:field.name,paymentRef:r.id,amount:field.amount,channel:field.channel,reference:field.reference,date:field.date,notes:''},'review',r);
 }
 if(k==='installments'&&s==='overdue'&&!db.arrears.some(x=>x.fields.leaseRef===field.leaseRef&&x.fields.due===field.due))create('arrears',{name:field.name,leaseRef:field.leaseRef,amount:field.amount,due:field.due,contact:'',notes:''},'open',r);
 persist();draw();notice(status(s));
}
function confirmTransition(k,r,s){
 const d=document.createElement('dialog');
 d.innerHTML='<form method="dialog"><h2>'+status(s)+'</h2><label>'+t(F.notes)+'<textarea name="notes" rows="3" maxlength="700" '+(['rejected','exception','disabled'].includes(s)?'required minlength="4"':'')+'>'+h(r.fields.notes??'')+'</textarea></label><div class="row" style="margin-top:12px"><button class="primary">'+tr('Thibitisha','Confirm','Confirmer')+'</button>'+button('close',tr('Ghairi','Cancel','Annuler'))+'</div><p id="formMessage" role="alert"></p></form>';
 document.body.append(d);d.addEventListener('close',()=>d.remove());
 d.querySelector('form').addEventListener('submit',e=>{e.preventDefault();const checkpoint=JSON.stringify(db);try{transition(k,r,s,new FormData(e.target).get('notes'));d.close()}catch(ex){db=JSON.parse(checkpoint);r=record(k,r.id);d.querySelector('#formMessage').textContent=ex.message}});
 d.showModal();
}
async function storageFile(file){
 if(!file?.size)return null;
 if(file.size>2*1024*1024||!['image/jpeg','image/png','image/webp','application/pdf'].includes(file.type))throw new Error(tr('Tumia PDF, JPEG, PNG au WebP hadi MB 2.','Use PDF, JPEG, PNG or WebP up to 2 MB.','Utilisez un PDF, JPEG, PNG ou WebP de 2 Mo maximum.'));
 const data=await new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsDataURL(file)});
 return {name:file.name,data};
}
async function submitRecord(form,fd){
 const k=form.dataset.k,id=form.dataset.id,pub=form.dataset.public==='1',existing=id?record(k,id):null;
 if(!pub&&(id?(!existing||!editable(k,existing)):!creatable(k)))return;
 const fields=Object.fromEntries(modules[k].fields.filter(f=>f!=='attachment').map(f=>[f,String(fd.get(f)??'').trim()]));
 const fail=(sw,en,fr)=>{throw new Error(tr(sw,en,fr))};
 if(!fields.name)fail('Jina linahitajika.','Name is required.','Le nom est obligatoire.');
 for(const [f,target] of Object.entries(links))if(fields[f]&&fields[f]!==existing?.fields[f]&&!record(target,fields[f]))fail('Chagua rekodi inayoruhusiwa.','Select a record your role can access.','Sélectionnez un dossier accessible à votre rôle.');
 if(k==='payments'&&(Number(fields.amount)<=0||Boolean(fields.leaseRef)===Boolean(fields.saleRef)))fail('Weka kiasi chanya, pamoja na mkataba au ankara moja.','Enter a positive amount and exactly one lease or invoice.','Saisissez un montant positif et un seul contrat ou une seule facture.');
 if(k==='payments'&&fields.leaseRef&&any('agreements',fields.leaseRef)?.status!=='active')fail('Chagua mkataba unaoendelea.','Select an active lease.','Sélectionnez un contrat actif.');
 if(k==='agreements'){
  const terms={'Lump-sum purchase':1,'12 months':12,'24 months':24,'36 months':36};
  if(Object.hasOwn(terms,fields.plan))fields.term=String(terms[fields.plan]);
  if(fields.plan==='Lump-sum purchase')fields.deposit='0';
  if(fields.plan==='Custom'&&(!fields.rationale||Number(fields.term)>60||Number(fields.term)<1))fail('Ongeza sababu na muda wa miezi 1–60.','Custom plans require a rationale and a term of 1–60 months.','Un plan personnalisé exige un motif et une durée de 1 à 60 mois.');
 }
 if(k==='agreements'&&(!(Number(fields.term)>0)||Number(fields.amount)<=Number(fields.deposit)))fail('Weka muda na kiasi kikubwa kuliko amana.','Enter a term and a total greater than the deposit.','Saisissez une durée et un total supérieur à l’acompte.');
 const unique=k==='vehicles'?['plate','vin']:k==='payments'?['reference']:k==='users'?['email']:[];
 for(const f of unique)if(db[k].some(r=>r.id!==id&&String(r.fields[f]).toLowerCase()===fields[f].toLowerCase()))fail('Thamani hii tayari inatumika.','This value is already in use.','Cette valeur est déjà utilisée.');
 const sponsor=pub&&k==='drivers'?any('agents',fields.agentCode):null;
 if(pub&&k==='drivers'&&sponsor?.status!=='approved')fail('Weka msimbo wa wakala aliyeidhinishwa.','Enter an approved Agent code, for example AGT-1001.','Saisissez un code agent approuvé, par exemple AGT-1001.');
 const anchor=sponsor||any('agreements',fields.leaseRef)||any('drivers',fields.driverRef)||any('agents',fields.agentRef)||any('sales',fields.saleRef)||any('quotes',fields.quoteRef)||any('vehicles',fields.vehicleRef);
 if(k==='agreements'&&session==='agent')fields.agentRef=code('agents',0);
 if(k==='agreements')fields.installment=String(Math.ceil((Number(fields.amount)-Number(fields.deposit))/Number(fields.term)));
 if(k==='agreements'&&anchor&&fields.agentRef&&any('agents',fields.agentRef)?.agent!==anchor.agent)fail('Chagua dereva wa wakala aliyechaguliwa.','Choose a Driver assigned to the selected Agent.','Choisissez un conducteur rattaché à l’agent sélectionné.');
 const owner={agent:session==='agent'&&!pub?0:anchor?.agent??existing?.agent??(k==='agents'?newId(k):-1),driver:pub&&k==='drivers'?newId(k):session==='driver'&&!pub?0:anchor?.driver??existing?.driver??(k==='drivers'?newId(k):-1)};
 validateFields(k,fields,id);
 const file=await storageFile(fd.get('attachment'));
 const gallery=await Promise.all(fd.getAll('gallery').filter(f=>f.size).map(storageFile));
 const checkpoint=JSON.stringify(db);
 try{
  let r=existing;
  if(r){const changed=Object.keys(fields).filter(f=>String(r.fields[f]??'')!==fields[f]);const before=changed.map(f=>f+'='+String(r.fields[f]??'')).join(' | ');const after=changed.map(f=>f+'='+fields[f]).join(' | ');r.fields=fields;r.agent=owner.agent;r.driver=owner.driver;if(file)r.file=file;if(changed.length&&['users','masters'].includes(k)&&r.status==='active')change(k,r,'review','Configuration updated');log('Updated',id,file||gallery.length?'Attachments updated':'',before,after);r.history.push({date:today(),status:r.status,by:t(roles[session].title)});}
  else r=create(k,fields,pub?'review':modules[k].flow[0],owner,file);
  if(gallery.length)r.gallery=gallery;
  persist();
  if(pub){form.reset();const m=document.querySelector('#formMessage');m.className='notice';m.textContent=tr('Ombi limepokelewa','Application received','Demande reçue')+' · '+r.id}
  else go(k,r.id);
 }catch(e){db=JSON.parse(checkpoint);throw e}
}
document.addEventListener('click',e=>{
 const b=e.target.closest('button[data-act]');if(!b||b.disabled)return;
 const d=b.dataset;
 if(d.act==='go'){if(handoffGo(d.route))return;if(location.hash===d.route||(!location.hash&&d.route==='#'))draw();else location.hash=d.route}
 if(d.act==='role'&&Object.hasOwn(roles,d.role)){
  chosen=d.role;const form=document.querySelector('#loginForm');form.elements.email.value=demoEmail(chosen);form.elements.password.value=demoPassword(chosen);
  form.requestSubmit();
 }
 if(d.act==='menu')document.querySelector('#sidebar').classList.toggle('open');
 if(d.act==='signout'){session=null;chosen='';sessionStorage.removeItem('mm-role');go('login')}
 if(d.act==='page'){nav.p+=Number(d.delta);draw()}
 if(d.act==='close')b.closest('dialog').close();
 if(!d.k||!readable(d.k))return;
 const r=d.id&&record(d.k,d.id);
 if(d.act==='csv'&&permits(d.k,'export'))exportCsv(d.k,filterRows(d.k,nav.filters));
 if(d.act==='pdf'&&r&&permits(d.k,'export'))pdf(d.k,[r],true).catch(e=>notice(e.message));
 if(d.act==='reportPdf'&&permits(d.k,'export'))pdf(d.k,filterRows(d.k,nav.filters),false).catch(e=>notice(e.message));
 if(d.act==='transition'&&r)confirmTransition(d.k,r,d.status);
});
document.addEventListener('change',e=>{
 if(e.target.id==='language'){lang=Number(e.target.value);save('lang',lang);draw()}
 if(e.target.id==='status'){nav.s=e.target.value;nav.p=0;draw()}
});
document.addEventListener('input',e=>{
 if(e.target.id==='find'){nav.q=e.target.value;nav.p=0;const at=e.target.selectionStart;draw();const box=document.querySelector('#find');box.focus();box.setSelectionRange(at,at)}
});
document.addEventListener('submit',async e=>{
 const form=e.target;if(!['loginForm','reset','editor'].includes(form.id))return;
 e.preventDefault();const data=new FormData(form);
 if(form.id==='loginForm'){
  const k=Object.keys(roles).find(key=>demoEmail(key)===data.get('email')&&demoPassword(key)===data.get('password'));
  if(k&&!(k!=='admin'&&['disabled','draft','review'].includes(any('users',code('users',Object.keys(roles).indexOf(k)))?.status)))loginRole(k);else error(tr('Kitambulisho si sahihi.','These demo credentials are invalid.','Ces identifiants de démonstration sont incorrects.'));
 }
 if(form.id==='reset'){
  const m=document.querySelector('#formMessage');m.className='notice';m.textContent=tr('Ombi la kuweka upya limepokelewa katika onyesho.','Reset request received in the demo.','Demande de réinitialisation reçue dans la démo.');
 }
 if(form.id==='editor'){
  const b=form.querySelector('button[type=submit],button:not([type])');b.disabled=true;
  try{await submitRecord(form,data)}catch(ex){error(ex.message)}finally{b.disabled=false}
 }
});
window.addEventListener('hashchange',()=>{draw();window.scrollTo(0,0)});

document.addEventListener('change',event=>{
 if(event.target.id!=='demo-role')return;
 chosen=event.target.value;
 const launch=document.querySelector('#open-demo');
 launch.dataset.role=chosen;
 launch.disabled=!chosen;
});
