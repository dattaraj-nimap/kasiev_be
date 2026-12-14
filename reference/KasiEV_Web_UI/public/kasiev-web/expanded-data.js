const loc=(sw,en,fr)=>[sw,en,fr];
const fieldSets={
 agents:'businessId taxId contactName onboardingDate risk rating',vehicles:'manufacturer year motor serial color payload warranty supplier condition',quotes:'quantity taxRate discount validity',sales:'quantity taxRate discount deliveryDate method',drivers:'dob gender emergencyContact drivingSince licenseExpiry verification risk',agreements:'frequency graceDays startDate signedDate method',handovers:'site condition keys charger checklist receiver',installments:'sequence expectedDate',payments:'method payer settledDate currency',reconciliation:'statement settlementDate fee variance method',arrears:'priority reminder nextContact reason',clearance:'certificate transferDate authority checklist',tracking:'ignition speed signal firmware deviceVoltage lastSeen',geofences:'zone priority reason escalation response',alerts:'severity reason deviceVoltage lastSeen escalation response',service:'priority vendor workOrder warranty nextService',support:'priority source assignee response resolvedDate',masters:'code effectiveDate description enabled',users:'firstName lastName employeeId organization department jobTitle branch manager timezone preferredLanguage mfa lastLogin locked startDate',audit:'action actor entity before after'
};
const labels={
 businessId:'Namba ya usajili|Business registration|Immatriculation',taxId:'Namba ya kodi|Tax ID|Identifiant fiscal',contactName:'Mtu wa mawasiliano|Contact person|Contact',onboardingDate:'Tarehe ya usajili|Onboarding date|Date d’inscription',risk:'Hatari|Risk|Risque',rating:'Alama|Rating|Note',manufacturer:'Mtengenezaji|Manufacturer|Constructeur',year:'Mwaka|Model year|Année modèle',motor:'Injini (kW)|Motor (kW)|Moteur (kW)',serial:'Namba ya betri|Battery serial|N° de batterie',color:'Rangi|Colour|Couleur',payload:'Mzigo (kg)|Payload (kg)|Charge (kg)',warranty:'Mwisho wa dhamana|Warranty expiry|Fin de garantie',supplier:'Msambazaji|Supplier|Fournisseur',condition:'Hali ya gari|Vehicle condition|État du véhicule',quantity:'Idadi|Quantity|Quantité',taxRate:'Kodi (%)|Tax (%)|Taxe (%)',discount:'Punguzo (TZS)|Discount (TZS)|Remise (TZS)',validity:'Uhalali (siku)|Validity (days)|Validité (jours)',deliveryDate:'Tarehe ya kuwasilisha|Delivery date|Date de livraison',method:'Njia|Method|Méthode',dob:'Tarehe ya kuzaliwa|Date of birth|Date de naissance',gender:'Jinsia|Gender|Genre',emergencyContact:'Mawasiliano ya dharura|Emergency contact|Contact d’urgence',drivingSince:'Dereva tangu|Driving since|Conduit depuis',licenseExpiry:'Mwisho wa leseni|Licence expiry|Expiration du permis',verification:'Matokeo ya uhakiki|Verification result|Résultat de vérification',frequency:'Marudio|Frequency|Fréquence',graceDays:'Siku za nyongeza|Grace days|Délai de grâce',startDate:'Tarehe ya kuanza|Start date|Date de début',signedDate:'Tarehe ya kusaini|Signature date|Date de signature',site:'Eneo|Site|Site',keys:'Funguo|Keys issued|Clés remises',charger:'Chaja|Charger serial|N° de chargeur',checklist:'Orodha ya ukaguzi|Checklist|Liste de contrôle',receiver:'Mpokeaji|Recipient|Destinataire',sequence:'Awamu ya|Instalment number|N° d’échéance',expectedDate:'Tarehe inayotarajiwa|Expected date|Date prévue',payer:'Mlipaji|Payer|Payeur',settledDate:'Tarehe ya kulipwa|Paid date|Date du paiement',currency:'Sarafu|Currency|Devise',statement:'Taarifa ya benki|Statement reference|Référence du relevé',settlementDate:'Tarehe ya malipo|Settlement date|Date de règlement',fee:'Ada (TZS)|Fee (TZS)|Frais (TZS)',variance:'Tofauti (TZS)|Variance (TZS)|Écart (TZS)',priority:'Kipaumbele|Priority|Priorité',reminder:'Kikumbusho|Reminder channel|Canal de rappel',nextContact:'Tarehe ya mawasiliano|Next contact|Prochain contact',reason:'Sababu|Reason|Motif',certificate:'Hati|Certificate reference|Référence du certificat',transferDate:'Tarehe ya uhamisho|Transfer date|Date du transfert',authority:'Mamlaka|Issuing authority|Autorité',ignition:'Hali ya kuwasha|Ignition state|État du contact',speed:'Kasi (km/h)|Speed (km/h)|Vitesse (km/h)',signal:'Mawimbi (dBm)|Signal (dBm)|Signal (dBm)',firmware:'Toleo la kifaa|Device firmware|Micrologiciel',deviceVoltage:'Volti za kifaa|Device voltage (V)|Tension (V)',lastSeen:'Iliwasiliana mwisho|Last seen|Dernier signal',zone:'Aina ya eneo|Zone type|Type de zone',escalation:'Mhusika|Escalation owner|Responsable',response:'Hatua ya kuchukua|Response|Réponse',severity:'Ukali|Severity|Gravité',vendor:'Fundi|Service vendor|Prestataire',workOrder:'Agizo la kazi|Work order|Ordre de travail',nextService:'Huduma inayofuata|Next service|Prochain entretien',source:'Chanzo|Source|Source',assignee:'Mhusika|Assigned to|Responsable',resolvedDate:'Tarehe ya kufunga|Resolved date|Date de résolution',code:'Msimbo|Code|Code',effectiveDate:'Tarehe ya kuanza|Effective date|Date d’effet',description:'Maelezo|Description|Description',enabled:'Imewezeshwa|Enabled|Activé',firstName:'Jina la kwanza|First name|Prénom',lastName:'Jina la ukoo|Last name|Nom',employeeId:'Namba ya mfanyakazi|Employee ID|Matricule',organization:'Shirika|Organisation|Organisation',department:'Idara|Department|Service',jobTitle:'Wadhifa|Job title|Fonction',branch:'Tawi|Branch|Agence',manager:'Meneja|Manager|Responsable',timezone:'Saa za eneo|Time zone|Fuseau horaire',preferredLanguage:'Lugha|Preferred language|Langue',mfa:'Uthibitishaji wa hatua mbili|Two-factor status|Double authentification',lastLogin:'Mara ya mwisho kuingia|Last sign-in|Dernière connexion',locked:'Akaunti imefungwa|Account locked|Compte verrouillé',action:'Kitendo|Action|Action',actor:'Aliyetenda|Actor|Auteur',entity:'Aina ya rekodi|Record type|Type de dossier',before:'Kabla|Before|Avant',after:'Baada|After|Après'
};
for(const [f,title] of Object.entries(labels))F[f]=title.split('|');
for(const [k,set] of Object.entries(fieldSets))modules[k].fields.push(...set.split(' '));
Object.assign(stages,{submitted:loc('Imewasilishwa','Submitted','Soumis'),checked:loc('Imethibitishwa','Verified','Vérifié'),disabled:loc('Imezuiwa','Disabled','Désactivé')});
modules.reconciliation.flow=['draft','review','matched'];
modules.masters.flow=['draft','review','active'];
modules.users.flow=['draft','review','active'];
const masterTypes=['Regions','Districts','Branches','Vehicle models','Manufacturers','Battery types','Payment channels','Gateways','Banks','Currency','Lease plans','Payment frequency','KYC documents','Alert reasons','Geofence types','Service categories','Workshops','Ticket priorities','Ownership documents','Reconciliation exceptions','Handover checklist','Languages','Approval reasons','Tax codes'];
const masterValues=['Dar es Salaam','Kinondoni','Mikocheni','MM City E2','KasiEV','LFP 72 V','M-Pesa','Mobile money','CRDB','TZS','24 months','Monthly','Driving licence','Tracker offline','Service depot','Battery diagnostics','Mikocheni EV Centre','High','Transfer certificate','Amount mismatch','Battery condition','Kiswahili','Evidence missing','Demo standard rate'];
const alarmReasons=[
 ['Geofence exit','Vehicle left its assigned operating zone','Notify fleet supervisor; verify the trip with the Agent','High'],
 ['Geofence entry','Vehicle entered a restricted sample zone','Check whether the location is authorised','High'],
 ['Tracker offline','No tracker heartbeat received in the demo window','Check last known location and tracker connectivity','High'],
 ['Power loss','Tracker reported loss of external supply','Ask workshop to verify the power connection','Critical'],
 ['Low battery','Battery below the demo warning threshold','Contact Driver and plan charging','Medium'],
 ['Speed alert','Reported speed exceeded the demo zone threshold','Review the trip with the fleet supervisor','Medium']
];
const demoDates=new Set('onboardingDate warranty deliveryDate dob drivingSince licenseExpiry startDate signedDate expectedDate settledDate settlementDate nextContact transferDate lastSeen nextService resolvedDate effectiveDate lastLogin'.split(' '));
const demoNumbers={rating:[1,5],year:[2000,2035],motor:[0,1000],payload:[0,50000],quantity:[1,1000],taxRate:[0,100],discount:[0,999999999],validity:[1,365],graceDays:[0,90],keys:[0,10],sequence:[1,60],fee:[0,999999999],variance:[-999999999,999999999],speed:[0,250],signal:[-180,0],deviceVoltage:[0,150]};
const demoChoices={
 risk:['Low','Medium','High'],condition:['New','Good','Inspection required'],frequency:['Monthly','Weekly'],severity:['Low','Medium','High','Critical'],priority:['Low','Medium','High','Critical'],zone:['Service depot','Operating area','Restricted area'],enabled:['Yes','No'],locked:['Yes','No'],mfa:['Enrolled','Pending'],preferredLanguage:['Kiswahili','English','Français'],currency:['TZS'],ignition:['Parked','Moving','Unknown'],category:masterTypes
};
const originalSeed=makeSeed;
const legacyModuleKeys=[...primaryKeys];
makeSeed=function(){
 const data=originalSeed(), templates=Object.fromEntries(legacyModuleKeys.map(k=>[k,data[k].slice()]));
 const templateFor=(k,i)=>templates[k][i%templates[k].length];
 const idFor=(k,i)=>modules[k].prefix+'-'+(11000+i);
 const samples={agents:160,vehicles:2416,quotes:2150,sales:1900,drivers:1825,agreements:1790,handovers:1765,installments:5370,payments:4800,reconciliation:4800,arrears:680,clearance:365,tracking:2300,geofences:88,alerts:1100,service:900,support:480,masters:120,users:85,audit:560};
 for(const k of legacyModuleKeys){
  for(let i=0;i<samples[k];i++){
   const source=templateFor(k,i), idx=k==='installments'||k==='payments'||k==='reconciliation'?i%1790:i, date=iso(-((i*73+Math.floor(i/24))%730)), region=regions[idx%8];
   const fields={...source.fields,date,region,due:iso(21-((i*73)%730))};
   for(const [f,target] of Object.entries(links)){
    if(!modules[k].fields.includes(f))continue;
    fields[f]=idFor(target,target==='agents'?idx%160:target==='payments'?i:idx%samples[target]);
   }
   if(k==='payments')fields.saleRef='';
   if(k==='drivers')Object.assign(fields,{name:people[i%12]+' '+(i+101),email:'driver'+(i+101)+'@example.test',license:'TZD-'+(88000+i)});
   if(k==='agents')Object.assign(fields,{name:firms[i%6]+' · '+region+' '+(i+1),email:'agent'+(i+101)+'@example.test',license:'TZB-'+(55000+i)});
   if(k==='vehicles')Object.assign(fields,{plate:'T '+(1200+i)+' EV',vin:'MMDEMO26TZ'+String(200000+i),odometer:320+i*11});
   if(k==='tracking')fields.imei='860000000'+String(200000+i);
   if(['payments','reconciliation'].includes(k))fields.reference='TZ-DEMO-'+(21000+i);
   if(k==='installments')fields.name=people[idx%12]+' · '+(1+Math.floor(i/1790))+'/24';
   if(k==='users')Object.assign(fields,{name:people[i%12]+' · '+(i+1),email:'staff'+(i+101)+'@example.test'});
   if(k==='masters')Object.assign(fields,{name:masterValues[i%24]+' · '+(1+Math.floor(i/24)),category:masterTypes[i%24],value:masterValues[i%24]});
   if(k==='payments')fields.amount=240000;
   if(k==='reconciliation')fields.amount=240000;
   const status=k==='agreements'&&i%7!==1?'active':k==='payments'&&i%5!==1?'paid':source.status;
   data[k].push({id:idFor(k,i),status,agent:k==='agents'?i+1000:idx%160+1000,driver:idx+1000,photo:source.photo,fields,history:[{date,status,by:'ENERSCI Demo'}]});
  }
  data[k].forEach((r,i)=>{
   const d=r.history[0]?.date||iso(-i%730), alarm=alarmReasons[i%alarmReasons.length];
   const vars={businessId:'BRELA-DEMO-'+(6000+i),taxId:'TIN-DEMO-'+(8100+i),contactName:people[i%12],risk:demoChoices.risk[i%3],rating:3+i%3,manufacturer:'KasiEV',year:2024+i%3,motor:i%2?5:3,serial:'BATT-'+(28000+i),color:['Teal','Midnight','Silver'][i%3],payload:i%2?480:125,supplier:'ENERSCI',condition:i%7?'Good':'Inspection required',quantity:1,taxRate:0,discount:0,validity:30,method:'Demo',gender:['Female','Male','Undisclosed'][i%3],emergencyContact:'+255 700 009 011',verification:i%2?'Document check complete':'Photo and licence reviewed',frequency:'Monthly',graceDays:7,site:regions[i%8]+' Hub',keys:2,charger:'CHR-'+(32000+i),checklist:'Vehicle condition, battery, charger, keys and signed acknowledgement',receiver:people[i%12],sequence:1+i%24,payer:people[i%12],currency:'TZS',statement:'STMT-'+(3000+i),fee:0,variance:r.status==='exception'?12000:0,priority:demoChoices.priority[i%4],reminder:'SMS (demo)',reason:k==='alerts'?alarm[1]:k==='geofences'?'Monitor entry and exit from the designated depot':'Operational follow-up',certificate:'OWN-DEMO-'+(8200+i),authority:'ENERSCI Demo',ignition:i%3?'Parked':'Moving',speed:i%3?0:35,signal:-62-i%30,firmware:'1.8.2',deviceVoltage:12.4,zone:demoChoices.zone[i%3],escalation:'Fleet Operations',response:alarm[2],severity:alarm[3],vendor:'Mikocheni EV Centre',workOrder:'WO-'+(1000+i),source:'Portal',assignee:people[i%12],code:'REF-'+(1000+i),description:r.fields.value??'Demo configuration',enabled:'Yes',firstName:people[i%12].split(' ')[0],lastName:people[i%12].split(' ')[1],employeeId:'MM-'+(10001+i),organization:'ENERSCI',department:['Fleet','Finance','Commercial','Operations'][i%4],jobTitle:r.fields.role??'',branch:regions[i%8],manager:'Operations Manager',timezone:'Africa/Dar_es_Salaam',preferredLanguage:demoChoices.preferredLanguage[i%3],mfa:i%5?'Enrolled':'Pending',locked:'No',action:'Seeded',actor:'ENERSCI Demo',entity:'Demo',before:'',after:r.status};
   if(k==='alerts'){r.fields.name=alarm[0];r.fields.category='Telemetry'}
   for(const f of fieldSets[k].split(' ')){
    r.fields[f]=f==='dob'?String(1980+i%22)+'-04-12':f==='licenseExpiry'||f==='warranty'?iso(180+i%365):demoDates.has(f)?d:(vars[f]??'');
   }
  });
 }
 return data;
};
