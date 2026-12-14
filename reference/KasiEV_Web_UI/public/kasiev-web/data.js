const groups = {
  commercial:['Biashara','Commercial','Commercial'], leases:['Ukodishaji','Leasing','Location'], finance:['Fedha','Finance','Finance'],
  fleet:['Magari na GPS','Fleet and GPS','Flotte et GPS'], admin:['Usimamizi','Administration','Administration']
};
const stages = {
  draft:['Rasimu','Draft','Brouillon'],review:['Inakaguliwa','In review','En révision'],approved:['Imeidhinishwa','Approved','Approuvé'],
  rejected:['Imekataliwa','Rejected','Refusé'],reserved:['Imehifadhiwa','Reserved','Réservé'],sent:['Imetumwa','Sent','Envoyé'],
  paid:['Imelipwa','Paid','Payé'],matched:['Imelinganishwa','Matched','Rapproché'],exception:['Hitilafu','Exception','Exception'],
  active:['Inaendelea','Active','Actif'],overdue:['Imechelewa','Overdue','En retard'],ready:['Tayari','Ready','Prêt'],
  complete:['Imekamilika','Completed','Terminé'],offline:['Nje ya mtandao','Offline','Hors ligne'],
  open:['Wazi','Open','Ouvert'],assigned:['Imepangiwa','Assigned','Attribué'],received:['Imepokelewa','Received','Reçu']
};
const F = {
 name:['Jina','Name','Nom'],region:['Mkoa','Region','Région'],contact:['Mawasiliano','Contact','Contact'],
 address:['Anwani','Address','Adresse'],email:['Barua pepe','Email','Courriel'],license:['Leseni / Kitambulisho','Licence / ID','Permis / ID'],
 plate:['Namba ya usajili','Registration plate','Immatriculation'],vin:['Namba ya chasi','Chassis / VIN','Châssis / VIN'],
 model:['Aina ya gari','Vehicle model','Modèle du véhicule'],battery:['Betri (%)','Battery (%)','Batterie (%)'],
 odometer:['Kilomita','Odometer (km)','Compteur (km)'],amount:['Kiasi (TZS)','Amount (TZS)','Montant (TZS)'],
 deposit:['Amana (TZS)','Deposit (TZS)','Acompte (TZS)'],term:['Muda (miezi)','Term (months)','Durée (mois)'],
 installment:['Awamu (TZS)','Instalment (TZS)','Échéance (TZS)'], channel:['Njia ya malipo','Payment channel','Moyen de paiement'],
 reference:['Kumbukumbu ya nje','External reference','Référence externe'], date:['Tarehe','Date','Date'],
 notes:['Maelezo / Sababu','Notes / Reason','Notes / Motif'], attachment:['Kiambatisho','Attachment','Pièce jointe'],
 agentRef:['Ombi la wakala','Agent application','Demande agent'], vehicleRef:['Gari','Vehicle','Véhicule'],
 quoteRef:['Nukuu','Quotation','Devis'],saleRef:['Ankara ya mauzo','Sales invoice','Facture de vente'],
 driverRef:['Dereva','Driver','Conducteur'], leaseRef:['Mkataba','Lease agreement','Contrat de location'],
 paymentRef:['Malipo','Payment','Paiement'], latitude:['Latitudo','Latitude','Latitude'],longitude:['Longitudo','Longitude','Longitude'],
 imei:['Utambulisho wa kifaa','Tracker IMEI','IMEI du traceur'], radius:['Umbali (m)','Radius (m)','Rayon (m)'],
 category:['Aina','Category','Catégorie'], due:['Tarehe ya mwisho','Due date','Date limite'],
 role:['Jukumu','Role','Rôle'],value:['Thamani','Value','Valeur']
};
function moduleDef(g, icon, title, prefix, fields, flow){return {g,icon,title,prefix,fields:fields.split(' '),flow:flow.split(' ')}}
const modules = {
 agents:moduleDef('commercial','◎',['Maombi ya mawakala','Agent applications','Demandes agents'],'AGT','name region contact email address license notes attachment','draft review approved'),
 vehicles:moduleDef('commercial','◈',['Orodha ya magari','Vehicle inventory','Inventaire des véhicules'],'EV','name region plate vin model battery odometer amount notes attachment','ready reserved complete'),
 quotes:moduleDef('commercial','▤',['Nukuu','Quotations','Devis'],'QTE','name agentRef vehicleRef amount date due notes attachment','draft sent approved'),
 sales:moduleDef('commercial','▣',['Mauzo na ankara','Sales and invoices','Ventes et factures'],'INV','name quoteRef agentRef vehicleRef amount date due notes attachment','draft sent paid complete'),
 drivers:moduleDef('leases','♙',['Madereva na uhakiki','Drivers and verification','Conducteurs et vérification'],'DRV','name region contact email license address notes attachment','draft review approved'),
 agreements:moduleDef('leases','▧',['Mikataba ya kukodisha','Lease agreements','Contrats de location'],'LSE','name agentRef vehicleRef driverRef deposit term installment amount date due notes attachment','draft approved active complete'),
 handovers:moduleDef('leases','⇄',['Makabidhiano','Vehicle handovers','Remises de véhicules'],'HDO','name leaseRef vehicleRef driverRef odometer battery date notes attachment','draft ready complete'),
 installments:moduleDef('finance','◷',['Ratiba ya awamu','Instalment schedule','Échéancier'],'DUE','name leaseRef amount due notes','open overdue paid'),
 payments:moduleDef('finance','▰',['Malipo na risiti','Payments and receipts','Paiements et reçus'],'PAY','name leaseRef saleRef amount channel reference date notes attachment','received paid'),
 reconciliation:moduleDef('finance','≋',['Ulinganishaji wa malipo','Reconciliation','Rapprochement'],'REC','name paymentRef amount channel reference date notes attachment','review exception matched'),
 arrears:moduleDef('finance','⚑',['Madeni yaliyochelewa','Arrears and recovery','Impayés et recouvrement'],'ARR','name leaseRef amount due contact notes attachment','open assigned complete'),
 clearance:moduleDef('leases','✓',['Kufunga na kuhamisha umiliki','Clearance and ownership','Clôture et transfert'],'OWN','name leaseRef vehicleRef driverRef amount date notes attachment','review approved complete'),
 tracking:moduleDef('fleet','⌖',['Ramani ya magari','Fleet map','Carte de la flotte'],'GPS','name vehicleRef region imei latitude longitude battery odometer date notes','offline active'),
 geofences:moduleDef('fleet','◉',['Mipaka ya eneo','Geofences','Géorepérage'],'GEO','name region latitude longitude radius notes','draft active'),
 alerts:moduleDef('fleet','⚑',['Arifa za magari','Fleet alerts','Alertes de flotte'],'ALT','name vehicleRef category date notes','open assigned complete'),
 service:moduleDef('fleet','⚙',['Matengenezo','Maintenance','Maintenance'],'SVC','name vehicleRef category odometer amount due notes attachment','open assigned complete'),
 support:moduleDef('admin','◌',['Tiketi za msaada','Support tickets','Tickets d’assistance'],'SUP','name category contact due notes attachment','open assigned complete'),
 masters:moduleDef('admin','▤',['Data za msingi','Master data','Référentiels'],'MST','name category value region notes','draft active'),
 users:moduleDef('admin','♙',['Watumiaji','Users','Utilisateurs'],'USR','name email role region contact notes','draft active'),
 audit:moduleDef('admin','≡',['Kumbukumbu za ukaguzi','Audit trail','Journal d’audit'],'AUD','name role reference date notes','complete')
};
const primaryKeys=Object.keys(modules);
const roles = {
 admin:{title:['Msimamizi mkuu','Super Admin','Super administrateur'],read:primaryKeys,write:primaryKeys.filter(k=>k!=='audit')},
 management:{title:['Uongozi wa ENERSCI','ENERSCI Management','Direction ENERSCI'],read:primaryKeys.filter(k=>!['users','masters'].includes(k)),write:[]},
 commercial:{title:['Afisa wa mauzo','Sales Officer','Agent commercial'],read:['agents','vehicles','quotes','sales','support'],write:['agents','vehicles','quotes','sales','support']},
 reviewer:{title:['Afisa wa uhakiki','Verification Officer','Agent de vérification'],read:['agents','vehicles','sales','drivers','agreements','handovers','clearance','support'],write:['agents','drivers','agreements','clearance']},
 finance:{title:['Afisa wa fedha','Finance Officer','Agent financier'],read:['agents','sales','agreements','installments','payments','reconciliation','arrears','clearance','support'],write:['sales','installments','payments','reconciliation','arrears','clearance']},
 fleet:{title:['Msimamizi wa magari','Fleet Supervisor','Superviseur de flotte'],read:['vehicles','drivers','agreements','handovers','tracking','geofences','alerts','service','support'],write:['vehicles','handovers','tracking','geofences','alerts','service']},
 support:{title:['Afisa wa msaada','Support Officer','Agent d’assistance'],read:['support','alerts'],write:['support']},
 auditor:{title:['Mkaguzi','Auditor','Auditeur'],read:['audit','sales','agreements','payments','reconciliation','clearance'],write:[]},
 agent:{title:['Wakala','Agent','Agent'],read:['agents','vehicles','quotes','sales','drivers','agreements','handovers','installments','payments','arrears','clearance','support'],write:['drivers','agreements','handovers','support']},
 driver:{title:['Dereva','Driver','Conducteur'],read:['vehicles','agreements','handovers','installments','payments','clearance','support'],write:['payments','support']}
};
const regions=['Dar es Salaam','Dodoma','Arusha','Mwanza','Morogoro','Tanga','Mbeya','Kilimanjaro'];
const people=['Asha Mwakalinga','Baraka Juma','Rehema Msuya','Neema Selemani','Daudi Mushi','Zawadi Kweka','Salim Mwinyi','Mariam Hassan','Kelvin Mrema','Amina Rashidi','Peter Kihwele','Fatma Said'];
const firms=['Pwani Mobility','Uhuru EV Partners','Kibo Transit','Lake Zone E-Mobility','Mlimani Motors','Tanga Green Ride'];
const code=(k,i)=>modules[k].prefix+'-'+String(i+1001);
const iso=(offset=0)=>new Date(Date.UTC(2026,10,25+offset)).toISOString().slice(0,10);
const TZ=[[-6.816,39.28],[-6.165,35.75],[-3.39,36.68],[-2.52,32.9],[-6.82,37.66],[-5.07,39.10],[-8.91,33.46],[-3.35,37.34]];
const baseModuleKeys=[...primaryKeys];
function makeSeed(){
 const status={agents:['approved','review','approved','draft'],vehicles:['complete','reserved','ready','complete'],quotes:['approved','sent','draft'],sales:['complete','sent','paid'],drivers:['approved','review','approved','draft'],agreements:['active','draft','active','complete'],handovers:['complete','draft','ready'],installments:['open','overdue','paid','overdue'],payments:['paid','received','paid'],reconciliation:['matched','review','exception'],arrears:['open','assigned','complete'],clearance:['review','approved','complete'],tracking:['active','active','offline'],geofences:['active','draft'],alerts:['open','assigned','complete'],service:['assigned','open','complete'], support:['open','assigned','complete'],masters:['active'],users:['active'],audit:['complete']};
 const samples=Object.fromEntries(baseModuleKeys.map(k=>[k,Array.from({length: k==='agents'?6:k==='users'?10:k==='masters'?24: k==='installments'?36:24},(_,i)=>{
  const d=i%12,a=k==='agents'?i:d%6, region=regions[i%8], m=modules[k], s=status[k][i%status[k].length], model=i%2?'MM Cargo E3':'MM City E2';
  const values={name:({agents:firms[a],drivers:people[d],vehicles:model,users:Object.keys(roles)[i],masters:[...regions,'MM City E2','MM Cargo E3','M-Pesa','Airtel Money','Mixx by Yas','Bank Transfer','24-month lease','Weekly','Monthly','Vehicle registration','National ID','Driving licence','Maintenance','Battery','GPS tracker','TZS'][i],tracking:model,geofences:region,alerts:['Power loss','Geofence exit','Tracker offline'][i%3],service:['Battery check','Scheduled service','Tyre inspection'][i%3],support:['Payment confirmation','Vehicle service request','Account access'][i%3],audit:['Login','Record review','Document generated'][i%3]})[k]??people[d], region, contact:'+255 700 00'+String(1000+i), email:'demo'+(i+1)+'@example.test',address:region+', Tanzania',license:'DEMO-'+(54000+i),plate:'T '+(460+i)+' EV'+(i%2?'C':'M'), vin:'MMDEMO26TZ'+String(102400+i),model,battery:95-i%5*11,odometer:562+i*211,amount:({sales:6200000,quotes:6200000,vehicles:6200000,agreements:5760000,installments:240000,payments:240000,reconciliation:240000,arrears:240000,clearance:0,service:85000})[k]??0,deposit:480000,term:24,installment:240000,channel:['M-Pesa','Airtel Money','Mixx by Yas','Bank Transfer'][i%4],reference:'TZ-DEMO-'+(7100+i),date:iso(-i),due:iso(k==='installments'&&s==='overdue'?-1-i:4+i),notes:'',role:Object.keys(roles)[i%10],category:k==='masters'?(i<8?'Regions':i<10?'Vehicle models':i<14?'Payment channels':'Configuration'):k==='alerts'?'Telemetry':k==='service'?'Workshop':'Operations',value:'TZ-'+(i+1), latitude:TZ[i%8][0],longitude:TZ[i%8][1],radius:500+i*20,imei:'8600000090'+String(10000+i),agentRef:code('agents',a),vehicleRef:code('vehicles',d),driverRef:code('drivers',d),quoteRef:code('quotes',d),saleRef:k==='payments'?'':code('sales',d),leaseRef:code('agreements',d),paymentRef:code('payments',d)};
  return {id:code(k,i),status:s,agent:a,driver:d,photo:k==='drivers'||k==='agents'?'person'+i%4+'.webp':['vehicles','handovers','tracking','service'].includes(k)?(i%2?'trike.webp':'bike.webp'):'',fields:Object.fromEntries(m.fields.map(f=>[f,values[f]??''])),history:[{date:iso(-i),status:s,by:'ENERSCI Demo'}]};
 })]));
 const lease=samples.agreements[0];
 lease.fields.amount=5760000;
 lease.fields.deposit=0;
 lease.fields.installment=240000;
 lease.fields.term=24;
 const firstPayment=samples.payments[0];
 firstPayment.fields.leaseRef=lease.id;
 firstPayment.fields.name=people[0];
 const secondPayment=samples.payments[12];
 secondPayment.fields.leaseRef=lease.id;
 secondPayment.fields.name=people[0];
 samples.installments=samples.installments.filter(row=>row.fields.leaseRef!==lease.id);
 for(let i=0;i<24;i++){
  const seq=i+36,due=new Date(Date.UTC(2026,6+i,25)).toISOString().slice(0,10);
  const state=i<2?'paid':i<4?'overdue':'open';
  samples.installments.push({id:code('installments',seq),agent:0,driver:0,photo:'',status:state,fields:{name:people[0]+' · '+(i+1)+'/24',leaseRef:lease.id,amount:240000,due,notes:''},history:[{date:iso(-33),status:state,by:'ENERSCI Demo'}]});
 }
 return samples;
}
const links={agentRef:'agents',vehicleRef:'vehicles',quoteRef:'quotes',saleRef:'sales',driverRef:'drivers',leaseRef:'agreements',paymentRef:'payments'};
