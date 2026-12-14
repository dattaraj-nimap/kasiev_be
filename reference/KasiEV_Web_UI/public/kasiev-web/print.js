'use strict';
pdf=async function(k,rs,single){
 if(!jpeg){
  const img=new Image();img.src='brand.webp';await img.decode();
  const c=document.createElement('canvas');c.width=img.width;c.height=img.height;c.getContext('2d').drawImage(img,0,0);
  jpeg={bytes:atob(c.toDataURL('image/jpeg',.92).split(',')[1]),w:c.width,h:c.height};
 }
 const roman=s=>String(s??'').replace(/[‘’]/g,"'").replace(/[–—]/g,'-').replace(/[^\x20-\xff]/g,' ').replace(/([\\()])/g,'\\$1');
 const crop=(s,n)=>String(s??'').length>n?String(s).slice(0,n-3)+'...':String(s??'');
 const text=(x,y,value,size=9,bold=false)=>'BT /F'+(bold?'2':'1')+' '+size+' Tf '+x+' '+y+' Td ('+roman(value)+') Tj ET\n';
 const box=(x,y,w,height,color)=>color+' rg '+x+' '+y+' '+w+' '+height+' re f\n';
 const rule=(x,y,w)=>'0.85 0.91 0.90 RG '+x+' '+y+' m '+(x+w)+' '+y+' l S\n';
 const stream=(s,extra='')=>'<< '+extra+' /Length '+s.length+' >>\nstream\n'+s+'\nendstream';
 const doc=rs[0], invoice=single&&k==='sales', receipt=single&&k==='payments'&&doc?.status==='paid';
 const title=invoice?tr('Ankara ya mauzo','Vehicle sales invoice','Facture de vente'):receipt?tr('Risiti ya malipo','Payment receipt','Reçu de paiement'):single&&k==='clearance'?tr('Rekodi ya uhamisho','Ownership transfer record','Dossier de transfert'):label(k);
 const statusLabel=tr('Hali','Status','Statut'), amountLabel=tr('Kiasi (TZS)','Amount (TZS)','Montant (TZS)');
 const showAmount=x=>x===undefined||x===''?'—':money(x);
 let cols=single?[[tr('Taarifa','Field','Champ'),44,32],[tr('Thamani','Value','Valeur'),232,61]]:[['ID',44,16],[t(F.name),128,30],[t(F.date),305,12],[statusLabel,385,19],[amountLabel,485,17]];
 let rows=single?modules[k].fields.filter(f=>f!=='attachment').flatMap(f=>{
  const value=String(showField(f,doc.fields[f]));
  const parts=value.match(/.{1,61}/gu)??[''];
  return parts.map((part,i)=>[i?'':t(F[f]),part]);
 }):rs.map(r=>[r.id,r.fields.name,valueDate(r),status(r.status),showAmount(r.fields.amount)]);
 if(!single&&['battery','mileage'].includes(k)){
  const keys=k==='battery'?['date','vehicleRef','soh','soc','cycles','energy']:['date','vehicleRef','kilometres','sourceType','factor'];
  cols=keys.map((f,i)=>[t(F[f]),44+i*(keys.length===6?86:100),20]);
  rows=rs.map(r=>keys.map(f=>showField(f,r.fields[f])));
 }
 if(!rows.length)rows=[[tr('Hakuna rekodi','No matching records','Aucun dossier')]];
 const batches=[];for(let i=0;i<rows.length;i+=29)batches.push(rows.slice(i,i+29));
 const objs=['<< /Type /Catalog /Pages 2 0 R >>','','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',stream(jpeg.bytes,'/Type /XObject /Subtype /Image /Width '+jpeg.w+' /Height '+jpeg.h+' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode')], refs=[];
 const ink='0.05 0.16 0.20 rg\n',mutedInk='0.24 0.36 0.39 rg\n',white='1 1 1 rg\n';
 const sum=rs.reduce((n,r)=>n+(Number(r.fields.amount)||0),0);
 for(const [i,page] of batches.entries()){
  const p=objs.length+1;refs.push(p+' 0 R');
  objs.push('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << /Logo 5 0 R >> >> /Contents '+(p+1)+' 0 R >>');
  let content=box(0,750,595,92,'0.098 0.129 0.102')+'q '+(64*jpeg.w/jpeg.h).toFixed(2)+' 0 0 64 39 764 cm /Logo Do Q\n'+white+text(435,797,'ENERSCI  |  TANZANIA',9,true)+text(435,780,demo().split('·')[0].trim(),9);
  content+=ink+text(39,717,title,24,true)+mutedInk+text(39,697,single?doc.id+'  |  '+status(doc.status):rs.length+' '+T('results'))+text(400,697,t(F.date)+'  '+(single?doc.fields.date||valueDate(doc)||today():today()));
  if(invoice||receipt){
   const client=invoice&&readable('agents')?record('agents',doc.fields.agentRef):null;
   const recipient=client?.fields.name||doc.fields.payer||doc.fields.name;
   content+=box(39,640,517,40,'0.92 0.97 0.96')+ink+text(47,664,invoice?tr('Mteja','Bill to','Facturer à'):tr('Mlipaji','Received from','Reçu de'),8,true)+text(47,649,crop(recipient,72),11,true)+text(365,656,crop(client?.fields.address||doc.fields.reference||doc.fields.agentRef,33),9);
  }
  content+=box(39,612,517,21,'0.21 0.35 0.14')+white+cols.map(([heading,x,n])=>text(x,619,crop(heading,n),8.5,true)).join('');
  for(const [rowIndex,row] of page.entries()){
   const y=592-rowIndex*17;
   if(rowIndex%2===0)content+=box(39,y-5,517,17,'0.94 0.97 0.97');
   content+=ink+cols.map(([,x,n],idx)=>text(x,y,crop(row[idx],n),8.1,idx===0)).join('')+rule(39,y-5,517);
  }
  if(i===batches.length-1&&modules[k].fields.includes('amount')){
   const y=78;
   content+=box(342,y,214,27,'0.88 0.96 0.94')+ink+text(350,y+10,invoice?tr('Jumla ya ankara','Invoice total','Total facturé'):receipt?tr('Imepokelewa','Amount received','Montant reçu'):tr('Jumla','Total','Total'),9,true)+text(453,y+10,money(sum),9,true);
  }
  content+=rule(39,56,517)+mutedInk+text(39,39,demo()+'  |  KasiEV by ENERSCI',8)+text(489,39,(i+1)+' / '+batches.length,8);
  objs.push(stream(content));
 }
 objs[1]='<< /Type /Pages /Kids ['+refs.join(' ')+'] /Count '+refs.length+' >>';
 let raw='%PDF-1.4\n';const offsets=[0];
 objs.forEach((obj,i)=>{offsets.push(raw.length);raw+=(i+1)+' 0 obj\n'+obj+'\nendobj\n'});
 const from=raw.length;
 raw+='xref\n0 '+offsets.length+'\n0000000000 65535 f \n'+offsets.slice(1).map(n=>String(n).padStart(10,'0')+' 00000 n \n').join('')+'trailer\n<< /Size '+offsets.length+' /Root 1 0 R >>\nstartxref\n'+from+'\n%%EOF';
 download(new Blob([Uint8Array.from(raw,c=>c.charCodeAt(0))],{type:'application/pdf'}),(single?doc.id:k+'-report')+'.pdf');
};
draw();
