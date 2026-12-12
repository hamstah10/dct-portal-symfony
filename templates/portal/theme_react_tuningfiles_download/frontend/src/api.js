const keys = ['session','packages','access','bookings','vehicleBase','loginRequest','demoVehicleBase','widget','password','passwordLogin'];
const allowed = /^\/[a-zA-Z0-9._~/-]+$/;

export class ApiError extends Error {
  constructor(status, detail) { super(detail); this.status = status; }
}

export function endpoint(path) {
  if (typeof path !== 'string' || !allowed.test(path) || path.includes('//') || path.split('/').some(s => s === '.' || s === '..'))
    throw new Error('Ungültiger API-Pfad. Erlaubt sind nur relative Pfade auf derselben Domain.');
  return path.replace(/\/$/, '');
}

export async function json(url, options = {}) {
  const {headers, ...rest} = options;
  const response = await fetch(endpoint(url), {
    ...rest, credentials: 'same-origin', cache: 'no-store', redirect:'error',
    headers: {Accept:'application/json', ...headers},
  });
  if (!response.ok) {
    const labels = {401:'Bitte melde dich mit deinem bestehenden Konto an.',403:'Für diese Funktion fehlt eine aktive Freischaltung.',409:'Eine Buchung für dieses Paket ist bereits vorhanden. Bitte aktualisiere deinen Zugangsstatus.',429:'Zu viele Anfragen. Bitte versuche es gleich noch einmal.',503:'Die API steht gerade nicht zur Verfügung.'};
    throw new ApiError(response.status, labels[response.status] || 'Die Anfrage konnte nicht abgeschlossen werden.');
  }
  if (!response.headers.get('content-type')?.includes('json')) throw new Error('Die API hat keine JSON-Antwort geliefert.');
  return response.json();
}

export async function config() {
  const c = await json('/portal-config.json');
  if (keys.some(k => !c[k])) throw new Error('Die Portal-API ist noch nicht konfiguriert.');
  return {...Object.fromEntries(keys.map(k => [k,endpoint(c[k])])),
    localDemo:import.meta.env?.DEV === true && c.localDemo === true,
    configurationOrigins:Array.isArray(c.configurationOrigins) ? c.configurationOrigins.filter(x=>typeof x==='string') : []};
}

function checkedId(value) {
  if (!['string','number'].includes(typeof value) || !/^[A-Za-z0-9_-]{1,120}$/.test(String(value))) throw new Error('Ungültige Katalog-ID.');
  return String(value);
}

export const vehicleSections = ['types','brands','series','models','engines'];
export function vehiclePath(c, section, id = null) {
  if (!vehicleSections.includes(section) && section !== 'engine-details') throw new Error('Unbekannter Katalogbereich.');
  if ((section === 'types') !== (id === null)) throw new Error('Katalog-ID fehlt oder ist nicht vorgesehen.');
  return endpoint(c.vehicleBase) + '/' + section + (id === null ? '' : '/' + checkedId(id));
}

function object(payload) {
  const value = payload?.data ?? payload;
  if (!value || Array.isArray(value) || typeof value !== 'object') throw new Error('Unerwartetes API-Format.');
  return value;
}

function list(payload, key) {
  const value = payload?.data ?? payload;
  const rows = Array.isArray(value) ? value : value?.[key] ?? value?.items;
  if (!Array.isArray(rows)) throw new Error('Unerwartetes Listenformat der API.');
  return rows;
}

function number(v) {
  return typeof v === 'number' && Number.isFinite(v) ? v : null;
}

function metric(raw) { return {hp:number(raw?.horsepower ?? raw?.hp),nm:number(raw?.torque ?? raw?.nm)}; }

const text = v => typeof v === 'string' && v.trim() ? v.trim() : null;
const arr = v => Array.isArray(v) ? v : [];
// Nur echte Bilddateien per https oder vom selben Host; Platzhalter wie „…/lucide:wind" fallen weg.
export function imageUrl(v) {
  const s = text(v);
  return s && /^(https:\/\/[^\s"'<>]+|\/(?!\/)[^\s"'<>]*)\.(svg|png|jpe?g|webp|gif)(\?[^\s"'<>]*)?$/i.test(s) ? s : null;
}
function tools(raw) {
  const entries = arr(raw?.toolEntries).map(t => ({maker:text(t?.manufacturer), logo:imageUrl(t?.manufacturerLogo),
    methods:arr(t?.methods).map(m => text(m?.name)).filter(Boolean)})).filter(t => t.maker || t.methods.length);
  if (entries.length) return entries;
  const methods = arr(raw?.toolMethods).map(m => text(m?.name)).filter(Boolean);
  return methods.length || text(raw?.toolManufacturer) ? [{maker:text(raw?.toolManufacturer), logo:imageUrl(raw?.toolManufacturerLogo), methods}] : [];
}
function curve(v) { return arr(v).filter(p => Array.isArray(p) && Number.isFinite(p[0]) && Number.isFinite(p[1])).map(p => [p[0], p[1]]); }
function dyno(raw) {
  const c = raw && typeof raw === 'object' ? raw : null;
  if (!c) return null;
  const out = {original:{power:curve(c.original?.power), torque:curve(c.original?.torque)},
    optimized:{power:curve(c.optimized?.power), torque:curve(c.optimized?.torque)}};
  return out.optimized.power.length > 1 || out.optimized.torque.length > 1 ? out : null;
}
function option(o) {
  const cat = o?.category && typeof o.category === 'object' ? o.category : null;
  return {name:text(o?.name) ?? text(o?.masterOptionName), description:text(o?.description), icon:imageUrl(o?.icon),
    category:text(cat?.name) ?? 'Weitere Optionen', categorySorting:Number.isFinite(cat?.sorting) ? cat.sorting : 9999};
}
export function groupOptions(list) {
  const seen = new Set(), groups = new Map();
  for (const o of list) {
    if (!o.name || seen.has(o.name.toLowerCase())) continue;
    seen.add(o.name.toLowerCase());
    const g = groups.get(o.category) ?? {name:o.category, sorting:o.categorySorting, options:[]};
    g.sorting = Math.min(g.sorting, o.categorySorting); g.options.push(o); groups.set(o.category, g);
  }
  return [...groups.values()].sort((a,b) => a.sorting - b.sorting || a.name.localeCompare(b.name,'de'));
}

export function normalizeDetails(payload) {
  const data = object(payload);
  const engine = data.engine ?? data;
  const stages = arr(data.stages);
  const ecus = arr(data.ecus).map((e,i) => ({id:String(e?.id ?? i), name:text(e?.name) ?? 'Steuergerät', kind:text(e?.controlUnitKind) ?? text(e?.type)?.toUpperCase() ?? null,
    manufacturer:text(e?.manufacturer), logo:imageUrl(e?.manufacturerLogo), tools:tools(e), options:arr(e?.options).map(option)}));
  return {title:String(engine.name ?? engine.label ?? 'Motordetails'),
    description:[data.brand?.name,data.series?.name,data.model?.name,engine.fuel].filter(x=>typeof x==='string').join(' · '),
    brandLogo:imageUrl(data.brand?.image),
    facts:[['Motorcode',text(engine.engineCode)],['Hubraum',text(String(engine.displacement ?? '')) && engine.displacement+' ccm'],['Kraftstoff',text(engine.fuel)],
      ['Verdichtung',text(engine.compression)],['Bohrung × Hub',text(engine.boreStroke)],['Antrieb',text(engine.drivetrain)],['Aufladung',text(engine.turbocharger)]].filter(([,v]) => v),
    original:metric(engine),
    stages:stages.map((s,i)=>({
      id:String(s.id ?? i), name:String(s.name ?? s.label ?? (s.stage === undefined ? 'Leistungsstufe' : 'Stage ' + s.stage)), ...metric(s)
    })),
    dyno:stages.map(s => dyno(s?.dynoChart)),
    ecus,
    optionGroups:groupOptions([...ecus.flatMap(e => e.options), ...arr(data.engineOptions).map(option)]),
    gearboxes:arr(data.gearboxes).map((g,i) => ({id:String(g?.id ?? i), name:text(g?.title) ?? text(g?.name) ?? 'Getriebe', type:text(g?.type),
      manufacturer:text(g?.manufacturer), logo:imageUrl(g?.manufacturerLogo) ?? imageUrl(g?.icon), description:text(g?.description), tools:tools(g)}))};
}

export const getSession = async c => {
  const s = object(await json(c.session));
  if (s.authenticated !== true || typeof s.displayName !== 'string') throw new ApiError(401,'Bitte melde dich mit deinem bestehenden Konto an.');
  const billing=s.billing && typeof s.billing.recipient==='string' && Array.isArray(s.billing.lines) ?
    {recipient:s.billing.recipient,lines:s.billing.lines.filter(x=>typeof x==='string')} : null;
  return {displayName:s.displayName,billing,hasPassword:s.hasPassword===true,csrfToken:typeof s.csrfToken === 'string' ? s.csrfToken : null};
};
export const getAccess = async c => {
  const s = object(await json(c.access));
  if (!['inactive','pending','active','expired','revoked'].includes(s.status)) throw new Error('Unbekannter Zugangsstatus.');
  return {...s,configurationUrl:configurationDestination(s,c.configurationOrigins)};
};
export function configurationDestination(access,origins=[]) {
  const part=access.configuration;
  if(access.status!=='active'||access.invoiceApproval!=='confirmed'||part?.status!=='ready'||typeof part.url!=='string')return null;
  if(part.url==='/widget')return '#widget';
  try {return endpoint(part.url);} catch {}
  try {
    const url=new URL(part.url);
    return url.protocol==='https:' && !url.username && !url.password && origins.includes(url.origin) ? url.href : null;
  } catch {return null;}
}
export async function beginEmailLogin(c,email) {
  const resp=await fetch(endpoint(c.loginRequest),{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
    headers:{Accept:'application/json','Content-Type':'application/json'},body:JSON.stringify({email:email.trim()})});
  if(!resp.ok) throw new Error(resp.status===429?'Bitte warte kurz, bevor du einen neuen Anmeldelink anforderst.':'Der Anmeldelink konnte nicht angefordert werden. Bitte versuche es erneut.');
  if(!c.localDemo||!resp.headers.get('content-type')?.includes('json'))return null;
  const data=await resp.json();
  return data.demoLink ? endpoint(data.demoLink) : null;
}
function normalizePackage(p) { return {
  id:checkedId(p.id), title:String(p.title ?? p.name ?? 'Paket'), description:typeof p.description === 'string' ? p.description : '',
  durationLabel:typeof p.durationLabel === 'string' ? p.durationLabel : '',
  priceLabel:typeof p.priceLabel === 'string' ? p.priceLabel : '',
  features:Array.isArray(p.features) ? p.features.filter(x=>typeof x==='string') : [],
  bookable:p.bookable === true,
  groupId:Number.isInteger(p.groupId)?p.groupId:null,
  months:Number.isInteger(p.months)?p.months:null,
  monthly:typeof p.monthly==='number'?p.monthly:null,
  yearly:typeof p.yearly==='number'&&p.yearly>0?p.yearly:null,
  setup:typeof p.setup==='number'?p.setup:0,
  billing:p.billing==='yearly'?'yearly':'monthly',
  total:typeof p.total==='number'?p.total:null,
  monthlyAfterDiscount:typeof p.monthlyAfterDiscount==='number'?p.monthlyAfterDiscount:null,
  discount:p.discount&&['percent','months'].includes(p.discount.type)&&typeof p.discount.label==='string'?{type:p.discount.type,value:Number(p.discount.value)||0,label:p.discount.label}:null,
}; }
export const getPackages = async c => list(await json(c.packages),'packages').map(normalizePackage);
const str=v=>typeof v==='string'?v:'';
export async function getCatalog(c) {
  const raw=await json(c.packages);
  const packages=list(raw,'packages').map(normalizePackage);
  const groups=(Array.isArray(raw?.groups)?raw.groups:[]).filter(g=>Number.isInteger(g?.id)).map(g=>({id:g.id,title:str(g.title)||'Paket',type:str(g.type),summary:str(g.summary),
    blocks:(Array.isArray(g.blocks)?g.blocks:[]).filter(b=>['p','li','h'].includes(b?.type)&&typeof b.text==='string'),
    software:(Array.isArray(g.software)?g.software:[]).filter(x=>typeof x?.name==='string').map(x=>({name:x.name,description:str(x.description)})),
    category:Number.isInteger(g.category?.id)&&typeof g.category.name==='string'?{id:g.category.id,name:g.category.name,sort:Number(g.category.sort)||0}:null,
    tiers:packages.filter(p=>p.groupId===g.id)})).filter(g=>g.tiers.length>0);
  return {packages,groups};
}
export const getOptions = async (c, s, id, signal) =>
  list(await json(vehiclePath(c,s,id),{signal}),s).map(x=>({id:checkedId(x.id), label:String(x.name ?? x.label ?? x.id), image:imageUrl(x.image) ?? imageUrl(x.icon)}));
export const getDetails = async (c, id, signal) => normalizeDetails(await json(vehiclePath(c,'engine-details',id),{signal}));
export function book(c,p,s,key) {
  if (!s.csrfToken) throw new Error('Das Konto kann derzeit keine Buchung autorisieren.');
  return json(c.bookings,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':s.csrfToken,'Idempotency-Key':key},
    body:JSON.stringify({packageId:checkedId(p.id)})});
}

export function normalizeBooking(raw) {
  const b = object(raw);
  const i = b.invoice;
  let invoice = null;
  if (i && typeof i === 'object') {
    let pdfUrl = null;
    if (i.pdfUrl) { try { pdfUrl = endpoint(i.pdfUrl); } catch { /* never expose unsafe links */ } }
    invoice = {pdfUrl, number:typeof i.number==='string'?i.number:'',
      emailStatus:['sent','queued','failed','simulated'].includes(i.emailStatus)?i.emailStatus:null};
  }
  return {id:b.id == null ? null : checkedId(b.id), status:b.status,
    packageTitle:typeof b.packageTitle==='string'?b.packageTitle:'',
    priceLabel:typeof b.priceLabel==='string'?b.priceLabel:'',
    durationLabel:typeof b.durationLabel==='string'?b.durationLabel:'',
    createdAt:typeof b.createdAt==='string'?b.createdAt:null,
    validFrom:typeof b.validFrom==='string'?b.validFrom:null,
    validUntil:typeof b.validUntil==='string'?b.validUntil:null,
    widgetId:Number.isInteger(b.widgetId)&&b.widgetId>0?b.widgetId:null,
    paymentStatus:['unpaid','paid','cancelled'].includes(b.paymentStatus)?b.paymentStatus:null,
    invoice};
}

export const getBookings = async (c,signal) => list(await json(c.bookings,{signal}),'bookings').map(normalizeBooking);

/** Schreibende Anfrage mit JSON-Antwort; Fehlertexte und Feldfehler kommen vom Server. */
async function send(url,method,body,csrfToken=null) {
  const headers={Accept:'application/json','Content-Type':'application/json'};
  if(csrfToken)headers['X-CSRF-Token']=csrfToken;
  const resp=await fetch(endpoint(url),{method,credentials:'same-origin',cache:'no-store',redirect:'error',headers,body:JSON.stringify(body)});
  const data=resp.headers.get('content-type')?.includes('json')?await resp.json().catch(()=>null):null;
  if(!resp.ok){const e=new ApiError(resp.status,typeof data?.error==='string'?data.error:'Die Anfrage konnte nicht abgeschlossen werden.');e.fields=data?.fields&&typeof data.fields==='object'?data.fields:{};e.passwordRequired=data?.passwordRequired===true;throw e;}
  return data;
}
export const passwordLogin=(c,email,password)=>send(c.passwordLogin,'POST',{email:email.trim(),password});
export const setPassword=(c,s,password)=>send(c.password,'POST',{password},s.csrfToken);
async function getJson(url,fallback) {
  const resp=await fetch(endpoint(url),{credentials:'same-origin',cache:'no-store',redirect:'error',headers:{Accept:'application/json'}});
  const data=resp.headers.get('content-type')?.includes('json')?await resp.json().catch(()=>null):null;
  if(!resp.ok){const e=new ApiError(resp.status,typeof data?.error==='string'?data.error:fallback);e.passwordRequired=data?.passwordRequired===true;throw e;}
  return object(data);
}
const widgetId=id=>{if(!Number.isInteger(id)||id<1)throw new Error('Ungültige Widget-ID.');return id;};
export const getWidgets=async c=>list(await getJson(c.widget,'Die Widgets konnten nicht geladen werden.'),'widgets').map(w=>({id:widgetId(w.id),title:String(w.title??''),packageTitle:String(w.packageTitle??''),validUntil:typeof w.validUntil==='string'?w.validUntil:null,active:w.active===true}));
export const getWidget=(c,id)=>getJson(c.widget+'/'+widgetId(id),'Das Widget konnte nicht geladen werden.');
export const saveWidget=(c,s,id,values)=>send(c.widget+'/'+widgetId(id),'PUT',{values},s.csrfToken);
