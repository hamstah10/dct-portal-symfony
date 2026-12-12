import test from 'node:test';
import assert from 'node:assert/strict';
import {endpoint,vehiclePath,normalizeDetails,getPackages,book} from '../src/api.js';
test('nur Pfade auf derselben Domain',()=>{
  assert.equal(endpoint('/api/portal/'),'/api/portal');
  for(const path of ['https://example.test/','//example.test/x','/api/../x','/api/%2e%2e/x','/api?x=1'])assert.throws(()=>endpoint(path));
});
test('dokumentierte Katalogpfade',()=>{
  const c={vehicleBase:'/api/fahrzeugdatenbank'};
  assert.equal(vehiclePath(c,'types'),'/api/fahrzeugdatenbank/types');
  assert.equal(vehiclePath(c,'engine-details',50),'/api/fahrzeugdatenbank/engine-details/50');
  assert.throws(()=>vehiclePath(c,'engine-details','20/30'));
});
test('Serien- und Stagewerte kommen aus der API, Null bleibt Null',()=>{
  const d=normalizeDetails({data:{engine:{name:'Motor A',horsepower:0},stages:[{stage:1,hp:195,nm:400}]}});
  assert.deepEqual(d.original,{hp:0,nm:null});
  assert.deepEqual(d.stages[0],{id:'0',name:'Stage 1',hp:195,nm:400});
});
test('Pakete sind dynamisch und explizit buchbar, API erhält nur Paket-ID',async()=>{
  const old=globalThis.fetch;
  globalThis.fetch=async(path,req)=>{
    if(path==='/api/packages')return Response.json({packages:[{id:'change-me',name:'Frisch',priceLabel:'10 €',durationLabel:'3 Wochen',bookable:true}]});
    assert.equal(path,'/api/book'); assert.equal(req.credentials,'same-origin');
    assert.deepEqual(JSON.parse(req.body),{packageId:'change-me'});
    assert.equal(req.headers['X-CSRF-Token'],'fixture');
    assert.equal(req.headers['Idempotency-Key'],'fixture-key');
    return Response.json({status:'pending'});
  };
  try{
    const c={packages:'/api/packages',bookings:'/api/book'};
    const [p]=await getPackages(c);
    assert.deepEqual([p.title,p.priceLabel,p.durationLabel,p.bookable],['Frisch','10 €','3 Wochen',true]);
    assert.throws(()=>book(c,p,{},'fixture-key'));
    assert.equal((await book(c,p,{csrfToken:'fixture'},'fixture-key')).status,'pending');
  }finally{globalThis.fetch=old;}
});

test('Buchungsbestätigung und Verlauf verwenden nur sichere PDF-Pfade',async()=>{
  const {normalizeBooking}=await import('../src/api.js');
  const sample={id:'b_1',status:'pending',paymentStatus:'unpaid',invoice:{number:'RE-1',pdfUrl:'/api/invoices/b_1.pdf',emailStatus:'sent'}};
  assert.equal(normalizeBooking({data:sample}).invoice.pdfUrl,'/api/invoices/b_1.pdf');
  assert.equal(normalizeBooking({...sample,invoice:{...sample.invoice,pdfUrl:'//example.test/x'}}).invoice.pdfUrl,null);
  assert.equal(normalizeBooking({...sample,invoice:{...sample.invoice,emailStatus:'weird'}}).invoice.emailStatus,null);
});

test('Konfigurationslink erst nach bestätigter Rechnung, nur verifizierte Ziel-Domain',async()=>{
  const {configurationDestination}=await import('../src/api.js');
  const ready={status:'active',invoiceApproval:'confirmed',configuration:{status:'ready',url:'/portal/paket/123'}};
  assert.equal(configurationDestination(ready),'/portal/paket/123');
  assert.equal(configurationDestination({...ready,invoiceApproval:'pending'}),null);
  assert.equal(configurationDestination({...ready,status:'expired'}),null);
  assert.equal(configurationDestination({...ready,configuration:{...ready.configuration,url:'https://paket.example/start?t=123'}},['https://paket.example']),'https://paket.example/start?t=123');
  for(const url of ['//bad.example','javascript:alert(1)','https://bad.example/start'])assert.equal(configurationDestination({...ready,configuration:{...ready.configuration,url}},['https://paket.example']),null);
});
