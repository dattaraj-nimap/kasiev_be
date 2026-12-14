'use strict';
const faqHeading=['Maswali ya kawaida','Frequently asked questions','Questions fréquentes'];
const faqs=[
 [
  ['Kuna programu ngapi?','Which apps are available?','Quelles applications sont disponibles ?'],
  ['Kuna programu mbili: Dereva na Wakala. Mmiliki wa wakala na mkusanyaji anayemfanyia kazi hutumia programu ya Wakala.','There are two apps: Driver and Agent. The agency owner and the Collection Agent who works for that agency both use the Agent app.','Deux applications sont disponibles : Conducteur et Agent. Le responsable d’agence et son agent de recouvrement utilisent tous deux l’application Agent.']
 ],
 [
  ['Ninaingiaje kwenye onyesho?','How do I sign in to the demo?','Comment accéder à la démo ?'],
  ['Chagua programu na nafasi yako. Taarifa za majaribio hujazwa. Kisha bonyeza Ingia.','Choose an app and, in the Agent app, a role. The demo credentials are filled in for you. Then tap Sign in.','Choisissez une application et, dans l’application Agent, un rôle. Les identifiants sont préremplis. Touchez ensuite Se connecter.']
 ],
 [
  ['Awamu ya kila siku ni kiasi gani?','How much is the daily instalment?','Quel est le montant de l’échéance quotidienne ?'],
  ['Awamu ni TZS 10,000 kwa siku. Malimbikizo ya siku zilizopita yanaonyeshwa kando na kiasi cha leo.','The instalment is TZS 10,000 per day. Earlier unpaid amounts appear separately from today’s due.','L’échéance est de 10 000 TZS par jour. Les impayés précédents sont affichés séparément du montant dû aujourd’hui.']
 ],
 [
  ['Je, malipo ya onyesho ni halisi?','Are demo payments real?','Les paiements de démo sont-ils réels ?'],
  ['Malipo ni ya majaribio. Unaweza kupakua risiti ya mfano baada ya uthibitisho.','Payments are simulated. You can download a sample receipt after confirmation.','Les paiements sont simulés. Vous pouvez télécharger un reçu de démonstration après confirmation.']
 ],
 [
  ['Mkusanyaji anapataje maelekezo?','How does a collector get directions?','Comment le collecteur obtient-il un itinéraire ?'],
  ['Fungua rekodi ya dereva uliyopewa, kisha chagua Fungua Ramani. Eneo la mfano linafunguka kwenye Google Maps.','Open an assigned driver’s record and choose Open Maps. Google Maps opens directions to the sample location.','Ouvrez le dossier d’un conducteur attribué, puis choisissez Ouvrir Maps. Google Maps affiche l’itinéraire vers le lieu de démonstration.']
 ]
];
function faqList(index){
 return '<div class="landing-faq">'+faqs.map(([question,answer])=>'<details><summary>'+question[index]+'</summary><p>'+answer[index]+'</p></details>').join('')+'</div>';
}
