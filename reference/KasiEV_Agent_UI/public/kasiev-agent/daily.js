'use strict';
const dailyLease = (() => {
 const amount = 10000;
 const day = 86400000;
 const start = Date.UTC(2026,3,5);
 const count = (Date.UTC(2028,3,5)-start)/day;
 const today = () => new Intl.DateTimeFormat('sv-SE',{timeZone:'Africa/Dar_es_Salaam',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
 const elapsed = () => (Date.parse(today())-start)/day;
 const scheduled = () => Math.min(count,Math.max(0,elapsed()+1));
 const date = index => new Date(start+index*day);
 const baselinePaid = 2350000;
 const balance = paid => Math.max(0,count*amount-paid);
 const arrears = paid => Math.max(0,Math.min(count,Math.max(0,elapsed()))*amount-paid);
 const due = paid => Math.max(0,scheduled()*amount-paid);
 const confirmed = transactions => transactions.filter(item=>item.status==='success').reduce((sum,item)=>sum+item.amount,0);
 return {amount,count,today,scheduled,date,baselinePaid,balance,arrears,due,confirmed};
})();
