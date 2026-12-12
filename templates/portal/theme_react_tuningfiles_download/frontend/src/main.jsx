import React, {useEffect,useRef,useState} from 'react';
import {createRoot} from 'react-dom/client';
import {api} from './portal.js';
import './style.css';
import InfoPage from './info.jsx';

const STATUS = {inactive:'Nicht freigeschaltet',pending:'Wartet auf Freigabe',active:'Aktiv',expired:'Abgelaufen',revoked:'Gesperrt'};
const LABELS = ['Fahrzeugtyp','Hersteller','Baureihe','Modell','Motor'];
const formatNumber = new Intl.NumberFormat('de-DE',{maximumFractionDigits:1});
function BackToTop(){
  const [show,setShow]=useState(false);
  useEffect(()=>{const on=()=>setShow(scrollY>innerHeight*.6);on();addEventListener('scroll',on,{passive:true});return()=>removeEventListener('scroll',on);},[]);
  return <button type="button" className={'to-top'+(show?' on':'')} aria-label="Nach oben" tabIndex={show?0:-1}
    onClick={()=>scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}>
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
  </button>;
}
function pageFromHash() {
  const h=location.hash;
  if(h==='#buchungen'||h==='#zugang')return 'bookings';
  if(h==='#buchen'||h.startsWith('#buchen/'))return 'book';
  if(h.startsWith('#widget'))return 'widget';
  if(h==='#datenbank')return 'vehicles';
  return 'info';
}
function groupFromHash() { const m=/^#buchen\/(\d+)$/.exec(location.hash); return m?Number(m[1]):null; }
function widgetFromHash() { const m=/^#widget\/(\d+)$/.exec(location.hash); return m?Number(m[1]):null; }
const HERO={info:['Info',''],vehicles:['Chiptuning-Datenbank','Fahrzeuge, Motoren und Leistungsstufen auf einen Blick.'],
  bookings:['Meine Buchungen','Alle deine Pakete mit Laufzeit, Status und Rechnung.'],
  book:['Paket buchen','Wähle ein Paket und buche auf Rechnung. Du kannst beliebig viele Pakete buchen.'],
  widget:['Website-Widget','Fahrzeugdatenbank mit Anfrageformular für deine Website. Gestalte das Widget und kopiere den Einbettungscode.']};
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
  const [page,setPage] = useState(pageFromHash());
  const [hash,setHash] = useState(location.hash);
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
    const sync = () => {setPage(pageFromHash());setHash(location.hash);window.scrollTo(0,0);};
    window.addEventListener('hashchange',sync); return ()=>window.removeEventListener('hashchange',sync);
  },[]);
  const demo = c?.localDemo === true;
  const full = access?.status === 'active' && access?.invoiceApproval === 'confirmed';
  const step = access?.status === 'pending' ? 3 : choosing ? 2 : page === 'book' ? 1 : 0;
  const [version,setVersion]=useState(0);
  async function refreshAccess(){setAccess(await api.getAccess(c));setVersion(v=>v+1);}
  return <>
    <header className="header"><div className="header-inner">
      <a className="brand" href="#datenbank" aria-label="TuningFiles Kundenportal"><Logo/></a>
      {session&&<nav aria-label="Portal"><a href="#info" aria-current={page==='info'?'page':undefined}>Info</a><a href="#datenbank" aria-current={page==='vehicles'?'page':undefined}>Fahrzeugdatenbank</a><a href="#buchungen" aria-current={page==='bookings'?'page':undefined}>Meine Buchungen</a><a href="#buchen" aria-current={page==='book'?'page':undefined}>Buchen</a>{full&&<a href="#widget" aria-current={page==='widget'?'page':undefined}>Widget</a>}</nav>}
      {!session && <span className="brand-tag">Kundenportal</span>}
      {session && <span className="account" title={session.displayName}>{session.displayName.trim().split(/\s+/).slice(0,2).map(s=>s[0]).join('').toUpperCase()}</span>}
    </div></header>
    <main>
      {session && ready && access && !full && page!=='info' && <Stepper current={step}/>}
      {!(session&&page==='info')&&<section className="hero"><div className={"hero-content"+(session&&page==='book'&&groupFromHash()!=null?' with-back':'')}>
        {session && (demo || (page==='vehicles'&&!full)) && <span className="badge badge-solid">Demo · Beispieldaten</span>}
        {session&&page==='book'&&groupFromHash()!=null&&<a className="secondary back-btn" href="#buchen"><Icon name="back"/> Alle Pakete</a>}<div className="hero-copy"><h1>{session?HERO[page][0]:HERO.vehicles[0]}</h1><p>{session?HERO[page][1]:'Melde dich mit deinem bestehenden TuningFiles-Kundenkonto an.'}</p></div>
      </div></section>}
      {!ready && <p className="message" role="status">Portal wird geladen …</p>}
      {ready&&c&&loginNeeded&&<EmailEntry c={c}/>}
      {ready && problem && !loginNeeded && <section className="panel"><PanelTitle>Portal nicht verfügbar</PanelTitle><div className="pad">
        <ErrorLine>{problem}</ErrorLine><button className="secondary" onClick={refresh}>Erneut versuchen</button>
      </div></section>}
      {ready && access && session && page==='widget' && (full ? <WidgetPage key={hash} c={c} session={session} onSession={setSession} initial={widgetFromHash()}/> :
        <section className="panel"><div className="pad"><p>Das Widget steht nach der Freigabe deines Pakets bereit.</p><a className="primary" href="#buchungen">Meine Buchungen</a></div></section>)}
      {ready && access && session && page==='info' && <InfoPage full={full}/>}
      {ready && access && session && page==='vehicles' && <div className="vdb-full"><Catalog key={full?'full':'demo'} c={c} base={full?c.vehicleBase:c.demoVehicleBase}/></div>}
      {ready && access && session && page==='bookings' && <div className="layout"><div><BookingOverview c={c} demo={demo} version={version}/></div>
        <aside><SummaryCard c={c} version={version} bookLink/></aside></div>}
      {ready && access && session && page==='book' && <div className="book-full"><Packages key={hash} c={c} session={{...session,demo}} access={access} refreshAccess={refreshAccess} onChoosing={setChoosing} groupId={groupFromHash()}/></div>}
      <BackToTop/>
      <footer><span><b>TuningFiles</b> <i>·</i> Kundenportal</span><span>{demo ? 'Fahrzeugdatenbank · DEMO' : 'Fahrzeugdatenbank'}</span></footer>
    </main>
  </>;
}

function EmailEntry({c}) {
  const [mode,setMode]=useState('link');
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
    <ol className="intro-steps">{[['Anmelden','Per Link oder mit deinem Passwort. Keine neue Registrierung.'],['Ausprobieren','Fahrzeug wählen, Serie und Stage vergleichen.'],['Paket buchen','Auf Rechnung. Freischaltung nach Bestätigung.']].map(([t,d],i)=><li key={t}><span>0{i+1}</span><div><b>{t}</b><p>{d}</p></div></li>)}</ol></div>
  <section className="panel login accent"><div className="pad">
    <Kicker>Anmeldung</Kicker>
    <div className="tabs" role="tablist"><button type="button" role="tab" aria-selected={mode==='link'} onClick={()=>setMode('link')}>Anmeldelink</button><button type="button" role="tab" aria-selected={mode==='password'} onClick={()=>setMode('password')}>Passwort</button></div>
    {mode==='password'?<PasswordLogin c={c}/>:<><h2 className="card-title">Mit E-Mail anmelden</h2>
    <p>Gib die E-Mail-Adresse ein, die bei TuningFiles hinterlegt ist.</p>
    <form onSubmit={send}><label htmlFor="login-email">E-Mail-Adresse</label>
      <input id="login-email" type="email" autoComplete="email" maxLength={254} required value={email} onChange={e=>{setEmail(e.target.value);setSent(false);setDemoLink(null);}} placeholder="name@firma.de" disabled={busy}/>
      <button className={sent?'secondary block':'primary block'} type="submit" disabled={busy}>{busy?'Wird angefordert …':sent?'Neuen Link anfordern':'Anmeldelink anfordern'}</button>
    </form>
    <ErrorLine>{error}</ErrorLine>
    {sent&&<p role="status" className="notice"><b>Prüfe dein Postfach.</b> Wenn diese Adresse bei uns hinterlegt ist, erhältst du einen Anmeldelink per E-Mail.</p>}
    {demoLink&&<a className="primary block" href={demoLink} referrerPolicy="no-referrer">Demo-Anmeldelink öffnen</a>}
    {c.localDemo&&<p className="hint">Lokale Demo-Adresse: <strong>demo@tuningfux.example</strong>. Es wird keine echte E-Mail verschickt.</p>}</>}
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
    {access.configurationUrl&&<div className="configuration"><a className="primary block" href={access.configurationUrl} rel="noreferrer">Widget konfigurieren</a>
      {access.configuration?.emailStatus==='sent'&&<p className="hint">Den Konfigurationslink hast du auch per E-Mail bekommen.</p>}
      {demo&&<p className="hint">Das ist eine Vorschau des Links. Es wurde keine E-Mail verschickt.</p>}</div>}
    {pending&&<button className="secondary block refresh-access" onClick={refresh} disabled={loading}>{loading?'Status wird geladen …':'Status aktualisieren'}</button>}
    <ErrorLine>{problem}</ErrorLine>
    {link && !active && !pending && <a className="primary block" href="#zugang">Pakete ansehen</a>}
    {link && (active||pending) && <a className="secondary block" href="#zugang">Zugang ansehen</a>}
  </div></section>;
}

function PasswordLogin({c}) {
  const [email,setEmail]=useState('');
  const [password,setPassword]=useState('');
  const [busy,setBusy]=useState(false);
  const [error,setError]=useState('');
  async function submit(e) {
    e.preventDefault(); if(busy)return;
    setBusy(true);setError('');
    try {await api.passwordLogin(c,email,password);location.reload();}
    catch(err){setError(err.message);setBusy(false);}
  }
  return <><h2 className="card-title">Mit Passwort anmelden</h2>
    <p>Das Passwort vergibst du nach der ersten Anmeldung per Link unter „Widget“.</p>
    <form onSubmit={submit}>
      <label htmlFor="pw-email">E-Mail-Adresse</label>
      <input id="pw-email" type="email" autoComplete="username" maxLength={254} required value={email} onChange={e=>setEmail(e.target.value)} placeholder="name@firma.de" disabled={busy}/>
      <label htmlFor="pw-password">Passwort</label>
      <input id="pw-password" type="password" autoComplete="current-password" required value={password} onChange={e=>setPassword(e.target.value)} disabled={busy}/>
      <button className="primary block" type="submit" disabled={busy}>{busy?'Wird geprüft …':'Anmelden'}</button>
    </form>
    <ErrorLine>{error}</ErrorLine></>;
}

function PasswordForm({c,session,onDone,change=false}) {
  const [pw,setPw]=useState('');
  const [pw2,setPw2]=useState('');
  const [busy,setBusy]=useState(false);
  const [error,setError]=useState('');
  const [done,setDone]=useState(false);
  async function submit(e) {
    e.preventDefault(); if(busy)return;
    setError('');setDone(false);
    if(pw.length<10)return setError('Das Passwort muss mindestens 10 Zeichen lang sein.');
    if(pw!==pw2)return setError('Die beiden Passwörter stimmen nicht überein.');
    setBusy(true);
    try {await api.setPassword(c,session,pw);setPw('');setPw2('');setDone(true);onDone?.();}
    catch(err){setError(err.message);}finally{setBusy(false);}
  }
  return <form className="wform" onSubmit={submit}>
    <Field label={change?'Neues Passwort':'Passwort'} hint="Mindestens 10 Zeichen."><input type="password" autoComplete="new-password" value={pw} onChange={e=>setPw(e.target.value)} disabled={busy} required/></Field>
    <Field label="Passwort wiederholen"><input type="password" autoComplete="new-password" value={pw2} onChange={e=>setPw2(e.target.value)} disabled={busy} required/></Field>
    <ErrorLine>{error}</ErrorLine>
    {done&&change&&<p className="notice" role="status">Passwort geändert.</p>}
    <button className={change?'secondary block':'primary block'} type="submit" disabled={busy}>{busy?'Wird gespeichert …':change?'Passwort ändern':'Passwort speichern'}</button>
  </form>;
}

const Field = ({label,hint,error,children,wide}) => <label className={'field'+(wide?' wide':'')+(error?' invalid':'')}><span className="field-label">{label}</span>{children}{hint&&!error&&<span className="field-hint">{hint}</span>}{error&&<span className="field-error">{error}</span>}</label>;
const Check = ({label,checked,onChange,hint}) => <label className="check"><input type="checkbox" checked={Boolean(checked)} onChange={e=>onChange(e.target.checked)}/><span><b>{label}</b>{hint&&<small>{hint}</small>}</span></label>;

function Snippet({title,code}) {
  const [copied,setCopied]=useState(false);
  async function copy(){try{await navigator.clipboard.writeText(code);setCopied(true);setTimeout(()=>setCopied(false),2000);}catch{}}
  return <div className="snippet"><div className="snippet-head"><b>{title}</b><button type="button" className="link-btn" onClick={copy}>{copied?'Kopiert':'Kopieren'}</button></div><pre><code>{code}</code></pre></div>;
}

const COLORS=[['primaryColor','Primärfarbe'],['backgroundColor','Hintergrund'],['textColor','Text'],['selectBackgroundColor','Auswahlfeld'],['selectOpenBackgroundColor','Auswahlfeld offen / Hover']];
const FORM_FIELDS=[['showPhone','Telefon anzeigen'],['phoneRequired','Telefon ist Pflichtfeld'],['showEmail','E-Mail anzeigen'],['emailRequired','E-Mail ist Pflichtfeld'],['showLicensePlate','Kennzeichen anzeigen'],['showFinVin','FIN/VIN anzeigen'],['showMileage','Kilometerstand anzeigen']];

function WidgetPage({c,session,onSession,initial=null}) {
  const [widgets,setWidgets]=useState(null);
  const [selected,setSelected]=useState(null);
  const [data,setData]=useState(null);
  const [values,setValues]=useState(null);
  const [errors,setErrors]=useState({});
  const [problem,setProblem]=useState('');
  const [needsPassword,setNeedsPassword]=useState(!session.hasPassword);
  const [busy,setBusy]=useState(false);
  const [saved,setSaved]=useState(false);
  const [dirty,setDirty]=useState(false);
  function fail(e){if(e.passwordRequired)setNeedsPassword(true);else setProblem(e.message);}
  function loadList() {
    setProblem('');
    api.getWidgets(c).then(list=>{setWidgets(list);setNeedsPassword(false);setSelected(cur=>list.some(w=>w.id===cur)?cur:list.some(w=>w.id===initial)?initial:list[0]?.id??null);},fail);
  }
  function load() {
    if(!selected)return;
    setProblem('');setValues(null);setErrors({});setSaved(false);
    api.getWidget(c,selected).then(d=>{setData(d);setValues(d.values);setDirty(false);syncTile(d);},fail);
  }
  useEffect(()=>{if(!needsPassword)loadList();},[needsPassword]);
  useEffect(()=>{load();},[selected]);
  function syncTile(d){setWidgets(ws=>ws?.map(w=>w.id===d.id?{...w,title:String(d.values.title??''),active:d.values.active===true}:w));}
  function choose(id){if(id===selected)return;if(dirty&&!confirm('Ungespeicherte Änderungen verwerfen?'))return;setSelected(id);}
  function set(key,value){setValues(v=>({...v,[key]:value}));setErrors(x=>({...x,[key]:undefined}));setSaved(false);setDirty(true);}
  async function save(e) {
    e.preventDefault(); if(busy)return;
    setBusy(true);setProblem('');setSaved(false);
    try {const d=await api.saveWidget(c,session,selected,values);setData(d);setValues(d.values);setErrors({});setSaved(true);setDirty(false);syncTile(d);}
    catch(err){setProblem(err.message);setErrors(err.fields||{});}finally{setBusy(false);}
  }
  if(needsPassword) return <div className="layout"><section className="panel accent"><div className="pad">
    <Kicker>Schritt 1</Kicker><h2 className="card-title">Passwort vergeben</h2>
    <p>Für die Widget-Konfiguration vergibst du einmalig ein Passwort. Damit meldest du dich künftig auch ohne Link an, hier und im Widget-Bereich auf portal.dct-files.de.</p>
    <PasswordForm c={c} session={session} onDone={()=>{onSession({...session,hasPassword:true});setNeedsPassword(false);}}/>
  </div></section><aside/></div>;
  const picker=widgets&&widgets.length>1&&<section className="panel"><PanelTitle>Deine Widgets</PanelTitle><div className="pad"><p className="hint">Für jede Buchung gibt es ein eigenes Widget.</p>
    <div className="wpicker" role="tablist">{widgets.map((w,i)=><button key={w.id} type="button" role="tab" aria-selected={w.id===selected} onClick={()=>choose(w.id)}>
      <span className="wp-name">{w.packageTitle||'Widget '+(i+1)}</span><span className="wp-sub">{w.title||'Ohne Titel'}{w.validUntil?' · bis '+date(w.validUntil):''}</span>
      <span className={'badge '+(w.active?'badge-green':'badge-red')}>{w.active?'Aktiv':'Aus'}</span></button>)}</div></div></section>;
  if(!values) return <>{picker}<section className="panel"><div className="pad">{problem?<><ErrorLine>{problem}</ErrorLine><button className="secondary" onClick={widgets?load:loadList}>Erneut versuchen</button></>:widgets&&!widgets.length?<p>Es gibt noch kein Widget.</p>:<p role="status">Widget wird geladen …</p>}</div></section></>;
  const v=values, err=errors;
  const text=(k,label,props={})=><Field label={label} error={err[k]} {...props}><input type={props.type||'text'} value={v[k]??''} onChange={e=>set(k,e.target.value)} maxLength={props.max||255} placeholder={props.placeholder}/></Field>;
  const area=(k,label,props={})=><Field label={label} error={err[k]} wide hint={props.hint}><textarea rows={props.rows||4} value={v[k]??''} onChange={e=>set(k,e.target.value)} className={props.mono?'mono':''} placeholder={props.placeholder}/></Field>;
  return <>{picker}<div className="layout">
    <form className="widget-form" onSubmit={save}>
      <section className="panel"><PanelTitle>Allgemein</PanelTitle><div className="pad">
        <Check label="Widget aktiv" hint="Nur aktive Widgets werden auf deiner Website angezeigt." checked={v.active} onChange={x=>set('active',x)}/>
        <div className="wgrid">{text('title','Titel')}{text('subtitle','Untertitel')}{text('buttonText','Button-Text',{max:100})}</div>
      </div></section>
      <section className="panel"><PanelTitle>Anfragen</PanelTitle><div className="pad">
        <fieldset className="radios"><legend className="field-label">Anfragen gehen an</legend>
          {data.choices.recipientEmailMode.map(o=><label key={o.value} className="radio"><input type="radio" name="recipient" checked={v.recipientEmailMode===o.value} onChange={()=>set('recipientEmailMode',o.value)}/><span>{o.value==='customer'?<>{o.label} <small>({data.customerEmail})</small></>:o.label}</span></label>)}
        </fieldset>
        {v.recipientEmailMode==='custom'&&<div className="wgrid">{text('customRecipientEmail','Empfänger-E-Mail',{type:'email'})}</div>}
        <div className="wgrid">{text('successTitle','Titel nach dem Absenden')}{text('redirectAfterSubmit','Weiterleitung nach dem Absenden',{type:'url',max:500,placeholder:'https://'})}</div>
        {area('successMessage','Nachricht nach dem Absenden',{rows:3})}
      </div></section>
      <section className="panel"><PanelTitle>Design</PanelTitle><div className="pad">
        <div className="wgrid">
          <Field label="Layout" error={err.templateVariant}><select value={v.templateVariant} onChange={e=>set('templateVariant',e.target.value)}>{data.choices.templateVariant.map(o=><option key={o.value} value={o.value}>{o.label}</option>)}</select></Field>
          <Field label="Höhe im iFrame (Pixel)" error={err.iframeHeight}><input type="number" min={320} max={4000} step={10} value={v.iframeHeight} onChange={e=>set('iframeHeight',e.target.value===''?'':Number(e.target.value))}/></Field>
        </div>
        <div className="colors">{COLORS.map(([k,label])=><Field key={k} label={label} error={err[k]}><span className="color"><input type="color" value={/^#[0-9a-f]{6}$/i.test(v[k])?v[k]:'#000000'} onChange={e=>set(k,e.target.value)} aria-label={label+' wählen'}/><input type="text" value={v[k]} onChange={e=>set(k,e.target.value)} maxLength={7}/></span></Field>)}</div>
        <fieldset className="radios"><legend className="field-label">Farbe der Fahrzeugtyp-Icons</legend>
          {data.choices.typeIconColor.map(o=><label key={o.value} className="radio"><input type="radio" name="icon" checked={v.typeIconColor===o.value} onChange={()=>set('typeIconColor',o.value)}/><span>{o.label}</span></label>)}
        </fieldset>
        <Check label="Leistungsdiagramm anzeigen" checked={v.showPerformanceChart} onChange={x=>set('showPerformanceChart',x)}/>
        {area('customCss','Eigenes CSS',{rows:5,mono:true,hint:'Optional. Wird zusätzlich im Widget geladen.'})}
      </div></section>
      <section className="panel"><PanelTitle>Formularfelder</PanelTitle><div className="pad"><div className="checks">
        {FORM_FIELDS.map(([k,label])=><Check key={k} label={label} checked={v[k]} onChange={x=>set(k,x)}/>)}
      </div></div></section>
      <section className="panel"><PanelTitle>Datenschutz und Sicherheit</PanelTitle><div className="pad">
        <Check label="Datenschutz-Checkbox ist Pflicht" checked={v.privacyRequired} onChange={x=>set('privacyRequired',x)}/>
        <div className="wgrid">{text('privacyUrl','Link zur Datenschutzerklärung',{type:'url',max:500,placeholder:'https://'})}</div>
        {area('privacyTextHtml','Text an der Datenschutz-Checkbox',{rows:3,hint:'Optional, HTML erlaubt.'})}
        <div className="wgrid"><Field label="Domain deiner Website *" error={err.allowedDomains} hint="Pflicht. Genau eine Domain, z. B. meine-website.de. Die Variante mit www. ist automatisch erlaubt."><input type="text" required value={v.allowedDomains??''} onChange={e=>set('allowedDomains',e.target.value)} maxLength={253} placeholder="meine-website.de" inputMode="url" autoComplete="off"/></Field></div>
        <Check label="Tracking-Events senden" checked={v.sendTrackingEvents} onChange={x=>set('sendTrackingEvents',x)}/>
      </div></section>
      <div className="savebar">
        <div role="status">{problem?<ErrorLine>{problem}</ErrorLine>:saved?<span className="ok"><Tick/> Gespeichert. Das Widget auf deiner Website ist aktualisiert.</span>:dirty?<span className="hint">Ungespeicherte Änderungen</span>:null}</div>
        <button className="primary" type="submit" disabled={busy||!dirty}>{busy?'Wird gespeichert …':'Änderungen speichern'}</button>
      </div>
    </form>
    <aside>
      <section className="panel accent"><div className="pad">
        <Kicker>Einbinden</Kicker><h3 className="card-title">Widget auf deine Website</h3>
        <span className={'badge '+(data.values.active?'badge-green':'badge-red')}>{data.values.active?'Aktiv':'Deaktiviert'}</span>
        <p>Füge einen der beiden Codes dort in deine Website ein, wo das Widget erscheinen soll.</p>
        <Snippet title="JavaScript (empfohlen)" code={data.javascriptSnippet}/>
        <Snippet title="iFrame" code={data.iframeSnippet}/>
        <a className="secondary block" href={data.previewUrl} target="_blank" rel="noopener noreferrer">Vorschau öffnen</a>
      </div></section>
      <section className="panel"><div className="pad">
        <Kicker>Konto</Kicker><h3 className="card-title">Passwort ändern</h3>
        <PasswordForm c={c} session={session} change/>
      </div></section>
    </aside>
  </div></>;
}

const money=v=>new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR'}).format(v);
const ICONS={
  package:<><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5M12 13v8"/></>,
  chip:<><rect x="6" y="6" width="12" height="12" rx="1"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/><rect x="9.5" y="9.5" width="5" height="5"/></>,
  calendar:<><rect x="3" y="5" width="18" height="16" rx="1"/><path d="M3 10h18M8 3v4M16 3v4"/></>,
  tool:<path d="M14.7 6.3a4 4 0 0 0-5.4 5.2L3 17.8V21h3.2l6.3-6.3a4 4 0 0 0 5.2-5.4l-2.6 2.6-2.4-.6-.6-2.4 2.6-2.6Z"/>,
  sum:<><circle cx="12" cy="12" r="9"/><path d="M15 9.2A3.5 3.5 0 1 0 15 14.8M7.5 11h6M7.5 13h6"/></>,
  info:<><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/></>,
  check:<path d="M5 12l5 5L20 7"/>,
  back:<path d="M19 12H5M11 6l-6 6 6 6"/>,
  arrow:<path d="M5 12h14M13 6l6 6-6 6"/>,
  star:<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>,
  filter:<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0M16 4v4M10 10v4M18 16v4"/>,
  shield:<><path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></>,
};
const Icon=({name,className='ico'})=><svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{ICONS[name]}</svg>;
const featureIcon=f=>/^Einrichtung/.test(f)?'tool':/jährlich/.test(f)?'calendar':/^Gesamt/.test(f)?'sum':'check';
function effectiveMonthly(p) { const m=/Gesamt ([\d.]+,\d\d)/.exec(p.features.join(' ')); const total=m?Number(m[1].replace(/\./g,'').replace(',','.')):null; return total&&p.months?total/p.months:p.monthly; }

function PlanFinder({groups,onPick,disabled}) {
  const [terms,term,setTerm]=useTerms(groups);
  const [need,setNeed]=useState(()=>new Set());
  const cols=groups.map(g=>{const p=g.tiers.find(t=>t.months===term)??null;
    const feats=new Set([...g.software.map(x=>'sw:'+x.name),...g.blocks.filter(b=>b.type==='li').map(b=>'li:'+b.text)]);
    const total=p?(p.total??(p.monthly??0)*(p.months||1)+(p.setup||0)):null;
    return {g,p,feats,total,eff:p?total/(p.months||1):Infinity};});
  const rows=[
    {title:'Enthaltene Software',items:[...new Set(groups.flatMap(g=>g.software.map(x=>x.name)))].map(n=>({key:'sw:'+n,label:n}))},
    {title:'Leistungen',items:[...new Set(groups.flatMap(g=>g.blocks.filter(b=>b.type==='li').map(b=>b.text)))].map(t=>({key:'li:'+t,label:t}))},
  ].filter(r=>r.items.length>0);
  const fits=cols.filter(c=>c.p&&[...need].every(k=>c.feats.has(k)));
  const best=fits.length?fits.reduce((a,b)=>b.eff<a.eff?b:a):null;
  const toggle=k=>setNeed(prev=>{const n=new Set(prev);n.has(k)?n.delete(k):n.add(k);return n;});
  const pick=c=>onPick(c.p);
  const cls=c=>'pf-col'+(c===best?' best':'');
  return <div className="pricing">
    <TermSwitch terms={terms} value={term} onChange={setTerm} deals={Object.fromEntries(terms.map(m=>[m,groups.some(g=>g.tiers.some(t=>t.months===m&&t.discount))?(groups.flatMap(g=>g.tiers).find(t=>t.months===m&&t.discount)?.discount.type==='months'?'Gratis-Monate':'Rabatt'):null]))}/>
    <div className="pf">
      <div className="pf-summary"><span className="pf-sum-icon"><Icon name="filter"/></span>
        <div>{best?<><b>{need.size?`${best.g.title} erfüllt alle ${need.size} Anforderungen`:`Unsere Empfehlung: ${best.g.title}`} · {money(best.p.monthlyAfterDiscount??best.p.monthly??0)} / Monat</b><span>{need.size?'Der günstigste Preis für deine Auswahl.':'Wähle unten aus, was du brauchst. Wir finden das passende Paket.'}</span></>
          :<><b>Kein Paket erfüllt alle {need.size} Anforderungen</b><span>Entferne einen Haken oder wähle eine andere Laufzeit.</span></>}</div>
        {need.size>0&&<button type="button" className="pf-clear" onClick={()=>setNeed(new Set())}>Zurücksetzen</button>}</div>
      <div className="pf-scroll"><table className="pf-table" style={{'--cols':cols.length}}>
        <thead><tr><th className="pf-need"><b>Ich brauche</b><small>{need.size} ausgewählt</small></th>
          {cols.map(c=><th key={c.g.id} className={cls(c)}>
            {c===best&&<span className="pf-flag">Beste Wahl</span>}
            {c.p?.discount&&<span className="pf-deal">{c.p.discount.label}</span>}
            <span className="pf-name">{c.g.title}</span>
            {c.p?<span className="pf-price">{c.p.discount?.type==='percent'&&<s>{money(c.p.monthly)}</s>}<strong>{money(c.p.monthlyAfterDiscount??c.p.monthly??0)}</strong><small>/ Monat</small></span>:<span className="pf-na">nicht mit {term} Monaten</span>}
          </th>)}</tr></thead>
        <tbody>
          {rows.map(r=><React.Fragment key={r.title}>
            <tr className="pf-sec"><td colSpan={cols.length+1}>{r.title}</td></tr>
            {r.items.map(it=><tr key={it.key} className={need.has(it.key)?'on':''}>
              <td className="pf-need"><label><input type="checkbox" checked={need.has(it.key)} onChange={()=>toggle(it.key)}/><span>{it.label}</span></label></td>
              {cols.map(c=><td key={c.g.id} className={cls(c)}>{c.feats.has(it.key)?<span className="pf-yes"><Icon name="check"/></span>:<span className="pf-no">×</span>}</td>)}
            </tr>)}
          </React.Fragment>)}
          <tr className="pf-sec"><td colSpan={cols.length+1}>Kosten · {term} Monate</td></tr>
          <tr><td className="pf-need pf-label">Einrichtung einmalig</td>{cols.map(c=><td key={c.g.id} className={cls(c)}>{c.p?money(c.p.setup||0):'–'}</td>)}</tr>
          <tr><td className="pf-need pf-label">Gesamt</td>{cols.map(c=>{const full=c.p?(c.p.monthly??0)*(c.p.months||1)+(c.p.setup||0):0;return <td key={c.g.id} className={cls(c)}>{c.p?<>{c.p.discount&&full>c.total&&<s className="was-inline">{money(full)}</s>}<b>{money(c.total)}</b></>:'–'}</td>;})}</tr>
        </tbody>
        <tfoot><tr><td className="pf-need pf-label">Dein nächster Schritt</td>
          {cols.map(c=><td key={c.g.id} className={cls(c)}>
            <button type="button" className={(c===best?'primary':'secondary')+' block'} disabled={disabled||!c.p||!c.p.bookable} onClick={()=>pick(c)}>Buchen</button>
            <a className="pcard-link" href={'#buchen/'+c.g.id}>Details</a></td>)}</tr></tfoot>
      </table></div>
    </div>
    <p className="hint trust"><Icon name="shield"/> Jährliche Zahlung auf Rechnung. Preise netto zzgl. MwSt.</p>
  </div>;
}
function CategoryTabs({groups,children}) {
  const cats=[...new Map(groups.filter(g=>g.category).map(g=>[g.category.id,g.category])).values()].sort((a,b)=>a.sort-b.sort||a.name.localeCompare(b.name));
  const [cat,setCat]=useState(()=>cats[0]?.id??'all');
  if(cats.length===0)return children(groups);
  const hasOther=groups.some(g=>!g.category);
  const shown=cat==='all'?groups:cat==='other'?groups.filter(g=>!g.category):groups.filter(g=>g.category?.id===cat);
  return <div className="cat-wrap">
    <div className="cat-tabs" role="tablist" aria-label="Kategorien">
      <button type="button" role="tab" aria-selected={cat==='all'} onClick={()=>setCat('all')}><Icon name="package"/> Alle <span className="cat-count">{groups.length}</span></button>
      {cats.map(c=><button key={c.id} type="button" role="tab" aria-selected={cat===c.id} onClick={()=>setCat(c.id)}>{c.name} <span className="cat-count">{groups.filter(g=>g.category?.id===c.id).length}</span></button>)}
      {hasOther&&<button type="button" role="tab" aria-selected={cat==='other'} onClick={()=>setCat('other')}>Weitere <span className="cat-count">{groups.filter(g=>!g.category).length}</span></button>}
    </div>
    {children(shown)}
  </div>;
}
function TermSwitch({terms,value,onChange,deals={}}) {
  if(terms.length<2)return null;
  return <div className="billing-toggle" role="radiogroup" aria-label="Laufzeit">
    {terms.map(m=><button key={m} type="button" role="radio" aria-checked={m===value} onClick={()=>onChange(m)}>{m} Monate{deals[m]&&<span className="save-chip">{deals[m]}</span>}</button>)}
  </div>;
}
function useTerms(groups) {
  const terms=[...new Set(groups.flatMap(g=>g.tiers.map(t=>t.months)).filter(Boolean))].sort((a,b)=>a-b);
  const [term,setTerm]=useState(terms[0]??null);
  return [terms,term,setTerm];
}
function PricingCard({g,p,term,highlighted,disabled,onPick,detailLink=true}) {
  const total=p?(p.total??(p.monthly??0)*(p.months||1)+(p.setup||0)):null;
  const shown=p?(p.monthlyAfterDiscount??p.monthly??0):0;
  const reduced=p&&p.discount?.type==='percent'&&shown<(p.monthly??0);
  const fullTotal=p?(p.monthly??0)*(p.months||1)+(p.setup||0):null;
  const saved=p&&p.discount&&fullTotal>total?fullTotal-total:0;
  return <article className={'pcard'+(highlighted?' highlighted':'')+(p?'':' unavailable')}>
    {highlighted&&<span className="tier-flag"><Icon name="star"/> Bester Monatspreis</span>}
    {p?.discount&&<span className="discount-flag">{p.discount.type==='percent'?'−'+p.discount.label.split(' ')[0]+' %':p.discount.label}</span>}
    <div className="pcard-head"><span className="tier-icon"><Icon name="package"/></span><div><b>{g.title}</b><small>{g.type||'Paket'}</small></div></div>
    {g.summary&&detailLink&&<p className="pcard-desc">{g.summary}</p>}
    <div className="pcard-price">{p?<>{reduced&&<s className="was">{money(p.monthly)}</s>}<strong>{money(shown)}</strong><span>/ Monat</span></>:<span className="na">Nicht mit {term} Monaten</span>}</div>
    <p className="pcard-sub">{p?term+' Monate Laufzeit':'Andere Laufzeit wählen'}</p>
    {p?.discount&&<div className="discount-box"><Icon name="star"/><div><b>{p.discount.label}</b>{saved>0&&<span>Du sparst {money(saved)}{p.discount.type==='months'&&<> · entspricht {money(total/(p.months||1))} / Monat</>}</span>}</div></div>}
    {p&&<ul>
      {(p.setup||0)>0&&<li><Icon name="tool"/>Einrichtung einmalig {money(p.setup)}</li>}
      {p.billing==='yearly'&&<li><Icon name="calendar"/>Jährliche Zahlung</li>}
      <li><Icon name="sum"/><span>Gesamt {saved>0&&<s className="was-inline">{money(fullTotal)}</s>} <b>{money(total)}</b> für {p.months} Monate</span></li>
      {g.software.length>0&&<li><Icon name="chip"/>{g.software.length===1?g.software[0].name:g.software.length+' Programme enthalten'}</li>}
    </ul>}
    <div className="pcard-actions">
      <button className={(highlighted?'primary':'secondary')+' block'} type="button" disabled={disabled||!p||!p.bookable} onClick={()=>onPick(p)}>Buchen <Icon name="arrow"/></button>
      {detailLink&&<a className="pcard-link" href={'#buchen/'+g.id}>Details ansehen</a>}
    </div>
  </article>;
}
function PricingTable({groups,onPick,disabled,detailLink=true}) {
  const [terms,term,setTerm]=useTerms(groups);
  const rows=groups.map(g=>({g,p:g.tiers.find(t=>t.months===term)??null}));
  const eff=rows.map(({p})=>p?(p.total??((p.monthly??0)*(p.months||1)+(p.setup||0)))/(p.months||1):Infinity);
  const best=rows.length>1?eff.indexOf(Math.min(...eff)):-1;
  return <div className="pricing">
    <TermSwitch terms={terms} value={term} onChange={setTerm} deals={Object.fromEntries(terms.map(m=>[m,groups.flatMap(g=>g.tiers).find(t=>t.months===m&&t.discount)?.discount.type==='months'?'Gratis-Monate':groups.flatMap(g=>g.tiers).some(t=>t.months===m&&t.discount)?'Rabatt':null]))}/>
    <div className={'pricing-row'+(rows.length===1?' single':'')}>{rows.map(({g,p},i)=><PricingCard key={g.id} g={g} p={p} term={term} highlighted={i===best&&Number.isFinite(eff[i])} disabled={disabled} onPick={onPick} detailLink={detailLink}/>)}</div>
  </div>;
}
function PackageDetail({g,onPick,disabled}) {
  const blocks=g.blocks.reduce((out,b,i)=>{
    if(b.type==='li'){const last=out[out.length-1];if(last?.type==='ul'){last.items.push(b.text);return out;}out.push({type:'ul',items:[b.text],key:i});return out;}
    out.push({...b,key:i});return out;},[]);
  return <div className="pkg-detail">
    <div className="pkg-hero"><span className="pkg-icon"><Icon name="package"/></span>
      <div className="pkg-hero-text"><div className="pkg-head"><h2>{g.title}</h2>{g.type&&<span className={'badge '+(g.type==='Testpaket'?'badge-amber':'badge-green')}>{g.type}</span>}{g.category&&<span className="badge">{g.category.name}</span>}</div>
      {blocks.length>0&&<div className="prose">{blocks.map(b=>b.type==='ul'?<ul key={b.key}>{b.items.map((t,i)=><li key={i}><Icon name="check"/>{t}</li>)}</ul>:b.type==='h'?<h3 key={b.key}>{b.text}</h3>:<p key={b.key}>{b.text}</p>)}</div>}</div></div>
    {g.software.length>0&&<div className="pkg-section"><Kicker>Enthaltene Software</Kicker><ul className="software">{g.software.map((x,i)=><li key={i}><span className="sw-icon"><Icon name="chip"/></span><span><b>{x.name}</b>{x.description&&<p>{x.description}</p>}</span></li>)}</ul></div>}
    <div className="pkg-section"><Kicker>Laufzeit wählen</Kicker>
      <PricingTable groups={[g]} onPick={onPick} disabled={disabled} detailLink={false}/>
    </div>
  </div>;
}
function Catalog({c,base}) {
  const [ids,setIds]=useState(['','','','','']);
  const [rows,setRows]=useState([[],[],[],[],[]]);
  const [detail,setDetail]=useState(null);
  const [stage,setStage]=useState(0);
  const [err,setErr]=useState('');
  const [retry,setRetry]=useState(0);
  const [loading,setLoading]=useState(true);
  const [query,setQuery]=useState('');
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
    setDetail(null); setErr(''); setLoading(true); setQuery('');
    setRows(old=>old.map((r,i)=>i>index?[]:r)); setIds(old=>old.map((id,i)=>i<index?id:i===index?value:''));
  }
  const picked=i=>rows[i].find(r=>String(r.id)===String(ids[i]));
  const tileLevel=level===0||level===1?level:-1;
  const q=query.trim().toLowerCase();
  const tiles=tileLevel<0?[]:rows[tileLevel].filter(r=>!q||r.label.toLowerCase().includes(q));
  return <>
    <section className="panel"><PanelTitle>Fahrzeug auswählen</PanelTitle><div className="pad vdb">
      {ids[0]&&<div className="vdb-crumbs">{[0,1].filter(i=>ids[i]).map(i=>{const r=picked(i);return <button type="button" key={i} className={'vdb-crumb'+(i===1?' brand':'')} onClick={()=>change(i,'')} title={LABELS[i]+' ändern'}>
        {r?.image?<img src={r.image} alt="" onError={e=>{e.currentTarget.style.display='none';}}/>:null}<span><small>{LABELS[i]}</small><b>{r?.label??'…'}</b></span><i aria-hidden="true">×</i></button>;})}</div>}
      {tileLevel>=0&&<>
        <div className="vdb-head"><h3><span className="number">{String(tileLevel+1).padStart(2,'0')}</span>{LABELS[tileLevel]} wählen</h3>
          {tileLevel===1&&<input className="vdb-search" type="search" placeholder="Hersteller suchen …" value={query} onChange={e=>setQuery(e.target.value)} aria-label="Hersteller suchen"/>}</div>
        <div className={'vdb-tiles'+(tileLevel===0?' types':'')}>{tiles.map(r=><button type="button" key={r.id} className="vdb-tile" onClick={()=>change(tileLevel,r.id)}>
          <span className="vdb-img">{r.image?<img src={r.image} alt="" loading="lazy" onError={e=>{e.currentTarget.style.display='none';}}/>:<em>{r.label.slice(0,2)}</em>}</span><b>{r.label}</b></button>)}</div>
        {!loading&&q&&!tiles.length&&<p className="hint">Kein Hersteller passt zu „{query}“.</p>}
      </>}
      {ids[1]&&<div className="selectors three">{[2,3,4].map(i=><label className="selector" key={i} htmlFor={'pick'+i}><span className="sel-label"><span className="number">{String(i+1).padStart(2,'0')}</span><b>{LABELS[i]}</b></span>
        <select id={'pick'+i} value={ids[i]} onChange={e=>change(i,e.target.value)} disabled={!ids[i-1] || !rows[i].length}>
          <option value="">{LABELS[i]} auswählen</option>{rows[i].map(r=><option key={r.id} value={r.id}>{r.label}</option>)}
        </select></label>)}</div>}
      {loading&&<p className="hint" role="status">Fahrzeugdaten werden geladen …</p>}
      {!loading&&!err&&level>=0&&!rows[level].length&&<p className="hint">Für diese Auswahl sind keine Einträge verfügbar.</p>}
      <ErrorLine>{err}</ErrorLine>{err&&<button className="secondary" onClick={()=>setRetry(x=>x+1)}>Erneut versuchen</button>}
    </div></section>
    {detail && <EngineDetail detail={detail} stage={stage} setStage={setStage}/>}
  </>;
}

function EngineDetail({detail,stage,setStage}) {
  const optionCount=detail.optionGroups.reduce((n,g)=>n+g.options.length,0);
  const withTools=detail.ecus.filter(e=>e.tools.length);
  const hasDyno=detail.dyno.some(Boolean);
  const tabs=[['options','Optionen',optionCount],['ecus','Steuergeräte',detail.ecus.length],['tools','Tools',withTools.length],['gearbox','Getriebe',detail.gearboxes.length],['dyno','Dyno',hasDyno?null:0]]
    .filter(([key,,n])=>key==='options'||n!==0);
  const [tab,setTab]=useState(tabs[0][0]);
  const [open,setOpen]=useState({});
  const st=detail.stages[stage];
  return <section className="panel detail"><div className="detail-heading">
      <div className="ed-title">{detail.brandLogo&&<img src={detail.brandLogo} alt="" onError={e=>{e.currentTarget.style.display='none';}}/>}<div><h2>{detail.title}</h2><p>{detail.description}</p></div></div>
      {detail.stages.length>0&&<label className="stage">Leistungsstufe<select value={stage} onChange={e=>setStage(Number(e.target.value))}>{detail.stages.map((s,i)=><option value={i} key={s.id}>{s.name}</option>)}</select></label>}</div>
    {detail.facts.length>0&&<dl className="ed-facts">{detail.facts.map(([k,v])=><div key={k}><dt>{k}</dt><dd>{v}</dd></div>)}</dl>}
    <div className="specs">{[['Leistung','PS','hp'],['Drehmoment','Nm','nm']].map(([label,unit,k])=>{const a=detail.original[k],b=st?.[k],d=a!=null&&b!=null?b-a:null;return <div className="spec" key={k}><div className="spec-head"><b>{label}</b>{d!==null&&<span className="badge badge-green">{d>=0?'+':''}{formatNumber.format(d)} {unit}</span>}</div>
      <div className="spec-vals"><div><span>Serie</span><strong>{a==null?'–':formatNumber.format(a)+' '+unit}</strong></div>
      {st&&<><i className="bar" aria-hidden="true"/><div><span>{st.name}</span><strong className="hot">{b==null?'–':formatNumber.format(b)+' '+unit}</strong></div></>}</div></div>;})}
      {!detail.stages.length&&<p className="hint">Die API meldet keine Leistungsstufen für diesen Motor.</p>}</div>
    <div className="ed-tabs" role="tablist">{tabs.map(([key,label,n])=><button type="button" role="tab" aria-selected={tab===key} key={key} className={tab===key?'on':''} onClick={()=>setTab(key)}>{label}{n!=null&&<small>{n}</small>}</button>)}</div>
    <div className="ed-body">
      {tab==='options'&&(optionCount?<div className="ed-groups">{detail.optionGroups.map(g=><div className="ed-group" key={g.name}><h4>{g.name}<small>{g.options.length}</small></h4>
        <ul>{g.options.map(o=>{const k=g.name+o.name;const short=o.description?.split(/\n\s*\n/).slice(1).join(' ').trim()||o.description;return <li key={o.name} className={open[k]?'open':''}>
          <button type="button" onClick={()=>setOpen(x=>({...x,[k]:!x[k]}))} aria-expanded={!!open[k]} disabled={!o.description}>
            <span className="ed-ico">{o.icon?<img src={o.icon} alt="" onError={e=>{e.currentTarget.style.display='none';}}/>:null}</span><b>{o.name}</b>{o.description&&<i aria-hidden="true">+</i>}</button>
          {open[k]&&short&&<p>{short}</p>}</li>;})}</ul></div>)}</div>:<p className="hint">Für diesen Motor sind keine Zusatzoptionen hinterlegt.</p>)}
      {tab==='ecus'&&<div className="ed-cards">{detail.ecus.map(e=><div className="ed-card" key={e.id}><div className="ed-card-head">{e.logo&&<img src={e.logo} alt="" onError={x=>{x.currentTarget.style.display='none';}}/>}<div><small>{e.manufacturer??'Steuergerät'}</small><b>{e.name}</b></div>
        {e.kind&&<span className={'badge '+(e.kind==='TCU'?'badge-amber':'badge-green')}>{e.kind==='TCU'?'TCU · Getriebe':e.kind==='MCU'?'MCU · Motor':e.kind}</span>}</div>
        {e.options.length>0&&<p className="hint">{e.options.length} Optionen möglich</p>}</div>)}</div>}
      {tab==='tools'&&<div className="ed-cards">{withTools.map(e=><div className="ed-card" key={e.id}><div className="ed-card-head">{e.logo&&<img src={e.logo} alt="" onError={x=>{x.currentTarget.style.display='none';}}/>}<div><small>{e.manufacturer??'Steuergerät'}</small><b>{e.name}</b></div></div>
        {e.tools.map((t,i)=><div className="ed-tool" key={i}>{t.maker&&<h5>{t.logo&&<img src={t.logo} alt="" onError={x=>{x.currentTarget.style.display='none';}}/>}{t.maker}</h5>}<div className="ed-chips">{t.methods.map(m=><span key={m}>{m}</span>)}</div></div>)}</div>)}</div>}
      {tab==='gearbox'&&<div className="ed-cards">{detail.gearboxes.map(g=><div className="ed-card" key={g.id}><div className="ed-card-head">{g.logo&&<img src={g.logo} alt="" onError={x=>{x.currentTarget.style.display='none';}}/>}<div><small>{[g.manufacturer,g.type].filter(Boolean).join(' · ')||'Getriebe'}</small><b>{g.name}</b></div></div>
        {g.description&&<p className="hint">{g.description}</p>}
        {g.tools.map((t,i)=><div className="ed-tool" key={i}>{t.maker&&<h5>{t.maker}</h5>}<div className="ed-chips">{t.methods.map(m=><span key={m}>{m}</span>)}</div></div>)}</div>)}</div>}
      {tab==='dyno'&&(detail.dyno[stage]?<Dyno chart={detail.dyno[stage]} name={st?.name??'Optimiert'}/>:<p className="hint">Für {st?.name??'diese Stufe'} gibt es keine Leistungskurve.</p>)}
    </div>
  </section>;
}

function Dyno({chart,name}) {
  const W=760,H=320,L=48,R=52,T=16,B=36;
  const all=[...chart.original.power,...chart.optimized.power,...chart.original.torque,...chart.optimized.torque];
  const xs=all.map(p=>p[0]);const x0=Math.min(...xs),x1=Math.max(...xs);
  const pMax=Math.max(1,...chart.original.power.map(p=>p[1]),...chart.optimized.power.map(p=>p[1]))*1.1;
  const tMax=Math.max(1,...chart.original.torque.map(p=>p[1]),...chart.optimized.torque.map(p=>p[1]))*1.1;
  const sx=x=>L+(x-x0)/Math.max(1,x1-x0)*(W-L-R);
  const path=(pts,max)=>pts.map((p,i)=>(i?'L':'M')+sx(p[0]).toFixed(1)+' '+(T+(1-p[1]/max)*(H-T-B)).toFixed(1)).join(' ');
  const ticks=[0,.25,.5,.75,1];
  return <figure className="ed-dyno"><svg viewBox={`0 0 ${W} ${H}`} role="img" aria-label={'Leistungskurve Serie gegen '+name}>
    {ticks.map(t=><g key={t}><line x1={L} x2={W-R} y1={T+(1-t)*(H-T-B)} y2={T+(1-t)*(H-T-B)} className="grid"/>
      <text x={L-8} y={T+(1-t)*(H-T-B)+4} textAnchor="end">{Math.round(pMax*t)}</text><text x={W-R+8} y={T+(1-t)*(H-T-B)+4}>{Math.round(tMax*t)}</text></g>)}
    {ticks.map(t=><text key={'x'+t} x={sx(x0+(x1-x0)*t)} y={H-12} textAnchor="middle">{Math.round((x0+(x1-x0)*t)/100)*100}</text>)}
    <path d={path(chart.original.power,pMax)} className="p o"/><path d={path(chart.original.torque,tMax)} className="t o"/>
    <path d={path(chart.optimized.power,pMax)} className="p"/><path d={path(chart.optimized.torque,tMax)} className="t"/>
  </svg><figcaption><span className="k p">Leistung (PS)</span><span className="k t">Drehmoment (Nm)</span><span className="k o">gestrichelt: Serie</span><span>Drehzahl (U/min)</span></figcaption></figure>;
}

function Packages({c,session,access,refreshAccess,onChoosing,groupId=null}) {
  const [packages,setPackages]=useState(null);
  const [groups,setGroups]=useState(null);
  const [selected,setSelected]=useState(null);
  const [busy,setBusy]=useState(false);
  const [problem,setProblem]=useState('');
  const [loadProblem,setLoadProblem]=useState('');
  const [notice,setNotice]=useState('');
  const [receipt,setReceipt]=useState(null);
  const [historyVersion,setHistoryVersion]=useState(0);
  const idem=useRef(new Map());
  const inFlight=useRef(false);
  function load() {setLoadProblem('');api.getCatalog(c).then(r=>{setPackages(r.packages);setGroups(r.groups);},e=>setLoadProblem(e.message));}
  useEffect(()=>{load();},[c]);
  useEffect(()=>{onChoosing?.(Boolean(selected));return ()=>onChoosing?.(false);},[selected]);
  async function submit() {
    if (!selected || !selected.bookable || inFlight.current) return;
    inFlight.current=true; setBusy(true); setProblem('');setNotice('');
    const p=selected;
    try {
      const ik=p.id+':'+(p.billing||'monthly');
      if(!idem.current.has(ik)) idem.current.set(ik,crypto.randomUUID());
      const result=api.normalizeBooking(await api.book(c,p,session,idem.current.get(ik)));
      if(!['pending','active'].includes(result?.status)) throw new Error('Die API hat die Buchung nicht bestätigt.');
      setSelected(null);setReceipt(result);setHistoryVersion(v=>v+1);setNotice(session.demo?'Demo-Buchung bestätigt. Es wurde keine echte Buchung ausgelöst.':'Buchung bestätigt.');
      try{await refreshAccess();}catch{setProblem('Der Zugangsstatus konnte nicht aktualisiert werden. Bitte lade die Seite neu.');}
    } catch(e) {setProblem(e.message); if(e.status===409){setHistoryVersion(v=>v+1);try{await refreshAccess();}catch{}}} finally {inFlight.current=false;setBusy(false);}
  }
    return <div>{selected ? <section className="checkout" aria-label="Buchungsanfrage prüfen">
    <div className="panel"><div className="pad"><Kicker>Deine Auswahl</Kicker><h2 className="card-title big">{selected.title}</h2>
      <dl className="lines">{selected.durationLabel&&<div><dt>Laufzeit</dt><dd>{selected.durationLabel}</dd></div>}
        {selected.features.length>0&&<div><dt>Leistungen</dt><dd>{selected.features.join(', ')}</dd></div>}
        <div><dt>Preis</dt><dd className="price">{selected.priceLabel}</dd></div>{selected.discount&&<div><dt>Rabatt</dt><dd className="ok">{selected.discount.label}</dd></div>}{selected.total!=null&&<div><dt>Gesamt</dt><dd>{money(selected.total)}</dd></div>}<div><dt>Zahlart</dt><dd>Auf Rechnung</dd></div></dl></div></div>
    <div className="checkout-side"><div className="panel"><div className="pad"><h3 className="card-title">Rechnungsdaten</h3>
      {session.billing?<address>{session.billing.recipient}{session.billing.lines.map((line,i)=><React.Fragment key={i}><br/>{line}</React.Fragment>)}</address>:<p>Abgerechnet wird an die in der Verwaltung hinterlegte Rechnungsadresse.</p>}
      <p className="hint">Aus deinem Kundenkonto.</p></div></div>
    <div className="panel accent"><div className="pad"><p>{session.demo?'Demo: Das Portal stellt eine Musterrechnung bereit. Es wird keine E-Mail verschickt.':'Du erhältst die Rechnung per E-Mail und kannst sie hier als PDF herunterladen.'}</p>
      <ErrorLine>{problem}</ErrorLine>
      <button className="primary block" onClick={submit} disabled={busy}>{busy?'Wird übermittelt …':'Auf Rechnung buchen'}</button>
      <button className="secondary block" onClick={()=>setSelected(null)} disabled={busy}>Anderes Paket wählen</button></div></div></div>
  </section> : <><section className="panel"><div className="pad">
    {!packages&&!loadProblem&&<p role="status">Pakete werden geladen …</p>}
    <ErrorLine>{loadProblem}</ErrorLine>{loadProblem&&<button className="secondary" onClick={load}>Erneut versuchen</button>}
    {packages?.length===0&&<p>Deine Verwaltung bietet derzeit keine Pakete an.</p>}
    {receipt&&<div className="receipt"><h3 role="status"><Tick/> {notice}</h3><InvoiceActions booking={receipt} demo={session.demo}/><a className="secondary" href="#buchungen">Zu meinen Buchungen</a></div>}
    <ErrorLine>{problem}</ErrorLine>
    {groups&&(()=>{const g=groupId!=null?groups.find(x=>x.id===groupId):null;
      if(groupId!=null&&!g)return <><p>Dieses Paket gibt es nicht mehr.</p><a className="secondary" href="#buchen">Alle Pakete</a></>;
      if(g)return <PackageDetail g={g} disabled={!session.csrfToken||busy} onPick={p=>{setSelected(p);setProblem('');setReceipt(null);setNotice('');window.scrollTo(0,0);}}/>;
      return <CategoryTabs groups={groups}>{shown=><PlanFinder key={shown.map(g=>g.id).join()} groups={shown} disabled={!session.csrfToken||busy} onPick={p=>{setSelected(p);setProblem('');setReceipt(null);setNotice('');window.scrollTo(0,0);}}/>}</CategoryTabs>;})()}
  </div></section></>}</div>;
}
function InvoiceActions({booking,demo}) {
  const invoice=booking.invoice;
  if(!invoice)return <p className="hint">Keine Rechnung über das Buchungsportal.</p>;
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
const BOOKING_STATUS={active:['Aktiv','badge-green'],pending:['Wartet auf Freigabe','badge-amber'],expired:['Abgelaufen','badge-red']};
function useBookings(c,version) {
  const [items,setItems]=useState(null);
  const [problem,setProblem]=useState('');
  const [attempt,setAttempt]=useState(0);
  useEffect(()=>{
    const controller=new AbortController(); setProblem('');
    api.getBookings(c,controller.signal).then(r=>{if(!controller.signal.aborted)setItems(r);},e=>{if(!controller.signal.aborted)setProblem(e.message);});
    return ()=>controller.abort();
  },[c,version,attempt]);
  return [items,problem,()=>setAttempt(a=>a+1)];
}
function period(b) { const a=date(b.validFrom), e=date(b.validUntil); return a&&e?a+' – '+e:a?'ab '+a:e?'bis '+e:''; }
function daysLeft(v) { const d=new Date(v??NaN); return Number.isNaN(d.getTime())?null:Math.ceil((d-Date.now())/86400000); }

function SummaryCard({c,version,bookLink=false}) {
  const [items,problem,retry]=useBookings(c,version);
  const active=items?.filter(b=>b.status==='active')??[];
  const pending=items?.filter(b=>b.status==='pending')??[];
  return <section className={'panel access'+(active.length?' accent':'')}><div className="pad">
    <Kicker>Übersicht</Kicker>
    {!items&&!problem&&<p role="status">Wird geladen …</p>}
    {problem&&<><ErrorLine>{problem}</ErrorLine><button className="secondary" onClick={retry}>Erneut versuchen</button></>}
    {items&&<>
      <div className="stats"><div><strong>{active.length}</strong><span>aktiv</span></div><div><strong>{pending.length}</strong><span>in Freigabe</span></div><div><strong>{items.length}</strong><span>gesamt</span></div></div>
      {active.length===0&&pending.length===0&&<p>Du siehst die Demo mit Beispieldaten. Für die volle Datenbank buchst du ein Paket.</p>}
      {[...active,...pending].length>0&&<ul className="mini">{[...active,...pending].map((b,i)=><li key={b.id??i}><span><b>{b.packageTitle||'Paket'}</b><small>{b.status==='pending'?'Wartet auf Freigabe':'bis '+date(b.validUntil)}</small></span>
        <span className={'badge '+BOOKING_STATUS[b.status]?.[1]}>{b.status==='active'?(daysLeft(b.validUntil)??'')+' Tage':'Prüfung'}</span></li>)}</ul>}
      {!bookLink&&<a className="secondary block" href="#buchungen">Alle Buchungen ansehen</a>}
      <a className={(active.length?'secondary':'primary')+' block'} href="#buchen">Paket buchen</a>
    </>}
  </div></section>;
}

function BookingOverview({c,demo,version}) {
  const [items,problem,retry]=useBookings(c,version);
  return <section className="panel" aria-label="Meine Buchungen"><PanelTitle>Alle Buchungen</PanelTitle><div className="pad">
    {!items&&!problem&&<p role="status">Buchungen werden geladen …</p>}
    {problem&&<><ErrorLine>{problem}</ErrorLine><button className="secondary" onClick={retry}>Erneut versuchen</button></>}
    {items?.length===0&&<><p>Du hast noch keine Buchungen.</p><a className="primary" href="#buchen">Paket buchen</a></>}
    {items?.map((b,index)=>{const [label,cls]=BOOKING_STATUS[b.status]??['Unbekannt','badge-red'];const left=b.status==='active'?daysLeft(b.validUntil):null;
      return <article className="booking" key={b.id??index}>
      <div className="booking-head"><h3>{b.packageTitle||'Paket'}</h3><span className={'badge '+cls}>{label}</span></div>
      <dl className="booking-facts">
        <div><dt>Laufzeit</dt><dd>{period(b)||'–'}{b.durationLabel&&<small>{b.durationLabel}</small>}</dd></div>
        <div><dt>{b.status==='active'?'Restlaufzeit':'Gebucht am'}</dt><dd>{b.status==='active'?(left!=null?left+' Tage':'unbefristet'):date(b.createdAt)||'–'}</dd></div>
        <div><dt>Preis</dt><dd>{b.priceLabel||'–'}</dd></div>
        <div><dt>Zahlung</dt><dd>{b.paymentStatus?<span className={'badge '+(b.paymentStatus==='paid'?'badge-green':b.paymentStatus==='cancelled'?'badge-red':'badge-amber')}>{{unpaid:'Rechnung offen',paid:'Bezahlt',cancelled:'Storniert'}[b.paymentStatus]}</span>:'–'}</dd></div>
      </dl>
      <div className="booking-actions"><InvoiceActions booking={b} demo={demo}/>{b.widgetId&&<a className="primary" href={'#widget/'+b.widgetId}>Widget konfigurieren</a>}</div>
    </article>;})}
  </div></section>;
}

createRoot(document.getElementById('root')).render(<App/>);
