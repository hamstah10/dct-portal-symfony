import React, {useEffect, useRef, useState} from 'react';

const I = {
  check: <path d="M5 12l5 5L20 7"/>,
  arrow: <path d="M5 12h14M13 6l6 6-6 6"/>,
  car: <><path d="M5 16l1.5-5A2 2 0 0 1 8.4 9.5h7.2a2 2 0 0 1 1.9 1.5L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/><circle cx="7.5" cy="20" r="1.5"/><circle cx="16.5" cy="20" r="1.5"/></>,
  code: <path d="M8 7l-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>,
  palette: <><path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.5-.8 1.5-1.6 0-1-.8-1.4-.8-2.4 0-1 .8-1.6 1.8-1.6H17a4 4 0 0 0 4-4c0-4.7-4-8.4-9-8.4Z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10.5" cy="7.5" r="1"/><circle cx="15" cy="7.5" r="1"/></>,
  mail: <><rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3 7 9 6 9-6"/></>,
  bolt: <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>,
  globe: <><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></>,
};
const Ico = ({n, s = 20}) => <svg width={s} height={s} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{I[n]}</svg>;

/* Adds .in to an element once it scrolls into view (once). */
function useReveal(threshold = 0.35) {
  const ref = useRef(null);
  const [inView, setInView] = useState(false);
  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    if (typeof IntersectionObserver === 'undefined' || matchMedia('(prefers-reduced-motion: reduce)').matches) { setInView(true); return; }
    const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { setInView(true); io.disconnect(); } }, {threshold});
    io.observe(el);
    return () => io.disconnect();
  }, [threshold]);
  return [ref, inView];
}

function Counter({to, suffix = '', run}) {
  const [v, setV] = useState(0);
  useEffect(() => {
    if (!run) return;
    let raf, start;
    const step = t => { start ??= t; const p = Math.min(1, (t - start) / 1200); setV(Math.round(to * (1 - Math.pow(1 - p, 3)))); if (p < 1) raf = requestAnimationFrame(step); };
    raf = requestAnimationFrame(step);
    return () => cancelAnimationFrame(raf);
  }, [run, to]);
  return <>{v.toLocaleString('de-DE')}{suffix}</>;
}

function Typer({text, run, speed = 18}) {
  const [n, setN] = useState(0);
  useEffect(() => {
    if (!run) return;
    const id = setInterval(() => setN(x => { if (x >= text.length) { clearInterval(id); return x; } return x + 2; }), speed);
    return () => clearInterval(id);
  }, [run, text, speed]);
  return <>{text.slice(0, n)}<span className="if-caret"/></>;
}

/* ---------- mock visuals (placeholders until real screenshots exist) ---------- */
function MockBook({on}) {
  return <div className="if-stack">
    {[['Website Widget - Starter', '39,00 €'], ['Website Widget - Profi', '59,00 €'], ['Website Widget - Premium', '89,00 €']].map(([t, p], i) =>
      <div key={t} className={'if-row' + (i === 1 ? ' hl' : '')} style={{transitionDelay: on ? `${i * 160}ms` : '0ms'}}>
        <span className="if-tick"><Ico n="check" s={16}/></span>
        <div><b>{t}</b><small>12 oder 24 Monate Laufzeit</small></div>
        <em>{p}<i>/ Monat</i></em>
      </div>)}
    <div className="if-note" style={{transitionDelay: on ? '560ms' : '0ms'}}><Ico n="mail" s={18}/><div><small>buchung@tuningfiles-download.com</small><b>Rechnung und Freischaltung per E-Mail</b></div></div>
  </div>;
}

function MockDesign({on}) {
  const colors = ['#bd1e23', '#1f6feb', '#16a34a', '#f59e0b', '#e5e7eb'];
  const [c, setC] = useState(0);
  useEffect(() => { if (!on) return; const id = setInterval(() => setC(x => (x + 1) % colors.length), 1400); return () => clearInterval(id); }, [on]);
  return <div className="if-panel">
    <div className="if-panel-head"><Ico n="palette" s={18}/> Widget gestalten</div>
    <div className="if-field"><small>Domain</small><div className="if-input"><Ico n="globe" s={16}/><Typer text="www.ihre-werkstatt.de" run={on}/></div></div>
    <div className="if-field"><small>Akzentfarbe</small><div className="if-swatches">{colors.map((x, i) => <span key={x} className={i === c ? 'on' : ''} style={{background: x}}/>)}</div></div>
    <div className="if-preview" style={{'--acc': colors[c]}}>
      <div className="if-preview-bar"/><div className="if-preview-line w70"/><div className="if-preview-line w45"/>
      <div className="if-preview-btn">Fahrzeug wählen</div>
    </div>
  </div>;
}

function MockEmbed({on}) {
  const snippet = '<script src="https://buchung.tuningfiles-download.com/widget/…/embed.js"\n        data-height="900" async></script>';
  return <div className="if-panel">
    <div className="if-panel-head"><Ico n="code" s={18}/> Einbettungscode</div>
    <pre className="if-code"><Typer text={snippet} run={on} speed={12}/></pre>
    <div className="if-browser">
      <div className="if-browser-bar"><i/><i/><i/><span>ihre-werkstatt.de/chiptuning</span></div>
      <div className={'if-browser-body' + (on ? ' live' : '')}><div className="if-skel w60"/><div className="if-skel w40"/><div className="if-embed"><Ico n="car" s={22}/> Konfigurator</div></div>
    </div>
  </div>;
}

function MockSelect({on}) {
  const steps = [['Marke', 'Volkswagen'], ['Modell', 'Golf 8'], ['Motor', '2.0 TSI GTI · 245 PS']];
  return <div className="if-panel">
    <div className="if-panel-head"><Ico n="car" s={18}/> Fahrzeug wählen</div>
    {steps.map(([l, v], i) => <div key={l} className="if-select" style={{transitionDelay: on ? `${300 + i * 450}ms` : '0ms'}}>
      <small>{l}</small><div><span>{v}</span><Ico n="check" s={16}/></div>
    </div>)}
    <div className="if-placeholder"><Ico n="car" s={42}/><small>Fahrzeugbild (Platzhalter)</small></div>
  </div>;
}

function MockPower({on}) {
  const rows = [['Leistung', 245, 300, 'PS'], ['Drehmoment', 370, 440, 'Nm']];
  return <div className="if-panel">
    <div className="if-panel-head"><Ico n="bolt" s={18}/> Stage 1 · Leistungsdaten</div>
    {rows.map(([l, a, b, u]) => <div key={l} className="if-bar">
      <div className="if-bar-top"><small>{l}</small><b>{on ? <Counter to={b} run={on}/> : a} {u}<em>+{b - a} {u}</em></b></div>
      <div className="if-bar-track"><span className="serie" style={{width: `${(a / 460) * 100}%`}}/><span className="tuned" style={{width: on ? `${(b / 460) * 100}%` : '0%'}}/></div>
    </div>)}
    <div className="if-legend"><span><i className="serie"/>Serie</span><span><i className="tuned"/>Nach Optimierung</span></div>
    <div className="if-price"><small>Preis inkl. Eintragung</small><b>ab 449 €</b></div>
  </div>;
}

function MockLead({on}) {
  return <div className="if-stack">
    <div className="if-mail" style={{transitionDelay: on ? '0ms' : '0ms'}}>
      <div className="if-mail-head"><span className="if-dot"/><small>Neue Anfrage · gerade eben</small></div>
      <b>VW Golf 8 GTI · Stage 1</b>
      <p>Max Mustermann möchte einen Termin für die Leistungssteigerung.</p>
      <div className="if-chips"><span>Tel. 0170 …</span><span>max@…</span><span>Wunschtermin: Fr.</span></div>
    </div>
    <div className="if-mail ghost" style={{transitionDelay: on ? '250ms' : '0ms'}}><div className="if-mail-head"><small>Anfrage · vor 2 Std.</small></div><b>BMW 330d · Stage 2</b></div>
    <div className="if-mail ghost" style={{transitionDelay: on ? '450ms' : '0ms'}}><div className="if-mail-head"><small>Anfrage · gestern</small></div><b>Audi A4 40 TDI · Stage 1</b></div>
  </div>;
}

const STEPS = [
  {k: 'Paket buchen', h: ['Paket', 'buchen'], t: 'Wähle unter „Buchen“ das passende Konfigurator-Paket. Die Bezahlung erfolgt bequem auf Rechnung, nach der Freigabe ist dein Widget sofort startklar.', M: MockBook},
  {k: 'Gestalten', h: ['In deinem', 'Design'], t: 'Domain eintragen, Farben, Schrift und Texte anpassen: Der Konfigurator fügt sich nahtlos in deine Website ein. Jede Änderung siehst du live in der Vorschau.', M: MockDesign},
  {k: 'Einbinden', h: ['Eine Zeile', 'Code'], t: 'Kopiere den Einbettungscode und füge ihn auf deiner Seite ein, fertig. Funktioniert mit WordPress, Jimdo, Wix und jeder anderen Website.', M: MockEmbed},
  {k: 'Fahrzeugwahl', h: ['Kunden finden', 'ihr Fahrzeug'], t: 'Deine Besucher wählen Marke, Modell und Motor aus einer gepflegten Datenbank mit tausenden Fahrzeugen. Schnell, übersichtlich und mobil optimiert.', M: MockSelect},
  {k: 'Leistung zeigen', h: ['Mehr Leistung', 'sichtbar machen'], t: 'Für jedes Fahrzeug zeigt der Konfigurator Serien- und Tuningwerte, Leistungsstufen und auf Wunsch deine Preise. Das überzeugt, bevor der Kunde anruft.', M: MockPower},
  {k: 'Anfragen erhalten', h: ['Neue Kunden', 'im Postfach'], t: 'Jede Anfrage landet mit Fahrzeug, Stufe und Kontaktdaten direkt bei dir. Du musst nur noch den Termin vereinbaren.', M: MockLead},
];

function Step({s, i, onActive}) {
  const [ref, on] = useReveal(0.3);
  const secRef = useRef(null);
  useEffect(() => {
    const el = secRef.current;
    if (!el || typeof IntersectionObserver === 'undefined') return;
    const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) onActive(i); }, {rootMargin: '-45% 0px -45% 0px'});
    io.observe(el);
    return () => io.disconnect();
  }, [i, onActive]);
  const M = s.M;
  return <section ref={secRef} className={'if-step' + (i % 2 ? ' flip' : '')}>
    <div ref={ref} className={'if-step-inner' + (on ? ' in' : '')}>
      <div className="if-copy">
        <span className="if-kicker">{String(i + 1).padStart(2, '0')} — {s.k}</span>
        <h2>{s.h[0]}<br/><span>{s.h[1]}</span></h2>
        <p>{s.t}</p>
      </div>
      <div className="if-visual"><M on={on}/></div>
    </div>
  </section>;
}

export default function InfoPage({full}) {
  const [heroRef, heroOn] = useReveal(0.2);
  const [ctaRef, ctaOn] = useReveal(0.3);
  const [active, setActive] = useState(-1);
  const [progress, setProgress] = useState(0);
  useEffect(() => {
    const on = () => { const h = document.documentElement; const max = h.scrollHeight - innerHeight; setProgress(max > 0 ? Math.min(1, scrollY / max) : 0); if (scrollY < innerHeight * .5) setActive(-1); };
    on(); addEventListener('scroll', on, {passive: true});
    return () => removeEventListener('scroll', on);
  }, []);
  return <div className="if">
    <div className="if-progress" style={{transform: `scaleX(${progress})`}}/>
    <div className={'if-current' + (active >= 0 ? ' on' : '')} aria-hidden="true"><b>{String(Math.max(active, 0) + 1).padStart(2, '0')}</b>{STEPS[Math.max(active, 0)].k}</div>
    <section ref={heroRef} className={'if-hero' + (heroOn ? ' in' : '')}>
      <span className="if-pill"><i/> Chiptuning-Konfigurator</span>
      <h1>Mehr Anfragen<br/>für deine <span>Werkstatt</span></h1>
      <p>Der TuningFiles-Konfigurator bringt unsere Fahrzeugdatenbank direkt auf deine Website. Scrolle durch die sechs Schritte vom Paket bis zur ersten Kundenanfrage.</p>
      <div className="if-stats">
        <div><b><Counter to={40000} suffix="+" run={heroOn}/></b><small>Fahrzeuge</small></div>
        <div><b><Counter to={5} suffix=" Min." run={heroOn}/></b><small>bis online</small></div>
        <div><b>24/7</b><small>Anfragen</small></div>
      </div>
      <div className="if-scroll"><small>Scrollen</small><i/></div>
    </section>
    {STEPS.map((s, i) => <Step key={s.k} s={s} i={i} onActive={setActive}/>)}
    <section ref={ctaRef} className={'if-cta' + (ctaOn ? ' in' : '')}>
      <h2>Bereit für deinen <span>Konfigurator?</span></h2>
      <p>{full ? 'Dein Paket ist aktiv. Richte jetzt dein Widget ein oder buche ein weiteres Paket.' : 'Wähle dein Paket und starte noch heute.'}</p>
      <div className="if-cta-btns">
        <a className="primary" href="#buchen">Paket buchen <Ico n="arrow" s={18}/></a>
        {full ? <a className="secondary" href="#widget">Widget einrichten</a> : <a className="secondary" href="#datenbank">Fahrzeugdatenbank ansehen</a>}
      </div>
    </section>
  </div>;
}
