const launchLabel=(sw,en,fr)=>[sw,en,fr];
const extraFields={
 policy:['Namba ya sera','Policy number','Numéro de police'], insurer:['Bima','Insurer','Assureur'], workshop:['Karakana','Workshop','Atelier'],
 kilometres:['Kilomita','Kilometres','Kilomètres'], sourceType:['Chanzo','Source','Source'], factor:['Kigezo cha mfano (kg CO₂e/km)','Illustrative factor (kg CO₂e/km)','Facteur indicatif (kg CO₂e/km)'],
 soh:['Afya ya betri (%)','State of health (%)','État de santé (%)'], soc:['Chaji (%)','State of charge (%)','État de charge (%)'], temperature:['Joto (°C)','Temperature (°C)','Température (°C)'], voltage:['Volti (V)','Voltage (V)','Tension (V)'], cycles:['Mizunguko','Charging cycles','Cycles de charge'], energy:['Nishati (kWh)','Energy (kWh)','Énergie (kWh)'],
 provider:['Mtoa huduma','Provider','Fournisseur'], tracker:['Mfano wa kifaa','Tracker model','Modèle du traceur'], acceptance:['Matokeo ya majaribio','Acceptance evidence','Preuve de réception'], contractType:['Aina ya mkataba','Contract type','Type de contrat'], version:['Toleo','Version','Version'], plan:['Mpango wa malipo','Payment plan','Plan de paiement'], rationale:['Sababu ya muda maalum','Custom term rationale','Motif de la durée personnalisée']
};
Object.assign(F,extraFields);
Object.assign(modules,{
 insurance:moduleDef('fleet','◇',launchLabel('Bima ya magari','Vehicle insurance','Assurance des véhicules'),'INS','name vehicleRef policy insurer date due notes attachment','draft review active'),
 mileage:moduleDef('fleet','↗',launchLabel('Kilomita na makadirio ya CO₂','Mileage and CO₂ estimates','Kilométrage et estimations CO₂'),'MIL','name vehicleRef date kilometres sourceType factor notes attachment','draft review approved'),
 battery:moduleDef('fleet','▰',launchLabel('Betri na historia ya chaji','Battery and charging history','Batterie et historique de charge'),'BMS','name vehicleRef date soh soc voltage temperature cycles energy provider notes','open complete'),
 devices:moduleDef('fleet','⌖',launchLabel('Usajili na majaribio ya GPS','GPS device registration and tests','Enregistrement et tests GPS'),'DEV','name vehicleRef imei tracker provider date acceptance notes attachment','draft review active'),
 contracts:moduleDef('leases','▧',launchLabel('Mikataba ya ENERSCI na wakala','ENERSCI–Agent contracts','Contrats ENERSCI–agent'),'CTR','name agentRef version date due notes attachment','draft review approved')
});
const launchKeys=['insurance','mileage','battery','devices','contracts'];
for(const k of launchKeys)primaryKeys.push(k);
roles.admin.write.push(...launchKeys);
roles.management.read.push(...launchKeys);
roles.fleet.read.push(...launchKeys.filter(k=>k!=='contracts'));
roles.fleet.write.push(...launchKeys.filter(k=>k!=='contracts'));
for(const k of ['tracking','geofences','alerts','service','insurance','mileage','battery','contracts'])roles.agent.read.push(k);
roles.agent.write.push('service','insurance','mileage');
roles.driver.read.push('battery','alerts','mileage');
roles.driver.write.push('mileage');
const buildBase=makeSeed;
makeSeed=function(){
 const data=buildBase();
 for(const k of launchKeys)data[k]=[];
 const categories=['Electric motorcycle','Electric tricycle','Bajaji','Electric car'];
 data.vehicles.slice(0,64).forEach((v,i)=>{
  const ownership={agent:v.agent,driver:v.driver};
  const vehicleRef=v.id;
  const driverRef=data.drivers.find(d=>d.driver===v.driver)?.id;
  const date=iso(-(i%20));
  const fields={
   insurance:{name:categories[i%4],vehicleRef,policy:'DEMO-TZ-'+(7000+i),insurer:'Sample insurer',date,due:iso(i%17-4),notes:'Manual policy and renewal tracking'},
   mileage:{name:v.fields.plate,vehicleRef,driverRef,date,kilometres:24+i%56,sourceType:'Manual odometer',factor:0.06,notes:'Illustrative factor only. No certified carbon credits.'},
   battery:{name:v.fields.plate,vehicleRef,date,soh:94-i%9,soc:15+i%83,voltage:72,temperature:24+i%14,cycles:1+i%3,energy:4+i%8,provider:'Simulated BMS feed',notes:i%9===0?'Sample low charge / temperature alert':'Completed charging session'},
   devices:{name:categories[i%4],vehicleRef,imei:String(860000000000000+i),tracker:'Vendor evaluation pending',provider:'ENERSCI installation',date,acceptance:i%4?'Simulated position and heartbeat verified':'Awaiting on-vehicle test',notes:'Sample registry. Compatibility and field acceptance pending.'},
  };
  for(const k of Object.keys(fields)){
   const status=k==='battery'?'complete':k==='mileage'?'approved':k==='devices'&&i%4===0?'review':'active';
   data[k].push({...ownership,id:code(k,i),status,photo:v.photo,fields:fields[k],history:[{date,status,by:'ENERSCI Demo'}]});
  }
 });
 data.agents.slice(0,12).forEach((a,i)=>{
  const date=iso(-40-i);
  data.contracts.push({id:code('contracts',i),agent:a.agent,driver:-1,status:'approved',fields:{name:a.fields.name,agentRef:a.id,version:'1.0',date,due:iso(365-i),notes:'Sample signed ENERSCI–Agent agreement. For prototype demonstration.'},history:[{date,status:'approved',by:'ENERSCI Demo'}]});
 });
 return data;
};
modules.agreements.fields.push('plan','rationale');
Object.assign(demoNumbers,{kilometres:[0,2000],factor:[0,1],soh:[0,100],soc:[0,100],temperature:[-40,100],voltage:[0,1000],cycles:[0,20000],energy:[0,2000]});

roles.agent.title=launchLabel('Mkurugenzi / Meneja wa wakala','Agent Director / Manager','Directeur / gérant de l’agence');
Object.assign(demoChoices,{plan:['Lump-sum purchase','12 months','24 months','36 months','Custom'],sourceType:['Manual odometer','Simulated GPS']});

F.agentCode=launchLabel("Msimbo wa wakala","Agent code","Code agent");
modules.drivers.fields.push("agentCode");
F.workshop=launchLabel("Karakana","Workshop","Atelier");
modules.service.fields.push("workshop");
