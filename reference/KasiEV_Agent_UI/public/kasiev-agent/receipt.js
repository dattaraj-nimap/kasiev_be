'use strict';
function paymentReceiptPdf({brand, title, amountLabel, amount, status, rows, note}) {
 const ink = '0.098 0.129 0.102';
 const muted = '0.32157 0.41176 0.43922';
 const mint = '0.67 0.84 0.42';
 const instructions = [];
 function literal(value) {
  return '(' + [...value.replace(/[\u00a0\u202f]/g,' ').replaceAll('’',"'").replaceAll('–','-')].map(char => {
   const point = char.codePointAt(0);
   if (point > 255) return '?';
   if (point < 32 || point > 126) return '\\'+point.toString(8).padStart(3,'0');
   return /[()\\]/.test(char) ? '\\'+char : char;
  }).join('') + ')';
 }
 function text(value, x, y, size, color=ink, bold=false) {
  instructions.push('BT /'+(bold?'F2':'F1')+' '+size+' Tf '+color+' rg 1 0 0 1 '+x+' '+y+' Tm '+literal(value)+' Tj ET');
 }
 function rect(x,y,w,h,color) {
  instructions.push(color+' rg '+x+' '+y+' '+w+' '+h+' re f');
 }
 rect(38,720,519,85,ink);
 instructions.push('q 110 0 0 62.56 54 731 cm /Brand Do Q');
 text('DEMO',499,769,11,mint,true);
 text(title,38,679,26,ink,true);
 rect(38,574,519,79,'0.95686 0.97255 0.96863');
 text(amountLabel,54,627,11,muted);
 text(amount,54,591,28,ink,true);
 text(status,382,606,11,ink,true);
 rows.forEach(([label,value], index) => {
  const y = 540-index*32;
  text(label,42,y,11,muted);
  text(value,267,y,12,ink,true);
  rect(38,y-11,519,0.65,'0.86275 0.90980 0.90588');
 });
 text(note,38,245,10,muted);
 const stream = instructions.join('\n')+'\n';
 const logoStream = Array.from(new Uint8Array(brand),byte=>byte.toString(16).padStart(2,'0')).join('')+'>\n';
 const objects = [
  '<< /Type /Catalog /Pages 2 0 R >>',
  '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
  '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> /XObject << /Brand 7 0 R >> >> /Contents 6 0 R >>',
  '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
  '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
  '<< /Length '+stream.length+' >>\nstream\n'+stream+'endstream',
  '<< /Type /XObject /Subtype /Image /Width 480 /Height 273 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter [/ASCIIHexDecode /DCTDecode] /Length '+logoStream.length+' >>\nstream\n'+logoStream+'endstream'
 ];
 let document = '%PDF-1.4\n';
 const offsets = objects.map((object,index)=>{
  const offset = document.length;
  document += (index+1)+' 0 obj\n'+object+'\nendobj\n';
  return offset;
 });
 const crossReference = document.length;
 document += 'xref\n0 '+(objects.length+1)+'\n0000000000 65535 f \n';
 document += offsets.map(offset=>String(offset).padStart(10,'0')+' 00000 n \n').join('');
 return document+'trailer\n<< /Size '+(objects.length+1)+' /Root 1 0 R >>\nstartxref\n'+crossReference+'\n%%EOF\n';
}
