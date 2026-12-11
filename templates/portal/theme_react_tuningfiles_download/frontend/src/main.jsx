import React, {useEffect,useRef,useState} from 'react';
import {createRoot} from 'react-dom/client';
import {api} from './portal.js';
import './style.css';

const STATUS = {inactive:'Nicht freigeschaltet',pending:'Wartet auf Freigabe',active:'Aktiv',expired:'Abgelaufen',revoked:'Gesperrt'};
const LABELS = ['Fahrzeugtyp','Hersteller','Baureihe','Modell','Motor'];
const formatNumber = new Intl.NumberFormat('de-DE',{maximumFractionDigits:1});
function date(v) { const d = new Date(v ?? NaN); return Number.isNaN(d.getTime()) ? '' : d.toLocaleDateString('de-DE'); }
const Logo = () => <img className="logo" src={import.meta.env.BASE_URL+'logo.png'} alt="TuningFiles-Download.com"/>;
const Lock = () => <svg className="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>;
const Tick = () => <svg className="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>;
const STEPS = ['Demo','Paket','Buchen','Freigabe','Konfigurieren'];
function Stepper({current}) {
  return <ol className="stepper" aria-label="Fortschritt">{STEPS.map((label,i)=><li key={label} className={i<current?'done':i===current?'on':''} aria-current={i===current?'step':undefined}>{i<current?<Tick/>:<span>{i+1}</span>}<b>{label}</b></li>)}
    <li className="stepper-short" style={{"--p":(current+1)*20}} aria-hidden="true">Schritt {current+1} von 5: <b>{STEPS[current]}</b></li></ol>;
}
const Kicker = ({children}) => <div className="kicker">{children}</div>;
const PanelTitle = ({children}) => <h2 className="panel-title">{children}</h2>;
const ErrorLine = ({children}) => children ? <p className="error" role="alert">{children}</p> : null;

function App() {
  const [page,setPage] = useState(location.hash === '#zugang' ? 'access' : 'vehicles');
  const [c,setConfig] = useState(null);
  const [session,setSession] = useState(null);
  const [access,setAccess] = useState(null);
  const [ready,setReady] = useState(false);
  const [problem,setProblem] = useState('');
  const [loginNeeded,setLoginNeeded] = useState(false);
  const [choosing,setChoosing] = useState(false);
  async function refresh() {
    setReady(false); setProblem(''); setLoginNeeded(false); setAccess(null); setSession(null);
    try {
      const current = await api.config(); setConfig(current);
      const identity = await api.getSession(current); setSession(identity);
      setAccess(await api.getAccess(current));
    } catch (e) { setProblem(e.message); setLoginNeeded(e.status===401); if(e.status===401)setSession(null); } finally {setReady(true);}
  }
  useEffect(()=>{refresh();},[]);
  useEffect(()=>{
    const sync = () => setPage(location.hash === '#zugang' ? 'access' : 'vehicles');
    window.addEventListener('hashchange',sync); return ()=>window.removeEventListener('hashchange',sync);
  },[]);
  const demo = c?.localDemo === true;
  const full = access?.status === 'active' && access?.invoiceApproval === 'confirmed';
  const step = full ? 4 : access?.status === 'pending' ? 3 : choosing ? 2 : page === 'access' ? 1 : 0;
  async function refreshAccess(){setAccess(await api.getAccess(c));}
  return <>
    <header className="header"><div className="header-inner">
      <a className="brand" href="#datenbank" aria-label="TuningFiles Kundenportal"><Logo/></a>
      {session&&<nav aria-label="Portal"><a href="#datenbank" aria-current={page==='vehicles'?'page':undefined}>Fahrzeugdatenbank</a><a href="#zugang" aria-current={page==='access'?'page':undefined}>Mein Zugang</a></nav>}
      {!session && <span className="brand-tag">Kundenportal</span>}
      {session && <span className="account" title={session.displayName}>{session.displayName.trim().split(/\s+/).slice(0,2).map(s=>s[0]).join('').toUpperCase()}</span>}
    </div></header>
    <main>
      {session && ready && access && <Stepper current={step}/>}
      <section className="hero"><div className="hero-content">
        {session && (demo || (page==='vehicles'&&!full)) && <span className="badge badge-solid">Demo · Beispieldaten</span>}
        {(!session||page==='vehicles'||page==='access')&&<div className="hero-copy"><h1>{!session||page==='vehicles'?'Chiptuning-Datenbank':'Mein Zugang'}</h1><p>{!session?'Melde dich mit deinem bestehenden TuningFiles-Kundenkonto an.':page==='vehicles'?'Fahrzeuge, Motoren und Leistungsstufen auf einen Blick.':'Wähle dein Zugangspaket, buche auf Rechnung und konfiguriere nach der Freigabe.'}</p></div>}
      </div></section>
      {!ready && <p className="message" role="status">Portal wird geladen …</p>}
      {ready&&c&&loginNeeded&&<EmailEntry c={c}/>}
      {ready && problem && !loginNeeded && <section className="panel"><PanelTitle>Portal nicht verfügbar</PanelTitle><div className="pad">
        <ErrorLine>{problem}</ErrorLine><button className="secondary" onClick={refresh}>Erneut versuchen</button>
      </div></section>}
      {ready && access && session && (page==='vehicles' ?
        <div className="layout"><div><Catalog key={full?'full':'demo'} c={c} base={full?c.vehicleBase:c.demoVehicleBase}/></div>
        <aside><AccessCard access={access} refreshAccess={refreshAccess} demo={demo}/></aside></div> :
        <div className="layout layout-access"><Packages c={c} session={{...session,demo}} access={access} refreshAccess={refreshAccess} onChoosing={setChoosing}/>
        <aside><AccessCard access={access} link={false} refreshAccess={refreshAccess} demo={demo}/></aside></div>)}
      <footer><span><b>TuningFiles</b> <i>·</i> Kundenportal</span><span>{demo ? 'Fahrzeugdatenbank · DEMO' : 'Fahrzeugdatenbank'}</span></footer>
    </main>
  </>;
}

function EmailEntry({c}) {
  const [email,setEmail]=useState('');
  const [sent,setSent]=useState(false);
  const [demoLink,setDemoLink]=useState(null);
  const [busy,setBusy]=useState(false);
  const [error,setError]=useState('');
  async function send(e) {
    e.preventDefault(); if(busy)return;
    setBusy(true);setError('');setSent(false);setDemoLink(null);
    try {setDemoLink(await api.beginEmailLogin(c,email));setSent(true);}
    catch(e){setError(e.message);}finally{setBusy(false);}
  }
  return <div className="login-grid"><div className="login-intro"><Kicker>Bestandskunden</Kicker>
    <ol className="intro-steps">{[['Anmelden','Per Link, ohne Passwort und ohne neue Registrierung.'],['Ausprobieren','Fahrzeug wählen, Serie und Stage vergleichen.'],['Paket buchen','Auf Rechnung. Freischaltung nach Bestätigung.']].map(([t,d],i)=><li key={t}><span>0{i+1}</span><div><b>{t}</b><p>{d}</p></div></li>)}</ol></div>
  <section className="panel login accent"><div className="pad">
    <Kicker>Anmeldung</Kicker><h2 className="card-title">Mit E-Mail anmelden</h2>
    <p>Gib die E-Mail-Adresse ein, die bei TuningFiles hinterlegt ist.</p>
    <form onSubmit={send}><label htmlFor="login-email">E-Mail-Adresse</label>
      <input id="login-email" type="email" autoComplete="email" maxLength={254} required value={email} onChange={e=>{setEmail(e.target.value);setSent(false);setDemoLink(null);}} placeholder="name@firma.de" disabled={busy}/>
      <button className={sent?'secondary block':'primary block'} type="submit" disabled={busy}>{busy?'Wird angefordert …':sent?'Neuen Link anfordern':'Anmeldelink anfordern'}</button>
    </form>
    <ErrorLine>{error}</ErrorLine>
    {sent&&<p role="status" className="notice"><b>Prüfe dein Postfach.</b> Wenn diese Adresse bei uns hinterlegt ist, erhältst du einen Anmeldelink per E-Mail.</p>}
    {demoLink&&<a className="primary block" href={demoLink} referrerPolicy="no-referrer">Demo-Anmeldelink öffnen</a>}
    {c.localDemo&&<p className="hint">Lokale Demo-Adresse: <strong>demo@tuningfux.example</strong>. Es wird keine echte E-Mail verschickt.</p>}
  </div></section></div>;
}
function AccessCard({access,link=true,refreshAccess,demo}) {
  const [problem,setProblem]=useState('');
  const [loading,setLoading]=useState(false);
  async function refresh() {setProblem('');setLoading(true);try {await refreshAccess();}catch(e){setProblem(e.message);}finally{setLoading(false);}}
  const until=date(access.validUntil);
  const active=access.status==='active', pending=access.status==='pending';
  return <section className={'panel access'+(active||(!pending&&link)?' accent':'')}><div className="pad">
    <Kicker>Mein Zugang</Kicker>
    <span className={'badge '+(active?'badge-green':pending?'badge-amber':'badge-red')}>{STATUS[access.status]}</span>
    <h3 className="card-title">{pending?'Wir prüfen deine Rechnung':active?'Freigeschaltet. Jetzt konfigurieren':'Nächster Schritt: Paket wählen'}</h3>
    <p>{pending?'Sobald die Verwaltung bestätigt hat, kannst du dein Paket konfigurieren. Du bekommst den Link dann auch per E-Mail.':active?'Dein Zugang ist bestätigt und mit deinem Kundenkonto verknüpft.':'Du siehst die Demo mit Beispieldaten. Für die volle Datenbank buchst du ein Zugangspaket.'}</p>
    {until && <p className="until">Gültig bis {until}</p>}
    {pending&&!access.configurationUrl&&<span className="locked"><Lock/> Konfiguration gesperrt</span>}
    {access.configurationUrl&&<div className="configuration"><a className="primary block" href={access.configurationUrl} rel="noreferrer">Paket konfigurieren</a>
      {access.configuration?.emailStatus==='sent'&&<p className="hint">Den Konfigurationslink hast du auch per E-Mail bekommen.</p>}
      {demo&&<p className="hint">Das ist eine Vorschau des Links. Es wurde keine E-Mail verschickt.</p>}</div>}
    {pending&&<button className="secondary block refresh-access" onClick={refresh} disabled={loading}>{loading?'Status wird geladen …':'Status aktualisieren'}</button>}
    <ErrorLine>{problem}</ErrorLine>
    {link && !active && !pending && <a className="primary block" href="#zugang">Pakete ansehen</a>}
    {link && (active||pending) && <a className="secondary block" href="#zugang">Zugang ansehen</a>}
  </div></section>;
}

function Catalog({c,base}) {
  const [ids,setIds]=useState(['','','','','']);
  const [rows,setRows]=useState([[],[],[],[],[]]);
  const [detail,setDetail]=useState(null);
  const [stage,setStage]=useState(0);
  const [err,setErr]=useState('');
  const [retry,setRetry]=useState(0);
  const [loading,setLoading]=useState(true);
  const level=ids.indexOf('');
  const prior=level>0?ids[level-1]:null;
  useEffect(()=>{
    const ctrl=new AbortController(); setErr(''); setLoading(true);
    const task = level<0 ?
      api.getDetails({...c,vehicleBase:base},ids[4],ctrl.signal).then(result=>{if(!ctrl.signal.aborted){setDetail(result);setStage(0);}}) :
      api.getOptions({...c,vehicleBase:base},api.vehicleSections[level],prior,ctrl.signal).then(result=>{if(!ctrl.signal.aborted)setRows(old=>old.map((row,i)=>i===level?result:row));});
    task.catch(e=>{if(!ctrl.signal.aborted)setErr(e.message);}).finally(()=>{if(!ctrl.signal.aborted)setLoading(false);});
    return ()=>ctrl.abort();
  },[c,base,level,prior,ids[4],retry]);
  function change(index,value) {
    setDetail(null); setErr(''); setLoading(true);
    setRows(old=>old.map((r,i)=>i>index?[]:r)); setIds(old=>old.map((id,i)=>i<index?id:i===index?value:''));
  }
  return <>
    <section className="panel"><PanelTitle>Fahrzeug auswählen</PanelTitle><div className="selectors">
    {LABELS.map((label,i)=><label className="selector" key={label} htmlFor={'pick'+i}><span className="sel-label"><span className="number">{String(i+1).padStart(2,'0')}</span><b>{label}</b></span>
      <select id={'pick'+i} value={ids[i]} onChange={e=>change(i,e.target.value)} disabled={i>0&&!ids[i-1] || !rows[i].length}>
        <option value="">{label} auswählen</option>{rows[i].map(r=><option key={r.id} value={r.id}>{r.label}</option>)}
      </select></label>)}
      {loading&&<p className="hint" role="status">Fahrzeugdaten werden geladen …</p>}
      {!loading&&!err&&level>=0&&!rows[level].length&&<p className="hint">Für diese Auswahl sind keine Einträge verfügbar.</p>}
      <ErrorLine>{err}</ErrorLine>{err&&<button className="secondary" onClick={()=>setRetry(x=>x+1)}>Erneut versuchen</button>}
    </div></section>
    {detail && <section className="panel detail"><div className="detail-heading"><div><h2>{detail.title}</h2><p>{detail.description}</p></div>
      {detail.stages.length>0&&<label className="stage">Leistungsstufe<select value={stage} onChange={e=>setStage(Number(e.target.value))}>{detail.stages.map((s,i)=><option value={i} key={s.id}>{s.name}</option>)}</select></label>}</div>
      <div className="specs">{[['Leistung','PS','hp'],['Drehmoment','Nm','nm']].map(([label,unit,k])=>{const a=detail.original[k],b=detail.stages[stage]?.[k],d=a!=null&&b!=null?b-a:null;return <div className="spec" key={k}><div className="spec-head"><b>{label}</b>{d!==null&&<span className="badge badge-green">{d>=0?'+':''}{formatNumber.format(d)} {unit}</span>}</div>
      <div className="spec-vals"><div><span>Serie</span><strong>{a==null?'–':formatNumber.format(a)+' '+unit}</strong></div>
      {detail.stages[stage]&&<><i className="bar" aria-hidden="true"/><div><span>{detail.stages[stage].name}</span><strong className="hot">{b==null?'–':formatNumber.format(b)+' '+unit}</strong></div></>}</div></div>;})}
      {!detail.stages.length&&<p className="hint">Die API meldet keine Leistungsstufen für diesen Motor.</p>}</div>
    </section>}
  </>;
}

function Packages({c,session,access,refreshAccess,onChoosing}) {
  const [packages,setPackages]=useState(null);
  const [selected,setSelected]=useState(null);
  const [busy,setBusy]=useState(false);
  const [problem,setProblem]=useState('');
  const [loadProblem,setLoadProblem]=useState('');
  const [notice,setNotice]=useState('');
  const [receipt,setReceipt]=useState(null);
  const [historyVersion,setHistoryVersion]=useState(0);
  const idem=useRef(new Map());
  const inFlight=useRef(false);
  function load() {setLoadProblem('');api.getPackages(c).then(setPackages,e=>setLoadProblem(e.message));}
  useEffect(()=>{load();},[c]);
  useEffect(()=>{onChoosing?.(Boolean(selected));return ()=>onChoosing?.(false);},[selected]);
  async function submit() {
    if (!selected || !selected.bookable || inFlight.current || access.status==='pending') return;
    inFlight.current=true; setBusy(true); setProblem('');setNotice('');
    const p=selected;
    try {
      if(!idem.current.has(p.id)) idem.current.set(p.id,crypto.randomUUID());
      const result=api.normalizeBooking(await api.book(c,p,session,idem.current.get(p.id)));
      if(!['pending','active'].includes(result?.status)) throw new Error('Die API hat die Buchung nicht bestätigt.');
      setSelected(null);setReceipt(result);setHistoryVersion(v=>v+1);setNotice(session.demo?'Demo-Buchung bestätigt. Es wurde keine echte Buchung ausgelöst.':'Buchung bestätigt.');
      try{await refreshAccess();}catch{setProblem('Der Zugangsstatus konnte nicht aktualisiert werden. Bitte lade die Seite neu.');}
    } catch(e) {setProblem(e.message); if(e.status===409){setHistoryVersion(v=>v+1);try{await refreshAccess();}catch{}}} finally {inFlight.current=false;setBusy(false);}
  }
    return <div>{selected ? <section className="checkout" aria-label="Buchungsanfrage prüfen">
    <div className="panel"><div className="pad"><Kicker>Deine Auswahl</Kicker><h2 className="card-title big">{selected.title}</h2>
      <dl className="lines">{selected.durationLabel&&<div><dt>Laufzeit</dt><dd>{selected.durationLabel}</dd></div>}
        {selected.features.length>0&&<div><dt>Leistungen</dt><dd>{selected.features.join(', ')}</dd></div>}
        <div><dt>Preis</dt><dd className="price">{selected.priceLabel}</dd></div><div><dt>Zahlart</dt><dd>Auf Rechnung</dd></div></dl></div></div>
    <div className="checkout-side"><div className="panel"><div className="pad"><h3 className="card-title">Rechnungsdaten</h3>
      {session.billing?<address>{session.billing.recipient}{session.billing.lines.map((line,i)=><React.Fragment key={i}><br/>{line}</React.Fragment>)}</address>:<p>Abgerechnet wird an die in der Verwaltung hinterlegte Rechnungsadresse.</p>}
      <p className="hint">Aus deinem Kundenkonto.</p></div></div>
    <div className="panel accent"><div className="pad"><p>{session.demo?'Demo: Das Portal stellt eine Musterrechnung bereit. Es wird keine E-Mail verschickt.':'Du erhältst die Rechnung per E-Mail und kannst sie hier als PDF herunterladen.'}</p>
      <ErrorLine>{problem}</ErrorLine>
      <button className="primary block" onClick={submit} disabled={busy||access.status==='pending'}>{busy?'Wird übermittelt …':'Auf Rechnung buchen'}</button>
      <button className="secondary block" onClick={()=>setSelected(null)} disabled={busy}>Anderes Paket wählen</button></div></div></div>
  </section> : <><section className="panel"><PanelTitle>Zugangspakete</PanelTitle><div className="pad">
    <p className="context">Für {session.displayName}</p>
    {!packages&&!loadProblem&&<p role="status">Pakete werden geladen …</p>}
    <ErrorLine>{loadProblem}</ErrorLine>{loadProblem&&<button className="secondary" onClick={load}>Erneut versuchen</button>}
    {packages?.length===0&&<p>Deine Verwaltung bietet derzeit keine Pakete an.</p>}
    {receipt&&<div className="receipt"><h3 role="status"><Tick/> {notice}</h3><InvoiceActions booking={receipt} demo={session.demo}/></div>}
    <ErrorLine>{problem}</ErrorLine>
    <div className="packages">{packages?.map(p=><article className="package" key={p.id}>
      <h3>{p.title}</h3>{p.description&&<p>{p.description}</p>}
      <strong className="price">{p.priceLabel}</strong>{p.durationLabel&&<p className="dur">{p.durationLabel}</p>}
      {p.features.length>0&&<ul>{p.features.map((f,i)=><li key={i}><Tick/>{f}</li>)}</ul>}
      <button className="secondary block" type="button" disabled={!p.bookable||!session.csrfToken||access.status==='pending'||Boolean(notice)||busy} onClick={()=>{setSelected(p);setProblem('');}}>Paket auswählen</button>
    </article>)}</div>
  </div></section><BookingHistory c={c} demo={session.demo} version={historyVersion+':'+access.status+':'+access.invoiceApproval}/></>}</div>;
}
function InvoiceActions({booking,demo}) {
  const invoice=booking.invoice;
  const delivery={sent:'Die Verwaltung hat die Rechnung per E-Mail verschickt.',queued:'Der E-Mail-Versand ist vorgemerkt.',failed:'Der E-Mail-Versand ist fehlgeschlagen. Du kannst die Rechnung hier herunterladen, sobald sie bereitsteht.',simulated:'Demo: Es wurde keine E-Mail verschickt.'};
  return <div className="invoice">
    {invoice?.number&&<span className="invoice-no">Rechnung {invoice.number}</span>}
    {invoice?.pdfUrl ? <a className="primary" href={invoice.pdfUrl} download>Rechnung als PDF herunterladen</a>
    : <p className="hint">Der PDF-Download ist noch nicht verfügbar.</p>}
    {invoice?.emailStatus&&(invoice.emailStatus!=='simulated'||demo)&&<p className="hint">{delivery[invoice.emailStatus]}</p>}
  </div>;
}

function BookingHistory({c,demo,version}) {
  const [items,setItems]=useState(null);
  const [problem,setProblem]=useState('');
  const [attempt,setAttempt]=useState(0);
  useEffect(()=>{
    const controller=new AbortController();
    setProblem('');
    api.getBookings(c,controller.signal).then(result=>{
      if(!controller.signal.aborted)setItems(result);
    },e=>{if(!controller.signal.aborted)setProblem(e.message);});
    return ()=>controller.abort();
  },[c,version,attempt]);
  return <section className="panel history" aria-label="Buchungsverlauf"><PanelTitle>Buchungsverlauf</PanelTitle><div className="pad">
    {!items&&!problem&&<p role="status">Buchungen werden geladen …</p>}
    {problem&&<><ErrorLine>{problem}</ErrorLine><button className="secondary" onClick={()=>setAttempt(a=>a+1)}>Verlauf aktualisieren</button></>}
    {items?.length===0&&!problem&&<p className="hint">Du hast noch keine Buchungen.</p>}
    {items?.map((b,index)=><article className="history-item" key={b.id??index}>
      <div><h3>{b.packageTitle||'Datenbankzugang'}</h3><p className="hint">{[date(b.createdAt),b.durationLabel,b.priceLabel].filter(Boolean).join(' · ')}</p>
      {b.paymentStatus&&<span className={'badge '+(b.paymentStatus==='paid'?'badge-green':b.paymentStatus==='cancelled'?'badge-red':'badge-amber')}>{{unpaid:'Rechnung offen',paid:'Bezahlt',cancelled:'Storniert'}[b.paymentStatus]}</span>}</div>
      <InvoiceActions booking={b} demo={demo}/>
    </article>)}
  </div></section>;
}
createRoot(document.getElementById('root')).render(<App/>);
