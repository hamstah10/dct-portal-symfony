export function demoInvoice() {
  const commands = [
    'BT /F1 23 Tf 48 770 Td (TUNINGFILES - DEMO) Tj ET',
    'BT /F1 16 Tf 48 723 Td (Musterrechnung - keine Zahlungsaufforderung) Tj ET',
    'BT /F1 11 Tf 48 689 Td (Dieses Dokument dient ausschliesslich als Download-Vorschau.) Tj ET',
    'BT /F1 11 Tf 48 666 Td (Es wurde keine echte Buchung oder E-Mail ausgeloest.) Tj ET',
  ].join('\n');
  const objects=['<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Length '+Buffer.byteLength(commands)+' >>\nstream\n'+commands+'\nendstream'];
  let file='%PDF-1.4\n';
  const offsets=objects.map((o,i)=>{const offset=Buffer.byteLength(file);file+=(i+1)+' 0 obj\n'+o+'\nendobj\n';return offset;});
  const xref=Buffer.byteLength(file);
  file+='xref\n0 6\n0000000000 65535 f \n'+offsets.map(x=>String(x).padStart(10,'0')+' 00000 n \n').join('')+'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n'+xref+'\n%%EOF\n';
  return Buffer.from(file);
}
