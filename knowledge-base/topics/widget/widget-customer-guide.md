---
id: 20261102-widget-customer-guide
title: Widget customer guide
tags: [portal]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-website-widget]
summary: Customer-facing steps to create, configure, embed and troubleshoot the Website Widget at /kunden-widget.
---

# Widget customer guide

> Summary: Customer-facing steps to create, configure, embed and troubleshoot the Website Widget at /kunden-widget.

## Context
Source `docs/website-widget-kunden-anleitung.md` (2026-05-11). **Hostname drift:** the source still uses `https://verwaltung.tuningfux.de`; the correct host is `https://portal.dct-files.de` and the guide should be updated.

## Details
- Access: `/kunden-widget/login` with customer credentials (separate from admin login); each customer sees only their own widget.
- First save creates `embedKey`, internal API token (never shown), JS snippet, iframe snippet and preview link. Before that, no preview/snippet.
- Settings: active, title, subtitle, button text, success title/message, layout, iframe height; colours (primary, background, text, select background, select open/hover); optional custom CSS via `.vdb-page`.
- Inquiry form: choose phone, email, VIN, plate, mileage; phone/email can be required; disabled fields are hidden and not validated.
- Privacy/security: privacy checkbox, URL, text, redirect after submit, allowed domains (one per line, `*.example.com`; empty = all), tracking events.
- Embed: `<div id="tuningfux-widget"></div><script src=".../widget/<embedKey>/embed.js"></script>` (recommended) or iframe `.../widget/<embedKey>`.
- Troubleshooting: widget not shown → check active flag, saved at least once, full snippet, domain in allowed list. Preview works but embed does not → domain not allowed. Inquiry missing → customer has no email in CRM, required fields, privacy checkbox.

## Related
- [Website Widget](website-widget.md) — prerequisite: technical background and admin side.
