import React, { createContext, useContext, useEffect, useRef, useState } from 'react';
import { LABEL_DEFINITIONS, interpolate } from './labels';
import type { EditTarget } from './types';

/**
 * Inline-Text-Editor des Partner-Wizards.
 * Außerhalb des Bearbeitungsmodus rendern <Txt>/<Editable> nur den reinen Text.
 */

export type EditRequest = {
  target: EditTarget;
  /** Beschreibung im Editor-Dialog, z. B. "Frage: Titel". */
  title: string;
  /** Aktueller Rohtext (bei Labels mit Platzhaltern wie {date}). */
  current: string;
  /** Standardtext (nur UI-Texte) – ermöglicht „Auf Standard zurücksetzen“. */
  defaultValue?: string;
  multiline?: boolean;
  /** Feld darf leer sein. */
  nullable?: boolean;
  /** WYSIWYG-Editor (fett, kursiv, Listen) statt Textfeld; Wert ist HTML. */
  rich?: boolean;
};

export type PendingChange = { target: EditTarget; value: string | null };

type EditContextValue = {
  enabled: boolean;
  /** Fertiger Text eines UI-Labels (inkl. ungespeicherter Änderungen, Platzhalter ersetzt). */
  t: (key: string, vars?: Record<string, string | number>) => string;
  /** Rohtext eines UI-Labels (Platzhalter nicht ersetzt). */
  raw: (key: string) => string;
  pending: Record<string, PendingChange>;
  open: (request: EditRequest) => void;
};

export function targetId(target: EditTarget): string {
  if (target.target === 'label') return `label:${target.key}`;
  if (target.target === 'client') return `client:${target.field}`;
  return `${target.target}:${target.id}:${target.field}`;
}

const EditContext = createContext<EditContextValue>({
  enabled: false,
  t: (key, vars) => interpolate(LABEL_DEFINITIONS[key]?.default ?? key, vars),
  raw: (key) => LABEL_DEFINITIONS[key]?.default ?? key,
  pending: {},
  open: () => undefined,
});

export const EditProvider = EditContext.Provider;

export function useEdit(): EditContextValue {
  return useContext(EditContext);
}

function editableProps(onOpen: () => void, isPending: boolean, extraClass?: string) {
  return {
    className: ['tfdEdit__text', isPending ? 'tfdEdit__text--pending' : '', extraClass ?? ''].filter(Boolean).join(' '),
    role: 'button',
    tabIndex: 0,
    title: 'Klicken zum Bearbeiten',
    onClick: (event: React.MouseEvent) => {
      // Texte sitzen oft in Buttons/Labels – deren Aktion im Bearbeitungsmodus nicht auslösen.
      event.preventDefault();
      event.stopPropagation();
      onOpen();
    },
    onKeyDown: (event: React.KeyboardEvent) => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        event.stopPropagation();
        onOpen();
      }
    },
  };
}

/**
 * Text bleibt normal anklickbar (z. B. Navigations-Buttons), bearbeitet wird über einen
 * separaten Stift daneben. Sonst würde der Klick auf den Text die Button-Aktion blockieren.
 */
function PencilText({ text, onOpen, isPending }: { text: React.ReactNode; onOpen: () => void; isPending: boolean }) {
  return (
    <>
      <span className={['tfdEdit__plain', isPending ? 'tfdEdit__plain--pending' : ''].filter(Boolean).join(' ')}>{text}</span>
      <span {...editableProps(onOpen, isPending, 'tfdEdit__pencil')} title="Text bearbeiten" aria-label="Text bearbeiten">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path d="M4 20h4L18.5 9.5l-4-4L4 16v4zM14.5 5.5l4 4" />
        </svg>
      </span>
    </>
  );
}

/** Fester UI-Text über seinen Schlüssel (labels.de.json). */
export function Txt({ k, vars, pencil }: { k: string; vars?: Record<string, string | number>; pencil?: boolean }) {
  const edit = useEdit();
  const text = edit.t(k, vars);
  if (!edit.enabled) return <>{text}</>;

  const definition = LABEL_DEFINITIONS[k];
  const isPending = targetId({ target: 'label', key: k }) in edit.pending;

  const open = () => edit.open({
    target: { target: 'label', key: k },
    title: definition ? `${definition.group}: ${definition.label}` : k,
    current: edit.raw(k),
    defaultValue: definition?.default,
    multiline: definition?.multiline,
    nullable: true,
  });
  const shown = text || <em className="tfdEdit__empty">(leer)</em>;

  if (pencil) return <PencilText text={shown} onOpen={open} isPending={isPending} />;

  return <span {...editableProps(open, isPending)}>{shown}</span>;
}

const RICH_ALLOWED_TAGS = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'UL', 'OL', 'LI']);
const RICH_DROP_TAGS = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE', 'NOSCRIPT']);

function escapeHtml(text: string): string {
  return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

/** Ob ein Text HTML-Formatierung enthält (sonst wird er als Klartext mit Zeilenumbrüchen behandelt). */
export function isRichHtml(value: string): boolean {
  return /<\/?(p|br|strong|b|em|i|u|ul|ol|li)\b/i.test(value);
}

/**
 * Erlaubt nur einfache Formatierung ohne Attribute – identisch zur Server-Seite
 * (PartnerWizardRichText). Klartext wird escaped, Zeilenumbrüche werden zu <br>.
 */
export function sanitizeRichHtml(value: string | null | undefined): string {
  const input = value ?? '';
  if (!isRichHtml(input)) return escapeHtml(input).replace(/\r?\n/g, '<br>');
  if (typeof DOMParser === 'undefined') return escapeHtml(input.replace(/<[^>]*>/g, ''));

  const doc = new DOMParser().parseFromString(`<div>${input}</div>`, 'text/html');
  const root = doc.body.firstElementChild as HTMLElement | null;
  if (!root) return '';

  const clean = (node: Node): string => {
    if (node.nodeType === Node.TEXT_NODE) return escapeHtml(node.textContent ?? '');
    if (node.nodeType !== Node.ELEMENT_NODE) return '';
    const element = node as HTMLElement;
    if (RICH_DROP_TAGS.has(element.tagName)) return '';
    const inner = Array.from(element.childNodes).map(clean).join('');
    if (!RICH_ALLOWED_TAGS.has(element.tagName)) return inner;
    const tag = element.tagName.toLowerCase();
    return tag === 'br' ? '<br>' : `<${tag}>${inner}</${tag}>`;
  };

  return Array.from(root.childNodes).map(clean).join('');
}

function richIsEmpty(html: string): boolean {
  return html.replace(/<[^>]*>/g, '').replace(/&nbsp;|\u00a0/g, ' ').trim() === '';
}

/** Formatierten Beschreibungstext (HTML aus Admin/Editor) sicher ausgeben. */
export function RichText({ value, className }: { value: string | null | undefined; className?: string }) {
  if (!value) return null;
  return <span className={['tfdRich', className ?? ''].filter(Boolean).join(' ')} dangerouslySetInnerHTML={{ __html: sanitizeRichHtml(value) }} />;
}

/** Text aus der Datenbank (Client, Schritt, Frage, Option, Paket, Tool). */
export function Editable({
  target,
  value,
  title,
  multiline,
  nullable,
  pencil,
  rich,
}: {
  target: EditTarget | null | undefined;
  value: string | null | undefined;
  title: string;
  multiline?: boolean;
  nullable?: boolean;
  /** Wert ist formatierter Text (HTML) – Anzeige formatiert, Bearbeitung per WYSIWYG. */
  rich?: boolean;
  /** Text normal klickbar lassen und über einen Stift daneben bearbeiten (für Buttons/Navigation). */
  pencil?: boolean;
}) {
  const edit = useEdit();
  if (!edit.enabled || !target) return rich ? <RichText value={value} /> : <>{value ?? ''}</>;

  const pending = edit.pending[targetId(target)];
  const shown = pending ? pending.value : value;

  const open = () => edit.open({
    target,
    title,
    current: shown ?? '',
    multiline,
    nullable,
    rich,
  });
  const content = shown
    ? (rich ? <RichText value={shown} /> : shown)
    : <em className="tfdEdit__empty">(leer – klicken zum Ausfüllen)</em>;

  if (pencil) return <PencilText text={content} onOpen={open} isPending={Boolean(pending)} />;

  return <span {...editableProps(open, Boolean(pending))}>{content}</span>;
}

export function EditorDialog({
  request,
  onApply,
  onClose,
}: {
  request: EditRequest;
  onApply: (value: string | null) => void;
  onClose: () => void;
}) {
  const [draft, setDraft] = useState(request.current);
  const inputRef = useRef<HTMLTextAreaElement | HTMLInputElement | null>(null);
  const multiline = request.multiline || request.current.length > 80 || request.current.includes('\n');
  const isEmpty = request.rich ? richIsEmpty(draft) : draft.trim() === '';
  const canApply = request.nullable || !isEmpty;

  useEffect(() => {
    if (request.rich) return;
    inputRef.current?.focus();
    inputRef.current?.select();
  }, [request.rich]);

  const apply = () => {
    if (!canApply) return;
    onApply(isEmpty ? (request.target.target === 'label' ? '' : null) : draft);
  };

  const onKeyDown = (event: React.KeyboardEvent) => {
    if (event.key === 'Escape') {
      event.stopPropagation();
      onClose();
    } else if (event.key === 'Enter' && (!multiline || event.metaKey || event.ctrlKey)) {
      event.preventDefault();
      apply();
    }
  };

  return (
    <div className="tfdEdit__backdrop" role="presentation" onClick={onClose}>
      <div className="tfdEdit__dialog" role="dialog" aria-modal="true" aria-label="Text bearbeiten" onClick={(event) => event.stopPropagation()}>
        <span className="tfdEdit__dialogTitle">{request.title}</span>
        {request.rich ? (
          <RichEditor initial={request.current} onChange={setDraft} onKeyDown={onKeyDown} />
        ) : multiline ? (
          <textarea
            ref={(element) => { inputRef.current = element; }}
            value={draft}
            rows={5}
            onChange={(event) => setDraft(event.target.value)}
            onKeyDown={onKeyDown}
          />
        ) : (
          <input
            ref={(element) => { inputRef.current = element; }}
            type="text"
            value={draft}
            onChange={(event) => setDraft(event.target.value)}
            onKeyDown={onKeyDown}
          />
        )}
        {request.defaultValue !== undefined && (
          <small className="tfdEdit__hint">Standard: {request.defaultValue || '(leer)'}</small>
        )}
        {/\{\w+\}/.test(request.defaultValue ?? request.current) && (
          <small className="tfdEdit__hint">Platzhalter in geschweiften Klammern (z. B. {'{date}'}) werden automatisch ersetzt.</small>
        )}
        {!canApply && <small className="tfdEdit__hint tfdEdit__hint--error">Dieses Feld darf nicht leer sein.</small>}
        <div className="tfdEdit__dialogActions">
          {request.defaultValue !== undefined && (
            <button type="button" onClick={() => onApply(null)}>Standard</button>
          )}
          <span />
          <button type="button" onClick={onClose}>Abbrechen</button>
          <button type="button" className="tfdEdit__primary" onClick={apply} disabled={!canApply}>Übernehmen</button>
        </div>
      </div>
    </div>
  );
}

const RICH_TOOLBAR: Array<{ command: string; label: string; title: string }> = [
  { command: 'bold', label: 'B', title: 'Fett' },
  { command: 'italic', label: 'I', title: 'Kursiv' },
  { command: 'underline', label: 'U', title: 'Unterstrichen' },
  { command: 'insertUnorderedList', label: '•', title: 'Aufzählung' },
  { command: 'insertOrderedList', label: '1.', title: 'Nummerierte Liste' },
  { command: 'removeFormat', label: '⌫', title: 'Formatierung entfernen' },
];

/** Kleiner WYSIWYG-Editor (contentEditable) für Beschreibungstexte. */
function RichEditor({
  initial,
  onChange,
  onKeyDown,
}: {
  initial: string;
  onChange: (html: string) => void;
  onKeyDown: (event: React.KeyboardEvent) => void;
}) {
  const ref = useRef<HTMLDivElement | null>(null);
  const [active, setActive] = useState<Record<string, boolean>>({});

  useEffect(() => {
    const element = ref.current;
    if (!element) return;
    element.innerHTML = sanitizeRichHtml(initial);
    element.focus();
    // Cursor ans Ende setzen
    const range = document.createRange();
    range.selectNodeContents(element);
    range.collapse(false);
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(range);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const sync = () => {
    const element = ref.current;
    if (!element) return;
    onChange(sanitizeRichHtml(element.innerHTML));
    const state: Record<string, boolean> = {};
    for (const item of RICH_TOOLBAR) {
      try { state[item.command] = document.queryCommandState(item.command); } catch { state[item.command] = false; }
    }
    setActive(state);
  };

  const run = (command: string) => {
    ref.current?.focus();
    document.execCommand(command, false);
    sync();
  };

  return (
    <div className="tfdEdit__rich">
      <div className="tfdEdit__richToolbar" role="toolbar" aria-label="Formatierung">
        {RICH_TOOLBAR.map((item) => (
          <button
            key={item.command}
            type="button"
            title={item.title}
            aria-label={item.title}
            className={active[item.command] ? 'active' : undefined}
            // mousedown statt click, damit die Textauswahl im Editor erhalten bleibt
            onMouseDown={(event) => { event.preventDefault(); run(item.command); }}
          >
            <span className={`tfdEdit__richIcon tfdEdit__richIcon--${item.command}`}>{item.label}</span>
          </button>
        ))}
      </div>
      <div
        ref={ref}
        className="tfdEdit__richArea tfdRich"
        contentEditable
        suppressContentEditableWarning
        role="textbox"
        aria-multiline="true"
        onInput={sync}
        onKeyUp={sync}
        onMouseUp={sync}
        onBlur={sync}
        onKeyDown={onKeyDown}
        onPaste={(event) => {
          // Nur Text einfügen – keine fremden Styles/Tags aus Word & Co.
          event.preventDefault();
          document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
          sync();
        }}
      />
    </div>
  );
}

export type ClientTextField = {
  field: 'headline' | 'introText' | 'privacyNotice' | 'toolDisclaimer';
  label: string;
  value: string;
};

/** Liste aller UI-Texte – auch der, die gerade nicht sichtbar sind (Meldungen, Platzhalter …). */
export function AllTextsPanel({ clientFields, onClose }: { clientFields: ClientTextField[]; onClose: () => void }) {
  const edit = useEdit();
  const groups: Record<string, string[]> = {};
  for (const [key, definition] of Object.entries(LABEL_DEFINITIONS)) {
    (groups[definition.group] ??= []).push(key);
  }

  return (
    <div className="tfdEdit__panel" role="dialog" aria-label="Alle Texte">
      <div className="tfdEdit__panelHead">
        <b>Alle Texte</b>
        <button type="button" onClick={onClose} aria-label="Schließen">×</button>
      </div>
      <div className="tfdEdit__panelBody">
        <section>
          <h4>Client</h4>
          {clientFields.map((item) => {
            const pending = edit.pending[targetId({ target: 'client', field: item.field })];
            const value = pending ? pending.value ?? '' : item.value;
            return (
              <button
                type="button"
                key={item.field}
                className={pending ? 'tfdEdit__row tfdEdit__row--pending' : 'tfdEdit__row'}
                onClick={() => edit.open({
                  target: { target: 'client', field: item.field },
                  title: `Client: ${item.label}`,
                  current: value,
                  multiline: item.field !== 'headline',
                })}
              >
                <small>{item.label}</small>
                <span>{value || '(leer)'}</span>
              </button>
            );
          })}
        </section>
        {Object.entries(groups).map(([group, keys]) => (
          <section key={group}>
            <h4>{group}</h4>
            {keys.map((key) => {
              const definition = LABEL_DEFINITIONS[key];
              const isPending = targetId({ target: 'label', key }) in edit.pending;
              const value = edit.raw(key);
              return (
                <button
                  type="button"
                  key={key}
                  className={isPending ? 'tfdEdit__row tfdEdit__row--pending' : 'tfdEdit__row'}
                  onClick={() => edit.open({
                    target: { target: 'label', key },
                    title: `${definition.group}: ${definition.label}`,
                    current: value,
                    defaultValue: definition.default,
                    multiline: definition.multiline,
                    nullable: true,
                  })}
                >
                  <small>{definition.label}{value !== definition.default ? ' · angepasst' : ''}</small>
                  <span>{value || '(leer)'}</span>
                </button>
              );
            })}
          </section>
        ))}
      </div>
    </div>
  );
}
