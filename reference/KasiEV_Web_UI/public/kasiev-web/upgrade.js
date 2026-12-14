'use strict';
const ui=tr;
const flags=['🇹🇿','🇬🇧','🇫🇷'];
const icons={open:'↗',edit:'✎',download:'⇩',audit:'≡',attach:'⌑',review:'✓',filter:'☷',more:'⋯',controls:'⏻'};
const copies={overview:loc('Muhtasari','Overview','Vue d’ensemble'),documents:loc('Nyaraka na picha','Documents and photos','Documents et photos'),workflow:loc('Hatua za idhini','Approval workflow','Circuit d’approbation'),audit:loc('Historia ya ukaguzi','Audit history','Historique d’audit'),schedule:loc('Ratiba ya malipo','Payment schedule','Échéancier'),filters:loc('Vichujio','Filters','Filtres'),clear:loc('Futa vichujio','Clear filters','Effacer les filtres'),apply:loc('Chuja','Apply filters','Filtrer'),results:loc('Rekodi','Records','Dossiers'),control:loc('Udhibiti wa EV · Onyesho','EV controls · Simulation','Commandes VE · Simulation')};
const T=k=>t(copies[k]);
const priorLanguage=language;
const priorHome=home;
const priorField=field;
const priorDashboard=dashboard;
language=()=>priorLanguage().replace('>Kiswahili<','>'+flags[0]+' &nbsp; Kiswahili<').replace('>English<','>'+flags[1]+' &nbsp; English<').replace('>Français<','>'+flags[2]+' &nbsp; Français<');
const heading=(over,title,copy='')=>'<div class="section-title"><div class="eyebrow">'+over+'</div><h2>'+title+'</h2>'+(copy?'<p class="muted">'+copy+'</p>':'')+'</div>';
home=function(){
 const how=[
  ['01','◎',loc('Thibitisha na uza','Verify and sell','Vérifier et vendre'),loc('Hakiki ombi la wakala. Andaa nukuu, hifadhi gari na thibitisha mauzo.','Review an Agent application, issue a quote, reserve a vehicle and clear the sale.','Examinez la demande, émettez un devis, réservez un véhicule et confirmez la vente.')],
  ['02','▧',loc('Saini na kabidhi','Sign and hand over','Signer et remettre'),loc('Hakiki dereva, idhinisha mkataba na rekodi ushahidi wa makabidhiano.','Verify the Driver, approve the agreement and record handover evidence.','Vérifiez le conducteur, approuvez le contrat et documentez la remise.')],
  ['03','▰',loc('Kusanya na linganisha','Collect and reconcile','Encaisser et rapprocher'),loc('Fuatilia awamu, linganisha taarifa na toa risiti.','Track instalments, match settlement statements and issue receipts.','Suivez les échéances, rapprochez les relevés et émettez des reçus.')],
  ['04','✓',loc('Funga na hamisha','Clear and transfer','Clôturer et transférer'),loc('Hakiki salio, andaa hati na uhamishe umiliki.','Clear the balance, record the certificate and transfer ownership.','Soldez le contrat, enregistrez le certificat et transférez la propriété.')]
 ];
 const personas=[['management','person3.webp',loc('Idhini, fedha na shughuli za magari.','Approvals, financial oversight and fleet operations.','Approbations, supervision financière et gestion de flotte.')],['agent','person1.webp',loc('Magari, madereva na makabidhiano.','Vehicles, Drivers and handovers.','Véhicules, conducteurs et remises.')],['driver','person2.webp',loc('Gari lako, ratiba na risiti.','Your vehicle, schedule and receipts.','Votre véhicule, vos échéances et reçus.')]];
 const menu='<nav class="product-nav" aria-label="'+ui('Urambazaji','Product navigation','Navigation du produit')+'">'+[['platform',ui('Jukwaa','Platform','Plateforme')],['how',ui('Jinsi inavyofanya kazi','How it works','Fonctionnement')],['teams',ui('Nafasi za kazi','Workspaces','Espaces de travail')]].map(([id,name])=>'<a href="#'+id+'" data-section="'+id+'">'+name+'</a>').join('')+'</nav>';
 return priorHome().replace('<div class="tools">',menu+'<div class="tools">').replace('<section class="section shell">','<section class="section shell" id="platform">').replace('class="row">','class="row">'+linkButton(['driver-apply'],ui('Sajili dereva','Register as a Driver','S’inscrire comme conducteur'),'ghost')).replace('</main>',`<section class="section home-how" id="how"><div class="shell">${heading('ENERSCI',ui('Jinsi inavyofanya kazi','How it works','Comment ça marche'))}<div class="cards journey">${how.map(([n,ic,title,copy])=>`<article class="panel"><div class="journey-icon"><span>${ic}</span><small>${n}</small></div><h3>${t(title)}</h3><p class="muted">${t(copy)}</p></article>`).join('')}</div></div></section>
 <section class="section shell" id="teams">${heading('KasiEV',ui('Nafasi za kazi','Workspaces by role','Espaces par rôle'))}<div class="cards personas">${personas.map(([key,f,copy])=>`<article class="card">${pic(f)}<div><h3>${t(roles[key].title)}</h3><p>${t(copy)}</p></div></article>`).join('')}</div></section>
 <section class="home-fleet dark"><div class="section shell fleet-grid"><div>${heading('Tanzania',ui('Magari na uendeshaji','Vehicles and fleet operations','Véhicules et exploitation'),ui('Fuatilia betri, matengenezo, maeneo ya uendeshaji na arifa kutoka kwenye dashibodi.','Follow battery condition, maintenance, operating zones and alerts from the fleet workspace.','Suivez la batterie, l’entretien, les zones et les alertes depuis l’espace flotte.'))}<div class="home-stats"><div><b>${db.vehicles.length.toLocaleString()}</b><span>${ui('Magari ya mfano','Sample vehicles','Véhicules fictifs')}</span></div><div><b>24</b><span>${ui('Miezi ya data','Months of history','Mois d’historique')}</span></div><div><b>3</b><span>${ui('Lugha','Languages','Langues')}</span></div></div></div>${publicPreview()}</div></section>
 <section class="section shell">${heading('',ui('Maswali ya kawaida','Frequently asked questions','Questions fréquentes'))}<div class="faq">${[[loc('Ninawezaje kuingia?','How do I sign in?','Comment me connecter ?'),loc('Chagua Ingia, kisha chagua jukumu la onyesho.','Select Log in, then choose a demo role to open its workspace.','Sélectionnez Connexion, puis choisissez un rôle de démonstration.')],[loc('Wakala anaanzia wapi?','Where does an Agent start?','Par où commence un agent ?'),loc('Jaza ombi la wakala kwenye ukurasa huu.','Use the Agent application on this page to submit business details for review.','Utilisez le formulaire de demande agent sur cette page.')],[loc('Naweza kuona malipo na GPS?','Can I explore payments and GPS?','Puis-je explorer les paiements et le GPS ?'),loc('Chagua jukumu la fedha au usimamizi wa magari.','Choose a Finance or Fleet role to explore the simulated workflows.','Choisissez un rôle Finance ou Flotte pour explorer les parcours simulés.')]].map(([q,a])=>`<details><summary>${t(q)}</summary><p>${t(a)}</p></details>`).join('')}</div></section>
 <section class="section dark final-cta"><h2>${ui('Fungua nafasi yako ya kazi','Open your workspace','Ouvrez votre espace')}</h2>${linkButton([session?'workspace':'login'],loginText()+' →','mint')}</section></main>`);
};
const tabRoute=(k,r,tab)=>[k,r.id,tab];
const glyphButton=(action,icon,name,attrs)=>button(action,icon,'icon action-icon','title="'+h(name)+'" aria-label="'+h(name)+'" '+attrs);
const recordAttrs=(k,r)=>'data-k="'+k+'" data-id="'+h(r.id)+'"';
function valueDate(r){return r.fields.date||r.fields.due||r.history?.[0]?.date||''}
function regionOf(r){return r.fields.region||any('vehicles',r.fields.vehicleRef)?.fields.region||any('agreements',r.fields.leaseRef)?.fields.region||''}
function filterRows(k,filters={}){
 return records(k).filter(r=>{
  const f=r.fields, date=valueDate(r), value=Number(f.amount);
  return (!filters.q||[r.id,...Object.values(f)].some(v=>String(v).toLowerCase().includes(filters.q.toLowerCase())))&&
  (!filters.status||r.status===filters.status)&&(!filters.region||regionOf(r)===filters.region)&&
  (!filters.category||[f.category,f.channel,f.severity,f.role,f.model,f.risk,f.condition,f.entity].includes(filters.category))&&
  (!filters.from||date>=filters.from)&&(!filters.to||date<=filters.to)&&
  (filters.min===''||filters.min==null||value>=Number(filters.min))&&(filters.max===''||filters.max==null||value<=Number(filters.max));
 });
}
const filterLabel=loc('Tafuta kwa jina, namba au kumbukumbu','Search name, ID or reference','Rechercher un nom, ID ou référence');
function filterForm(k,opts={},report=false){
 const rs=records(k), options=(values,value,caption,formatter=v=>v)=>'<option value="">'+h(caption)+'</option>'+values.map(v=>'<option value="'+h(v)+'" '+(v===value?'selected':'')+'>'+h(formatter(v))+'</option>').join('');
 const categories=[...new Set(rs.map(r=>r.fields.category||r.fields.channel||r.fields.role||r.fields.model||r.fields.risk||r.fields.condition||r.fields.entity).filter(Boolean))].sort();
 function input(name,type,label){return '<label>'+label+'<input name="'+name+'" type="'+type+'" value="'+h(opts[name]??'')+'" '+(type==='number'?'min="0" step="1"':'')+'></label>'}
 const moduleOptions=roles[session].read.map(m=>'<option value="'+m+'" '+(k===m?'selected':'')+'>'+label(m)+'</option>').join('');
 return `<form class="filterform" data-filter="${k}"><div class="filtergrid">${report?'<label>'+ui('Aina ya ripoti','Report type','Type de rapport')+'<select id="reportType" name="module">'+moduleOptions+'</select></label>':''}
 ${input('q','search',t(filterLabel))}<label>${ui('Hali','Status','Statut')}<select name="status">${options([...new Set(rs.map(r=>r.status))],opts.status,ui('Zote','All statuses','Tous les statuts'),status)}</select></label>
 ${k!=='audit'?'<label>'+t(F.region)+'<select name="region">'+options(regions,opts.region,ui('Mikoa yote','All regions','Toutes les régions'))+'</select></label>':''}
 ${categories.length?'<label>'+t(F.category)+'<select name="category">'+options(categories,opts.category,ui('Aina zote','All types','Tous les types'))+'</select></label>':''}
 ${input('from','date',ui('Kuanzia','From date','Date de début'))}${input('to','date',ui('Hadi','To date','Date de fin'))}
 ${modules[k].fields.includes('amount')?input('min','number',ui('Kiasi cha chini','Minimum TZS','Minimum TZS'))+input('max','number',ui('Kiasi cha juu','Maximum TZS','Maximum TZS')):''}</div><div class="row"><button class="primary">${T('apply')}</button>${button('clearfilters',T('clear'))}<small class="filterError" role="alert"></small></div></form>`;
}
const photoFor=(k,r)=>r.photo||(['users','support','agents','drivers'].includes(k)?'person'+(Number(r.id.split('-').at(-1))%4)+'.webp':modules[k].g==='fleet'||k==='vehicles'?'bike.webp':'');
const attachments=(k,r)=>[...(r.file?[r.file]:[]),...(r.gallery??[]),...(['agents','vehicles','drivers','handovers','service','clearance'].includes(k)&&!r.file?[{name:'KasiEV-sample-evidence.webp',data:photoFor(k,r)||'hero.webp'}]:[])];
const vehicular=k=>['vehicles','tracking','handovers','service'].includes(k);
table=function(k,rs){
 const cols=modules[k].fields.filter(f=>['kilometres','soh','soc','cycles','policy','insurer','imei','acceptance','version','amount','region','plate','due','reference','leaseRef','vehicleRef','category','date','email','role','channel'].includes(f)).slice(0,4);
 return '<div class="tablebox"><table><thead><tr><th>ID</th><th>'+t(F.name)+'</th>'+cols.map(f=>'<th>'+t(F[f])+'</th>').join('')+'<th>'+ui('Hali','Status','Statut')+'</th><th>'+ui('Vitendo','Actions','Actions')+'</th></tr></thead><tbody>'+rs.map(r=>`<tr><td><strong>${h(r.id)}</strong></td><td>${photoFor(k,r)?pic(photoFor(k,r),'thumb'):'<span class="table-icon">'+modules[k].icon+'</span>'}${h(r.fields.name)}</td>${cols.map(f=>'<td>'+h(showField(f,r.fields[f]))+'</td>').join('')}<td>${badge(r.status)}</td><td><div class="actions">${linkButton([k,r.id],icons.open,'icon',ui('Fungua','Open','Ouvrir'))}${editable(k,r)?linkButton([k,r.id,'edit'],icons.edit,'icon',ui('Hariri','Edit','Modifier')):''}${permits(k,'export')?glyphButton('pdf',icons.download,'PDF',recordAttrs(k,r)):''}<details class="rowmore"><summary title="${ui('Vitendo zaidi','More actions','Autres actions')}">${icons.more}</summary><div class="action-pop">${linkButton(tabRoute(k,r,'documents'),icons.attach+' '+T('documents'))}${linkButton(tabRoute(k,r,'audit'),icons.audit+' '+T('audit'))}${linkButton(tabRoute(k,r,'workflow'),icons.review+' '+T('workflow'))}</div></details></div></td></tr>`).join('')+'</tbody></table>'+(rs.length?'':'<p class="muted">'+ui('Hakuna rekodi','No matching records','Aucun dossier correspondant')+'</p>')+'</div>';
};
function paged(k,rs,size=12){
 nav.p=Math.max(0,Math.min(nav.p||0,Math.ceil(rs.length/size)-1));
 const first=nav.p*size;
 return table(k,rs.slice(first,first+size))+'<div class="pager"><small>'+Math.min(first+1,rs.length)+'–'+Math.min(first+size,rs.length)+' / '+rs.length.toLocaleString()+'</small><div class="row">'+button('page','‹','icon','aria-label="Previous page" data-delta="-1" '+(!nav.p?'disabled':''))+button('page','›','icon','aria-label="Next page" data-delta="1" '+((first+size)>=rs.length?'disabled':''))+'</div></div>';
}
list=function(k){
 const rows=filterRows(k,nav.filters), writableNew=creatable(k), attrs='data-k="'+k+'"';
 const controls=permits(k,'export')?button('csv','⇩ CSV','',attrs):'';
 const create=writableNew?linkButton([k,'new'],'＋ '+(k==='payments'?ui('Rekodi malipo','Record payment','Enregistrer un paiement'):k==='reconciliation'?ui('Anza ulinganishaji','Start reconciliation','Démarrer un rapprochement'):ui('Ongeza rekodi','Add record','Ajouter')),'primary'):'';
 const extra=launchSummary(k,rows);
 const map=k==='tracking'?'<details class="panel"><summary>'+ui('Ramani ya maeneo ya mfano','Simulated fleet map','Carte simulée de la flotte')+'</summary><div class="map">'+regions.map((region,i)=>{const r=rows.find(x=>x.fields.region===region);return r?linkButton([k,r.id],'⌖ '+region,'mapPin',r.id).replace('title=', 'style="left:'+(20+(i*67)%65)+'%;top:'+(17+(i*29)%70)+'%" title='):''}).join('')+'</div></details>':'';
 return workspace(k,label(k),extra+map+'<section class="panel"><h3>'+icons.filter+' '+T('filters')+'</h3>'+filterForm(k,nav.filters)+'</section><section class="panel"><div class="heading"><h3>'+T('results')+' <small class="muted">'+rows.length.toLocaleString()+'</small></h3>'+controls+'</div>'+paged(k,rows)+'</section>',create);
};
reports=function(page){
 const keys=roles[session].read,k=keys.includes(nav.report)?nav.report:keys[0];
 if(!k)return workspace(page,t(navnames[page]),'<section class="panel">—</section>');
 const rows=filterRows(k,nav.filters), sum=rows.reduce((n,r)=>n+(Number(r.fields.amount)||0),0);
 return workspace(page,t(navnames[page]),'<section class="panel"><h3>'+label(k)+'</h3>'+filterForm(k,nav.filters,true)+'</section><section class="panel"><div class="heading"><div><h3>'+ui('Hakiki kabla ya kupakua','Preview before export','Aperçu avant export')+'</h3><span class="muted">'+rows.length.toLocaleString()+' '+T('results')+(modules[k].fields.includes('amount')?' · '+money(sum):'')+'</span></div><div class="row">'+(permits(k,'export')?button('csv','⇩ CSV','','data-k="'+k+'"')+button('reportPdf','⇩ PDF','','data-k="'+k+'"'):'')+'</div></div>'+paged(k,rows)+'</section>');
};
const recordInfo=(k,r)=>'<div class="recordgrid">'+modules[k].fields.filter(f=>f!=='attachment').map(f=>'<div><small>'+t(F[f])+'</small>'+h(showField(f,r.fields[f]))+'</div>').join('')+'</div>';
function evidence(k,r){
 const images=[...(photoFor(k,r)?[{name:ui('Picha kuu','Primary image','Image principale'),data:photoFor(k,r)}]:[]),...(vehicular(k)?[{name:ui('Picha ya karibu','Vehicle close-up','Gros plan'),data:(r.fields.model==='MM Cargo E3'||r.photo==='trike.webp'?'trike-detail.webp':'bike-detail.webp')},{name:ui('Rejea ya meli','Fleet reference','Référence de flotte'),data:'hero.webp'}]:[]),...(r.gallery??[]).filter(x=>x.data.startsWith('data:image/'))];
 return '<div class="evidence-grid">'+[...new Map(images.map(x=>[x.data,x])).values()].map(x=>'<figure><a href="'+h(x.data)+'" download="'+h(x.name)+'">'+pic(x.data,'',x.name)+'</a><figcaption>'+h(x.name)+'</figcaption></figure>').join('')+'</div><h3>'+t(F.attachment)+'</h3><div class="doc-list">'+(attachments(k,r).map(x=>'<a href="'+h(x.data)+'" download="'+h(x.name)+'">⌑ &nbsp; '+h(x.name)+' <span>⇩</span></a>').join('')||'<p class="muted">'+ui('Hakuna viambatisho','No attachments','Aucune pièce jointe')+'</p>')+'</div>';
}
function auditTab(k,r){
 const rows=readable('audit')?db.audit.filter(x=>x.fields.reference===r.id):[];
 const items=rows.length?rows.map(x=>[x.fields.date,x.fields.actor,x.fields.action,x.fields.before,x.fields.after,x.fields.notes]):r.history.slice().reverse().map(x=>[x.date,x.by,status(x.status),'','',x.note]);
 return '<div class="tablebox"><table><thead><tr>'+['date','actor','action','before','after','notes'].map(f=>'<th>'+t(F[f])+'</th>').join('')+'</tr></thead><tbody>'+items.map(row=>'<tr>'+row.map(x=>'<td class="audit-cell">'+h(x||'—')+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>';
}
const linkedSteps=[
 ['agents','quotes','agentRef','approved'],['quotes','sales','quoteRef','approved'],['agreements','handovers','leaseRef','approved'],['agreements','payments','leaseRef','active'],['agreements','clearance','leaseRef','active'],['sales','payments','saleRef','sent'],['payments','reconciliation','paymentRef','paid']
];
const requestLabel=loc('Omba uzuiaji wa kuanza','Request simulated start inhibit','Demander un blocage simulé du démarrage');
const controlAllowed=()=>['fleet','admin'].includes(session)&&permits('tracking','approve');
function relatedRail(k,r){
 const list=related(k,r).slice(0,11);
 return '<aside class="help"><h3>'+ui('Rekodi zinazohusiana','Related records','Dossiers associés')+'</h3><div class="related-nav">'+(list.map(([key,row])=>linkButton([key,row.id],'<span>'+modules[key].icon+'</span><span><b>'+h(row.id)+'</b><small>'+label(key)+'</small></span><span>↗</span>')).join('')||'<p class="muted">—</p>')+'</div><div class="rail-help">'+ui('Fungua rekodi ili kufuatilia hatua inayohusiana.','Open a related record to follow the transaction.','Ouvrez un dossier lié pour suivre la transaction.')+'</div></aside>';
}
detail=function(k,r){
 const active=location.hash.split('/')[2]||'overview';
 const tabs=['overview','documents','workflow','audit',...(k==='agreements'&&readable('installments')?['schedule']:[]),...(k==='tracking'&&controlAllowed()?['control']:[])];
 const tab=tabs.includes(active)?active:'overview';
 const next=modules[k].flow[modules[k].flow.indexOf(r.status)+1];
 const flow=transitions(k,r,next).map(s=>button('transition',status(s),s==='rejected'||s==='exception'?'danger':'primary',recordAttrs(k,r)+' data-status="'+s+'"')).join('');
 const attrs=recordAttrs(k,r);
 const children=linkedSteps.filter(([a,b,,s])=>a===k&&s===r.status&&creatable(b)).map(([,b,f])=>{
  const proposed=b==='reconciliation'&&readable(b)?db[b].find(x=>x.fields.paymentRef===r.id):null;
  return proposed?linkButton([b,proposed.id,'workflow'],icons.open+' '+label(b)):linkButton([b,'new',f,r.id],'＋ '+label(b));
 }).join('');
 let body;
 if(tab==='documents')body=evidence(k,r)+(k==='contracts'&&r.status==='approved'&&!r.file&&permits(k,'export')?button('pdf','⇩ '+ui('Mkataba wa mfano','Sample agreement PDF','Exemple de contrat PDF'),'',recordAttrs(k,r)):'');
 else if(tab==='audit')body=auditTab(k,r);
 else if(tab==='schedule')body=scheduleHtml(r);
 else if(tab==='control')body=controlScreen(r);
 else if(tab==='workflow')body='<div class="journey-flow">'+modules[k].flow.map(s=>'<span class="'+(s===r.status?'selected':'')+'">'+status(s)+'</span>').join('')+'</div><div class="row">'+(flow||'<span class="muted">'+ui('Hakuna hatua inayopatikana kwa jukumu hili.','No transition is available for this role.','Aucune transition disponible pour ce rôle.')+'</span>')+'</div>'+auditTab(k,r);
 else body=(photoFor(k,r)?'<div class="record-cover">'+pic(photoFor(k,r),'',r.fields.name)+'</div>':'')+recordInfo(k,r);
 const header='<div class="row statusbar">'+badge(r.status)+children+'</div><nav class="tabs" aria-label="'+ui('Sehemu za rekodi','Record sections','Sections du dossier')+'">'+tabs.map(key=>linkButton(tabRoute(k,r,key),T(key),key===tab?'current':'')).join('')+'</nav>';
 const actions=linkButton([k],'‹ '+label(k))+(permits(k,'export')?button('pdf','⇩ PDF','',attrs):'')+(editable(k,r)?linkButton([k,r.id,'edit'],'✎ '+ui('Hariri','Edit record','Modifier'),'primary'):'');
 const html=workspace(k,r.id+' · '+r.fields.name,'<section class="panel record-panel">'+header+'<div class="tab-body">'+body+'</div></section>',actions);
 return html.replace(help(k),relatedRail(k,r));
};
function controlScreen(r){
 const state=r.control, parked=r.fields.ignition==='Parked'&&Number(r.fields.speed)===0&&r.status==='active';
 const name=state?.state==='pending'?ui('Inasubiri idhini','Pending second approval','En attente d’une seconde approbation'):state?.state==='applied'?ui('Uzuiaji wa onyesho umethibitishwa','Simulated start inhibit applied','Blocage simulé confirmé'):ui('Hakuna ombi lililotumwa','No pending request','Aucune demande en attente');
 const stage=state?.state==='pending'?(session!==state.by?button('controlrequest',ui('Idhinisha onyesho','Approve simulation','Approuver la simulation'),'primary',recordAttrs('tracking',r)+' data-operation="approve"'):''):state?.state==='applied'?button('controlrequest',ui('Ruhusu kuanza tena','Clear simulated inhibit','Lever le blocage simulé'),'',recordAttrs('tracking',r)+' data-operation="resume"'):button('controlrequest',t(requestLabel),'primary',recordAttrs('tracking',r)+' data-operation="request" '+(!parked?'disabled':''));
 return '<div class="notice">'+ui('Onyesho pekee. Mfumo huu hautumi amri kwa gari.','Simulation only. This screen records demo requests and approvals without sending vehicle commands.','Simulation uniquement. Cet écran enregistre les demandes de démonstration sans envoyer de commandes au véhicule.')+'</div><div class="recordgrid"><div><small>'+t(F.ignition)+'</small>'+h(r.fields.ignition)+'</div><div><small>'+t(F.speed)+'</small>'+h(r.fields.speed)+'</div><div><small>'+ui('Hali ya ombi','Request status','Statut de la demande')+'</small>'+name+'</div></div><p class="muted">'+ui('Gari lazima liwe limesimama. Ombi linahitaji sababu na idhini ya jukumu la pili.','The demo allows a request only for a parked vehicle and requires a reason and approval by a second role.','La simulation exige un véhicule stationné, un motif et l’approbation d’un second rôle.')+'</p><div class="row">'+stage+'</div>';
}
function controlDialog(r,op){
 if(!controlAllowed()||!r)return;
 const parked=r.fields.ignition==='Parked'&&Number(r.fields.speed)===0&&r.status==='active';
 const initial=r.control;
 if(op==='request'&&(!parked||['pending','applied'].includes(initial?.state)))return;
 if(op==='approve'&&(!parked||initial?.state!=='pending'||initial.by===session))return;
 if(op==='resume'&&initial?.state!=='applied')return;
 const d=document.createElement('dialog');
 const reasons=['Reported theft — incident under review','Workshop isolation — vehicle parked','Geofence exception — Driver contacted','Test request — sample record'];
 d.innerHTML='<form method="dialog"><h2>'+T('control')+'</h2><label>'+t(F.reason)+'<select name="reason" required><option value="">—</option>'+reasons.map(x=>'<option>'+x+'</option>').join('')+'</select></label><label style="margin:10px 0">'+t(F.notes)+'<textarea name="note" required minlength="8" maxlength="240"></textarea></label><div class="row"><button class="primary">'+ui('Thibitisha','Confirm','Confirmer')+'</button>'+button('close',ui('Ghairi','Cancel','Annuler'))+'</div></form>';
 document.body.append(d);d.addEventListener('close',()=>d.remove());
 d.querySelector('form').addEventListener('submit',e=>{
  e.preventDefault();
  const fd=new FormData(e.target),reason=String(fd.get('reason')),note=String(fd.get('note')).trim();
  if(note.length<8||!reasons.includes(reason)||!controlAllowed()||r.control!==initial)return;
  const state={request:'pending',approve:'applied',resume:'cleared'}[op];
  r.control={state,by:op==='request'?session:initial?.by,reviewer:op==='approve'?session:initial?.reviewer};
  log('EV simulation: '+op,r.id,reason+' | '+note,initial?.state??'',state);persist();d.close();draw();
 });
 d.showModal();
}
field=function(k,f,r,pub){
 const value=r.fields[f]??'';
 const opts=demoChoices[f];
 if(opts&&(f!=='category'||k==='masters'))return '<label>'+t(F[f])+'<select name="'+f+'" '+(f==='category'?'required':'')+'><option value="">—</option>'+[...new Set([...opts,...(value?[value]:[])])].map(v=>'<option '+(v===value?'selected':'')+'>'+h(v)+'</option>').join('')+'</select></label>';
 if(demoDates.has(f))return '<label>'+t(F[f])+'<input type="date" name="'+f+'" value="'+h(value)+'" '+(f==='dob'?'max="'+today()+'"':'')+'></label>';
 if(demoNumbers[f])return '<label>'+t(F[f])+'<input type="number" name="'+f+'" value="'+h(value)+'" min="'+demoNumbers[f][0]+'" max="'+demoNumbers[f][1]+'" step="'+(['motor','deviceVoltage','taxRate','factor','energy','voltage'].includes(f)?'0.01':'1')+'"></label>';
 if(f==='contact'||f==='emergencyContact')return '<label>'+t(F[f])+'<input type="tel" name="'+f+'" value="'+h(value)+'" minlength="7" maxlength="24" placeholder="+255 …"></label>';
 if(f==='agentCode'&&pub)return '<label>'+t(F[f])+'<input name="agentCode" required placeholder="AGT-1001" maxlength="30"></label>';
 if(f==='statement'&&k==='reconciliation')return '<label>'+t(F[f])+'<input name="'+f+'" value="'+h(value)+'" maxlength="100" required></label>';
 if(f==='attachment')return '<label class="span">'+t(F[f])+'<input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf"><small>'+h(r.file?.name??'PDF / JPEG / PNG / WebP · 2 MB')+'</small></label>';
 return priorField(k,f,r,pub);
};
function validateFields(k,fields,id){
 const invalid=f=>{throw new Error(t(F[f])+': '+ui('thamani si sahihi','invalid value','valeur non valide'))};
 for(const [f,v] of Object.entries(fields)){
  if(!v)continue;
  if(demoNumbers[f]&&(!Number.isFinite(Number(v))||Number(v)<demoNumbers[f][0]||Number(v)>demoNumbers[f][1]))invalid(f);
  if((demoDates.has(f)||['date','due'].includes(f))&&!/^\d{4}-\d{2}-\d{2}$/.test(v))invalid(f);
  if(['contact','emergencyContact'].includes(f)&&(!/^[+0-9 ().-]{7,24}$/.test(v)||v.replace(/\D/g,'').length<7))invalid(f);
  if((demoChoices[f]&&(f!=='category'||k==='masters'))&&!demoChoices[f].includes(v)&&any(k,id)?.fields[f]!==v)invalid(f);
  if(['vin','serial','businessId','employeeId','imei'].includes(f)&&!/[a-z0-9]{2}/i.test(v))invalid(f);
 }
 for(const [start,end] of [['date','due'],['dob','licenseExpiry'],['startDate','signedDate'],['date','deliveryDate']])if(fields[start]&&fields[end]&&fields[end]<fields[start])invalid(end);
 if(fields.dob&&fields.dob>today())invalid('dob');
 if(fields.discount&&Number(fields.discount)>Number(fields.amount))invalid('discount');
 if(k==='devices'&&!/^\d{15}$/.test(fields.imei??''))invalid('imei');
 if(k==='insurance'&&(!fields.policy||!fields.insurer||!fields.due))invalid(!fields.policy?'policy':!fields.insurer?'insurer':'due');
 if(k==='mileage'&&(!fields.date||!fields.kilometres||!fields.sourceType))invalid(!fields.date?'date':!fields.kilometres?'kilometres':'sourceType');
 if(k==='reconciliation'&&(db.reconciliation.some(r=>r.id!==id&&r.fields.paymentRef===fields.paymentRef)||any('payments',fields.paymentRef)?.status!=='paid'))invalid('paymentRef');
}
const wizardModules=['agents','vehicles','drivers','agreements','handovers','clearance','payments','reconciliation'];
const wizardNames=[loc('Taarifa za msingi','Core details','Informations principales'),loc('Taarifa za ziada','Additional details','Informations complémentaires'),loc('Ushahidi na uhakiki','Evidence and review','Preuves et vérification')];
editor=function(k,r,pub=false){
 const fields=modules[k].fields;
 const evidenceFields=['notes','attachment'];
 const basic=fields.filter(f=>!evidenceFields.includes(f)&&!(fieldSets[k]??'').split(' ').includes(f));
 const advanced=fields.filter(f=>!evidenceFields.includes(f)&&!basic.includes(f));
 const gallery=vehicular(k)?'<label class="span">'+ui('Picha za ziada za gari','Additional vehicle photos','Photos supplémentaires du véhicule')+'<input type="file" name="gallery" multiple accept="image/jpeg,image/png,image/webp"><small>JPEG / PNG / WebP · 2 MB</small></label>':'';
 const controls='<div class="row wizard-bottom"><button class="primary wizard-save">'+(pub?ui('Tuma ombi','Submit application','Envoyer la demande'):ui('Hifadhi rekodi','Save record','Enregistrer'))+'</button>'+linkButton(pub?[]:r.id?[k,r.id]:[k],ui('Ghairi','Cancel','Annuler'),'inline')+'</div><p id="formMessage" role="alert"></p>';
 const isWizard=wizardModules.includes(k);
 const steps=[basic,advanced,fields.filter(f=>evidenceFields.includes(f))];
 return '<form id="editor" data-k="'+k+'" data-id="'+h(r.id)+'" data-public="'+Number(pub)+'" '+(isWizard?'data-step="0"':'')+'>'+(isWizard?
  '<div class="wizard-header">'+wizardNames.map((name,i)=>'<span class="'+(i===0?'selected':'')+'">'+(i+1)+' · '+t(name)+'</span>').join('')+'</div>'+steps.map((set,i)=>'<div class="fields wizard-page" '+(i?'hidden':'')+'>'+set.map(f=>field(k,f,r,pub)).join('')+(i===2?gallery+'<div class="span wizard-review"></div>':'')+'</div>').join('')+'<div class="row wizard-nav">'+button('wizardprev','‹ '+ui('Nyuma','Back','Précédent'),'','hidden')+button('wizardnext',ui('Endelea','Continue','Continuer')+' ›','primary')+'</div>':
  '<div class="fields">'+fields.map(f=>field(k,f,r,pub)).join('')+gallery+'</div>')+controls+'</form>';
};
function selectStep(form,step){
 const parts=[...form.querySelectorAll('.wizard-page')];if(!parts[step])return;
 form.dataset.step=step;
 parts.forEach((p,i)=>p.hidden=i!==step);
 form.querySelectorAll('.wizard-header span').forEach((n,i)=>n.classList.toggle('selected',i===step));
 form.querySelector('[data-act=wizardprev]').hidden=step===0;
 form.querySelector('[data-act=wizardnext]').hidden=step===parts.length-1;
 if(step===parts.length-1){
  const names=[...parts[0].querySelectorAll('input,select')].filter(el=>el.value&&F[el.name]).slice(0,8);
  form.querySelector('.wizard-review').innerHTML=names.map(el=>'<div><small>'+t(F[el.name])+'</small><b>'+h(el.value)+'</b></div>').join('');
 }
}
access=function(){
 const active=Object.hasOwn(roles,nav.role)?nav.role:'fleet', target=roles[active];
 const cols=['read','write','approve','export'];
 const names=[ui('Kuona','View','Voir'),ui('Kuunda na kuhariri','Create and edit','Créer et modifier'),ui('Kuidhinisha','Approve','Approuver'),ui('Kupakua','Export','Exporter')];
 const rows=primaryKeys.map(k=>{
  const def=roleDefaults[active], rule=accessRules[active]?.[k]??{};
  const allowed=[rule.read??def.read.includes(k),rule.write??def.write.includes(k),rule.approve??def.write.includes(k),rule.export??def.read.includes(k)];
  return '<tr><td><span class="table-icon">'+modules[k].icon+'</span> '+label(k)+'</td><td>'+t(groups[modules[k].g])+'</td>'+cols.map((key,i)=>'<td><input type="checkbox" aria-label="'+h(label(k)+' '+names[i])+'" name="'+k+'.'+key+'" '+(allowed[i]?'checked':'')+' '+(active==='admin'||(k==='audit'&&(key==='write'||key==='approve'))?'disabled':'')+'></td>').join('')+'</tr>';
 }).join('');
 const sidebar='<div class="role-list">'+Object.keys(roles).map(key=>button('selectaccess',h(t(roles[key].title)),key===active?'chosen':'','data-role="'+key+'"')).join('')+'</div>';
 const scope=active==='agent'||active==='driver'?ui('Rekodi za akaunti hii pekee','Own records only','Dossiers du compte uniquement'):ui('Rekodi za shirika kwa moduli zilizoidhinishwa','Organisation records in authorised modules','Dossiers de l’organisation dans les modules autorisés');
 return workspace('access',t(navnames.access),'<div class="access-grid"><section class="panel">'+sidebar+'</section><section class="panel"><h3>'+t(target.title)+'</h3><p class="muted">'+scope+'</p><form id="permissionsForm" data-role="'+active+'"><div class="tablebox"><table class="permission-table"><thead><tr><th>'+ui('Moduli','Module','Module')+'</th><th>'+ui('Menyu','Menu','Menu')+'</th>'+names.map(n=>'<th>'+n+'</th>').join('')+'</tr></thead><tbody>'+rows+'</tbody></table></div>'+(active==='admin'?'':'<div class="row permission-save"><button class="primary">'+ui('Hifadhi ruhusa','Save permissions','Enregistrer les autorisations')+'</button><span class="muted">'+ui('Mabadiliko yanatumika kwenye onyesho hili.','Changes apply in this browser demo.','Les modifications s’appliquent à la démonstration locale.')+'</span></div>')+'</form></section></div>');
};
function spark(values,months){
 const max=Math.max(1,...values);
 return '<div class="mini-chart" role="img" aria-label="'+h(values.join(', '))+'">'+values.map((v,i)=>'<i style="height:'+Math.max(2,v/max*100)+'%" title="'+h(months[i]+' · '+v.toLocaleString())+'"></i>').join('')+'</div>';
}
dashboard=function(){
 const cycle=priorDashboard();
 const pool=roles[session].read,k=pool.includes('payments')?'payments':pool[0],op=pool.includes('vehicles')?'vehicles':pool.includes('alerts')?'alerts':pool[1];
 if(!k)return cycle;
 const months=Array.from({length:24},(_,i)=>new Date(Date.UTC(2026,10-23+i,1)).toISOString().slice(0,7));
 const points=months.map(m=>records(k).filter(x=>valueDate(x).startsWith(m)&&(!(k==='payments')||x.status==='paid')).reduce((n,x)=>n+(k==='payments'?Number(x.fields.amount)||0:1),0));
 const selected=op?records(op):records(k);
 const matrix=[...new Set(selected.map(r=>r.status))].map(s=>[s,selected.filter(r=>r.status===s).length]).sort((a,b)=>b[1]-a[1]).slice(0,6);
 const workload=pool.filter(key=>['agents','drivers','reconciliation','alerts','arrears','support','clearance','service'].includes(key)).slice(0,6).map(key=>[key,records(key).filter(r=>['review','exception','open','overdue','assigned'].includes(r.status)).length]);
 const charts='<div class="dashboardcharts"><section class="panel"><div class="dashboard-card-head"><h3>'+label(k)+'</h3><small>'+ui('24 miezi','24 months','24 mois')+'</small></div>'+spark(points,months)+'<div class="metricline"><span>'+months[0]+'</span><b>'+(k==='payments'?money(points.reduce((a,b)=>a+b,0)):points.reduce((a,b)=>a+b,0).toLocaleString())+'</b><span>'+months.at(-1)+'</span></div></section><section class="panel"><h3>'+label(op??k)+'</h3>'+matrix.map(([s,n])=>'<div class="metricline"><span>'+status(s)+'</span><b>'+n.toLocaleString()+'</b></div><div class="pipeline" data-state="'+s+'"><b style="width:'+Math.round(n/Math.max(1,selected.length)*100)+'%"></b></div>').join('')+'</section><section class="panel"><h3>'+ui('Kazi zinazohitaji hatua','Items needing action','Dossiers à traiter')+'</h3>'+(workload.map(([key,count])=>'<div class="metricline">'+linkButton([key],label(key),'inline')+'<b>'+count.toLocaleString()+'</b></div>').join('')||linkButton([k],label(k)))+'</section></div>';
 return cycle.replace('<div class="split">',charts+'<div class="split dashboard-secondary">').replace('class="content"','class="content dashboard-content"');
};
document.addEventListener('click',e=>{
 const b=e.target.closest('button[data-act]');if(!b||b.disabled)return;
 const {act,role,id,operation}=b.dataset;
 if(act==='clearfilters'){nav.filters={};nav.p=0;draw()}
 if(act==='selectaccess'&&session==='admin'&&Object.hasOwn(roles,role)){nav.role=role;draw()}
 if(act==='controlrequest')controlDialog(record('tracking',id),operation);
 if(act==='wizardnext'||act==='wizardprev'){
  const form=b.closest('form'),step=Number(form.dataset.step);
  if(act==='wizardnext'){
   const invalid=[...form.querySelectorAll('.wizard-page:not([hidden]) input,.wizard-page:not([hidden]) select,.wizard-page:not([hidden]) textarea')].find(el=>!el.checkValidity());
   if(invalid){invalid.reportValidity();return}
  }
  selectStep(form,step+(act==='wizardnext'?1:-1));
 }
});
document.addEventListener('invalid',e=>{
 const form=e.target.closest('#editor[data-step]');if(!form)return;
 const step=[...form.querySelectorAll('.wizard-page')].indexOf(e.target.closest('.wizard-page'));
 if(step>=0&&Number(form.dataset.step)!==step&&e.target.closest('[hidden]'))selectStep(form,step);
},true);
document.addEventListener('change',e=>{
 if(e.target.id==='reportType'){nav.report=e.target.value;nav.filters={};nav.p=0;draw()}
});
document.addEventListener('submit',e=>{
 const form=e.target;
 if(form.matches('.filterform')){
  e.preventDefault();const f=Object.fromEntries(new FormData(form));
  if((f.from&&f.to&&f.from>f.to)||(f.min&&f.max&&Number(f.min)>Number(f.max))){
   form.querySelector('.filterError').textContent=ui('Kiwango si sahihi.','Enter a valid range.','Saisissez une plage valide.');return;
  }
  nav.filters=f;nav.p=0;draw();
 }
 if(form.id==='permissionsForm'&&session==='admin'&&form.dataset.role!=='admin'&&Object.hasOwn(roles,form.dataset.role)){
  e.preventDefault();
  const role=form.dataset.role, fd=new FormData(form), old=JSON.stringify(accessRules[role]??{}), candidate={};
  for(const k of primaryKeys){
   const rd=fd.has(k+'.read'), wr=rd&&fd.has(k+'.write')&&k!=='audit';
   candidate[k]={read:rd,write:wr,approve:wr&&fd.has(k+'.approve'),export:rd&&fd.has(k+'.export')};
  }
  accessRules[role]=candidate;applyAccess();save('permissions',accessRules);log('Permission change',role,'Role and module access updated',old,JSON.stringify(candidate));persist();draw();notice(ui('Ruhusa zimehifadhiwa','Permissions saved','Autorisations enregistrées'));
 }
});
function launchSummary(k,rows){
 const sum=(list,f)=>list.reduce((n,r)=>n+(Number(r.fields[f])||0),0);
 let caption='', pairs=[];
 if(k==='battery'){
  const maxDate=rows.map(r=>r.fields.date).sort().at(-1);
  const grouped=days=>rows.filter(r=>maxDate&&r.fields.date&&((Date.parse(maxDate)-Date.parse(r.fields.date))/86400000)<days);
  caption=ui('Takwimu za BMS za majaribio','Simulated BMS telemetry · use date filters for historical PDF/CSV reports','Télémétrie BMS simulée · filtres de dates pour rapports PDF/CSV');
  pairs=[[ui('Mizunguko · siku','Cycles · day','Cycles · jour'),sum(grouped(1),'cycles')],[ui('Mizunguko · wiki','Cycles · week','Cycles · semaine'),sum(grouped(7),'cycles')],[ui('Mizunguko · mwezi','Cycles · month','Cycles · mois'),sum(grouped(30),'cycles')]];
 }
 if(k==='mileage'){
  const approved=rows.filter(r=>r.status==='approved');
  caption=ui('Makadirio ya mfano, si mikopo iliyothibitishwa','Illustrative estimate only · no verified carbon credits','Estimation indicative · aucun crédit carbone certifié');
  pairs=[['km',sum(approved,'kilometres')],['kg CO₂e',approved.reduce((n,r)=>n+Number(r.fields.kilometres||0)*Number(r.fields.factor||0),0).toFixed(1)]];
 }
 if(k==='insurance'){
  const near=new Date(Date.now()+30*86400000).toISOString().slice(0,10);
  pairs=[[ui('Zimeisha','Expired','Expirées'),rows.filter(r=>r.fields.due&&r.fields.due<today()).length],[ui('Siku 30 zijazo','Renew within 30 days','À renouveler sous 30 jours'),rows.filter(r=>r.fields.due>=today()&&r.fields.due<=near).length]];
  caption=ui('Usajili wa sera kwa mkono','Manual policy register','Registre manuel des polices');
 }
 if(k==='devices')caption=ui('Usakinishaji wa ENERSCI · vifaa na majaribio ya mfano','ENERSCI installation · sample device registry and acceptance tests','Installation ENERSCI · registre et essais fictifs');
 return caption?'<section class="panel"><p class="muted">'+caption+'</p><div class="recordgrid">'+pairs.map(([name,value])=>'<div><small>'+name+'</small><b>'+value+'</b></div>').join('')+'</div></section>':'';
}
const preLaunchNotifications=notifications;
notifications=function(){
 const base=preLaunchNotifications();
 if(!readable('insurance')&&!readable('battery'))return base;
 const near=new Date(Date.now()+30*86400000).toISOString().slice(0,10);
 const policies=records('insurance').filter(r=>r.fields.due&&r.fields.due<=near).slice(0,6).map(r=>linkButton(['insurance',r.id],h(r.fields.policy)+' · '+h(r.fields.due),'inline'));
 const batteries=records('battery').filter(r=>Number(r.fields.soc)<20||Number(r.fields.temperature)>=36).slice(0,6).map(r=>linkButton(['battery',r.id],h(r.fields.name)+' · '+h(r.fields.soc)+'% · '+h(r.fields.temperature)+' °C','inline'));
 const alerts='<section class="panel"><h3>'+ui('Bima na betri','Insurance and battery alerts','Alertes assurance et batterie')+'</h3><div class="row">'+[...policies,...batteries].join('')+'</div></section>';
 return base.replace('<div class="main">','<div class="main">'+alerts);
};

document.addEventListener('click',event=>{
 const link=event.target.closest('[data-section]');
 const section=link&&document.getElementById(link.dataset.section);
 if(!section)return;
 event.preventDefault();
 section.tabIndex=-1;
 section.focus({preventScroll:true});
 section.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
});
