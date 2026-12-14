'use strict';
const evText=(language,sw,en,fr)=>({sw,en,fr}[language]??sw);
function evBattery(language,plate,position=0){
 const L=(...a)=>evText(language,...a);
 const metrics=[['SOH',94-position%8+'%'],['SOC',62-position%7+'%'],[L('Volti','Voltage','Tension'),'72 V'],[L('Joto','Temperature','Température'),'31 °C']];
 return '<section class="card section"><h2>'+L('Betri na chaji','Battery and charging','Batterie et recharge')+'</h2><p class="muted">'+plate+' · '+L('Takwimu za mfano','Sample BMS telemetry','Télémétrie BMS fictive')+'</p><div class="stats">'+metrics.map(([k,v])=>'<div><small>'+k+'</small><strong>'+v+'</strong></div>').join('')+'</div><p class="muted" style="margin-top:12px">'+L('Hali: haichaji','Status: not charging','État : hors charge')+' · '+L('Mizunguko leo / wiki / mwezi','Cycles today / week / month','Cycles aujourd’hui / semaine / mois')+' · 1 / 5 / 18</p><details style="margin-top:9px"><summary>'+L('Historia ya kuchaji','Charging history','Historique de charge')+'</summary><ul class="timeline"><li>29 Nov 2026 · 2.8 kWh · 32% → 93%</li><li>27 Nov 2026 · 2.1 kWh · 43% → 87%</li><li>25 Nov 2026 · 3.1 kWh · 22% → 94%</li></ul></details></section>';
}
function evAgreement(language,{id,plate='',organisation=false}){
 const L=(...a)=>evText(language,...a);
 return '<section class="card section"><h2>'+(organisation?L('Mkataba wa ENERSCI na wakala','ENERSCI–Agent agreement','Contrat ENERSCI–agent'):L('Mkataba uliosainiwa','Signed driver lease','Contrat conducteur signé'))+'</h2><p class="muted">'+id+(plate?' · '+plate:'')+' · '+L('Hati ya mfano','Sample document','Document fictif')+'</p><details style="margin-top:9px"><summary>'+L('Fungua mkataba','View agreement','Voir le contrat')+'</summary><p>'+ (organisation?L('Pande: ENERSCI na Dar Kwanza Mobility. Toleo 1.0.','Parties: ENERSCI and Dar Kwanza Mobility. Version 1.0.','Parties : ENERSCI et Dar Kwanza Mobility. Version 1.0.'):L('Makubaliano ya mfano ya ukodishaji hadi umiliki.','Sample lease-to-own agreement for the assigned vehicle.','Exemple de location avec option d’achat pour le véhicule attribué.'))+'</p><p>'+L('Saini za mfano zimewekwa kwa ajili ya onyesho.','Sample signatures on file for demonstration.','Signatures fictives enregistrées pour la démonstration.')+'</p></details><button type="button" class="link" data-agreement-print="'+id+'">'+L('Pakua PDF','Download agreement PDF','Télécharger le contrat PDF')+'</button></section>';
}
function evAgreementDownload(button,language){
 const id=button.dataset.agreementPrint;
 const card=button.closest('section');
 if(!card||!id)return;
 const title=card.querySelector('h2').textContent;
 const agreement=card.querySelector('details p').textContent;
 fetch('brand-receipt.jpg').then(r=>{if(!r.ok)throw Error();return r.arrayBuffer()}).then(brand=>{
  const data=paymentReceiptPdf({brand,title,amountLabel:'Reference',amount:id,status:'DEMO',rows:[['Agreement',agreement.slice(0,75)],['Version','1.0'],['Signatures','Sample signatures on file']],note:'KasiEV demo document for review only.'});
  const url=URL.createObjectURL(new Blob([data],{type:'application/pdf'}));
  const a=document.createElement('a');a.href=url;a.download=id+'.pdf';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
 }).catch(()=>{button.textContent=evText(language,'Jaribu tena','Retry PDF download','Réessayer le téléchargement')});
}
