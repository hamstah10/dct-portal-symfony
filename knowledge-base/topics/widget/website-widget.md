---
id: 20261102-website-widget
title: Website Widget
tags: [portal, vehicle-data, api]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-vehicle-data-pool-context, 20261102-firewalls-systems, 20261102-widget-customer-guide]
summary: Embeddable vehicle-database widget for customer sites: routes, customer portal, inquiries, pool resolution and themes.
---

# Website Widget

> Summary: Embeddable vehicle-database widget for customer sites: routes, customer portal, inquiries, pool resolution and themes.

## Context
Customers embed the vehicle DB via a JS snippet without exposing API keys (Superadmin module "Website Widget", status 2026-05-13).

## Details
- Public routes: `/widget/{embedKey}/embed.js`, `/widget/{embedKey}`, `/widget/{embedKey}/anfrage`, `/widget/{embedKey}/api/*`.
- Customer portal: `/kunden-widget` (+ `/login`, `/logout`), firewall `customer_widget`, role `ROLE_WEBSITE_WIDGET_CUSTOMER`. `embedKey` and `ApiToken` are generated on first save.
- Inquiries: separate page per vehicle; extra fields (phone, email, VIN, plate, mileage) configurable; sent by mail to `Kunde.email`, not stored as CRM lead.
- Pool: `WebsiteWidgetConfig.vehicleDataPool` is enforced in the widget proxy; otherwise ApiToken context, then `live`.
- Themes (`templateVariant`): the normal ones (Dunkel, Hell/Minimal, Contrast, Sidebar, Download) plus widget-only `widget_premium_dark`, `widget_premium_light`, `widget_catalog_light` (catalog view, accent `#c4933c`), `layout5` (table), `layout6` (sidebar light). Selecting a theme swaps old default colours (`#5a2116`) for the theme defaults automatically; `primaryColor`, `backgroundColor`, `textColor`, `selectBackgroundColor` still override. Premium dark palette: bg `#07090d`, panel `#10141b`, accent `#d53b2a`, text `#f4f7fa`.
- Other style fields: `selectOpenBackgroundColor` (default `#f3f4f6`), `typeIconColor` (white/black), `customCss` (appended last; use selector `.vdb-page`), `iframeHeight`.
- Embedding: JS snippet (`<div id="tuningfux-widget">` + `embed.js`, creates an iframe internally so CSS/JS stay isolated) or direct iframe.
- Proxy: sets `Authorization: Bearer <apiToken>` and `X-Token-Id` itself (token never in snippet); a browser-sent `poolKey` is replaced by the widget pool. JSON responses get absolute asset URLs (`image`, `icon`, `logo`, `manufacturerLogo`, `glbModel`, `images`) so `/uploads/...` works in the iframe. If no API key is chosen in admin, an active one is created on save.
- Proxy routes: `/widget/{embedKey}/api/{types|brands|series|models|engines|engine-details}`, `POST api/track`, `POST api/inquiry` (JSON, for programmatic use; `/anfrage` form is the normal path).
- Inquiry rules: name + message always; optional phone/email/VIN/plate/mileage only validated and mailed when enabled; privacy checkbox (`privacyRequired`, `privacyUrl`, `privacyTextHtml`), `redirectAfterSubmit`.
- Security: `allowedDomains` (one per line, `*.domain.de` wildcards, empty = all), `sendTrackingEvents`.
- Firewall `customer_widget`: pattern `^/kunden-widget`, provider `website_widget_customer_provider`, remember_me 7 days; login uses `Kunde` email + `Kunde.password`; classes `WebsiteWidgetCustomerUser`/`Provider`/`Authenticator`.
- Migrations: `Version20260504120000`, `…123000`, `…124500`, `Version20260511120000`, `Version20260512100000`.
- Sources: `docs/website-widget.md` (2026-05-13).
- Key files: `src/Entity/WebsiteWidgetConfig.php`, `src/Controller/WebsiteWidgetController.php`, `src/Controller/CustomerWebsiteWidgetController.php`, `src/Service/WebsiteWidgetConfigManager.php`, `templates/website/vehicle_database.html.twig`, `templates/customer_widget/`.
- Customer guide: see [Widget customer guide](widget-customer-guide.md).

## Related
- [Widget customer guide](widget-customer-guide.md) — see-also: end-user instructions for the same module.
- [Vehicle data pool vs. context](../architecture/vehicle-data-pool-context.md) — prerequisite: widget pool fallback order.
- [Parallel systems and firewalls](../architecture/firewalls-systems.md) — see-also: `customer_widget` firewall.
