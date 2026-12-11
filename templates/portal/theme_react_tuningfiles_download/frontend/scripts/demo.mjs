import {createServer as createVite} from 'vite';
import {demoInvoice} from './demo-invoice.mjs';
import {randomUUID} from 'node:crypto';

const root='/demo-api', csrf=randomUUID();
const links={session:root+'/session',packages:root+'/packages',access:root+'/access',bookings:root+'/bookings',vehicleBase:root+'/fahrzeugdatenbank',loginRequest:root+'/login',demoVehicleBase:root+'/demo-fahrzeuge',localDemo:true};
const packages=[
  {id:'demo-30',title:'Werkstatt 30',description:'Datenbankzugang für gelegentliche Abfragen.',durationLabel:'30 Tage Laufzeit',priceLabel:'49,00 € · nur Demo',features:['Fahrzeug- und Motordaten','Leistungsstufen'],bookable:true},
  {id:'demo-365',title:'Werkstatt 365',description:'Datenbankzugang für den laufenden Werkstattbetrieb.',durationLabel:'365 Tage Laufzeit',priceLabel:'449,00 € · nur Demo',features:['Fahrzeug- und Motordaten','Leistungsstufen'],bookable:true}
];
const table={
  types:[{id:1,name:'Pkw'}],
  'brands/1':[{id:20,name:'BMW'},{id:21,name:'Audi'}],
  'series/20':[{id:30,name:'3er'}],
  'series/21':[{id:31,name:'A4'}],
  'models/30':[{id:40,name:'G20'}],
  'models/31':[{id:41,name:'B9'}],
  'engines/40':[{id:50,name:'330d · 3.0 Diesel (B57)'}],
  'engines/41':[{id:51,name:'40 TDI · 2.0 Diesel'}],
  'engine-details/50':{brand:{name:'BMW'},series:{name:'3er'},model:{name:'G20'},engine:{name:'BMW 330d',fuel:'Diesel',horsepower:265,torque:580},stages:[{id:1,name:'Stage 1',horsepower:320,torque:650}]},
  'engine-details/51':{brand:{name:'Audi'},series:{name:'A4'},model:{name:'B9'},engine:{name:'Audi A4 40 TDI',fuel:'Diesel',horsepower:190,torque:400},stages:[{id:1,name:'Stage 1',horsepower:225,torque:460}]},
};
let reservation=null;
let approved=false;
const demoEmail='demo@tuningfux.example';
const loginTokens=new Map();
const demoSessions=new Set();
const now=()=>Date.now();
function signedIn(req){return (req.headers.cookie??'').split(';').map(s=>s.trim()).some(s=>s.startsWith('tf_demo_session=')&&demoSessions.has(s.slice('tf_demo_session='.length)));}
async function readJson(req){let input='';for await(const chunk of req){input+=chunk;if(input.length>3000)throw new Error('Body too large');}return JSON.parse(input);}
function reply(res,code,body) {
  res.writeHead(code,{'Content-Type':'application/json; charset=utf-8','Cache-Control':'no-store'});
  res.end(JSON.stringify(body));
}
const demo = {
  name:'explicit-local-demo',
  configureServer(server) {
    server.middlewares.use(async(req,res,next)=>{
      const path=(req.url??'').split('?')[0];
      if(path==='/portal-config.json')return reply(res,200,links);
      if(!path.startsWith(root+'/'))return next();
      if(req.method==='POST'&&path===links.loginRequest){
        try {
          const {email}=await readJson(req);
          if(typeof email==='string'&&email.trim().toLowerCase()===demoEmail){
            for(const [k,v] of loginTokens)if(v<=now())loginTokens.delete(k);
            const token=randomUUID();
            loginTokens.set(token,now()+5*60*1000);
            return reply(res,202,{demoLink:root+'/verify/'+token});
          }
          return reply(res,202,{});
        } catch {return reply(res,400,{error:'invalid request'});}
      }
      if(req.method==='GET'&&path.startsWith(root+'/verify/')){
        const key=path.slice((root+'/verify/').length);
        const expires=loginTokens.get(key);
        loginTokens.delete(key);
        if(!expires || expires<now())return reply(res,401,{error:'invalid demo login'});
        const cookie=randomUUID();
        demoSessions.add(cookie);
        res.writeHead(303,{'Location':'/','Set-Cookie':'tf_demo_session='+cookie+'; Path=/; HttpOnly; SameSite=Lax','Cache-Control':'no-store','Referrer-Policy':'no-referrer'});
        return res.end();
      }
      if(!signedIn(req))return reply(res,401,{error:'demo login required'});
      if(req.method==='POST'&&path===root+'/test/approve'){
        const qa=process.env.DEMO_APPROVAL_KEY;
        if(!qa || req.headers['x-demo-approval-key']!==qa)return reply(res,403,{error:'fixture only'});
        if(!reservation)return reply(res,409,{error:'book first'});
        approved=true;
        reservation.booking={...reservation.booking,status:'active',paymentStatus:'paid'};
        return reply(res,200,{approved});
      }
      if(req.method==='GET'){
        if(path===links.session)return reply(res,200,{authenticated:true,displayName:'TuningFiles Demo',csrfToken:csrf,billing:{recipient:'TuningFiles Musterwerkstatt',lines:['Demostraße 1','00000 Musterstadt']}});
        if(path===links.packages)return reply(res,200,{packages});
        if(path===links.bookings)return reply(res,200,{bookings:reservation?[reservation.booking]:[]});
        if(reservation&&path===reservation.booking.invoice.pdfUrl){
          const bytes=demoInvoice();
          res.writeHead(200,{'Content-Type':'application/pdf','Content-Disposition':'attachment; filename="TuningFiles-Musterrechnung.pdf"','Cache-Control':'private, no-store','Content-Length':bytes.length});
          return res.end(bytes);
        }
        if(path===links.access)return reply(res,200,approved?{status:'active',invoiceApproval:'confirmed',configuration:{status:'ready',url:root+'/configure',emailStatus:'simulated'}}:{status:reservation?'pending':'inactive',invoiceApproval:reservation?'pending':null});
        if(path===root+'/configure'){
          if(!approved)return reply(res,403,{error:'approval required'});
          res.writeHead(200,{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'});
          return res.end('<!doctype html><html lang="de"><meta charset="utf-8"><title>Demo-Konfigurationsziel</title><body><main><h1>Demo-Konfigurationsziel</h1><p>Im Livebetrieb öffnet sich hier eure vorhandene Paketkonfiguration.</p><a href="/#zugang">Zurück zum Portal</a></main></body></html>');
        }
        for(const [base,isFull] of [[links.vehicleBase,true],[links.demoVehicleBase,false]]){
          if(!path.startsWith(base+'/'))continue;
          if(isFull&&!approved)return reply(res,403,{error:'approval required'});
          const route=path.slice(base.length+1);
          if(Object.hasOwn(table,route))return reply(res,200,{data:table[route]});
        }
      }
      if(req.method==='POST'&&path===links.bookings){
        const idempotency=req.headers['idempotency-key'];
        if(req.headers['x-csrf-token']!==csrf || typeof idempotency!=='string')return reply(res,403,{error:'demo forbidden'});
        try{
          const {packageId}=await readJson(req);
          const pkg=packages.find(x=>x.id===packageId&&x.bookable);
          if(!pkg)return reply(res,400,{error:'unknown demo package'});
          if(reservation){
            if(reservation.key===idempotency&&reservation.packageId===packageId)return reply(res,200,reservation.booking);
            return reply(res,409,{status:'pending'});
          }
          const id=randomUUID();
          const booking={id,status:'pending',packageTitle:pkg.title,priceLabel:pkg.priceLabel,durationLabel:pkg.durationLabel,createdAt:new Date().toISOString(),paymentStatus:'unpaid',
            invoice:{number:'DEMO-001',pdfUrl:root+'/invoices/'+id+'.pdf',emailStatus:'simulated'}};
          reservation={key:idempotency,packageId,booking};
          return reply(res,201,booking);
        }catch{return reply(res,400,{error:'invalid JSON'});}
      }
      return reply(res,404,{error:'unknown demo route'});
    });
  },
};
if(process.env.NODE_ENV==='production')throw new Error('Das Demo-Script darf nicht im Produktionsmodus laufen.');
const server=await createVite({plugins:[demo],server:{host:'127.0.0.1',port:Number(process.env.DEMO_PORT??5173),strictPort:true}});
await server.listen();server.printUrls();
