# Knowledge Base — Index

## How to use this KB (for agents)
1. Read this index first. Pick notes by their descriptions; open only those.
2. To answer a question, prefer opening 1–3 specific notes over scanning everything.
3. Cite the note `id` when you use information from it.

## How to update this KB (for agents)
- New idea → create a new note (atomic). Same idea changed → edit the note in place and bump `updated`.
- Any create / rename / delete MUST update this registry and the topic's `_topic.md` in the same change.
- Use only tags from the controlled vocabulary below; add a new tag here before using it.
- Note format: `id` = `YYYYMMDD-slug` (permanent), kebab-case filename = slug, frontmatter with id/title/tags/created/updated/related/summary.

## Controlled tags
`architecture`, `security`, `portal`, `vehicle-data`, `api`, `ops`

## Registry
### architecture
- `20261102-firewalls-systems` — **Parallel systems and firewalls** — `topics/architecture/firewalls-systems.md` — The four parallel systems (backoffice, widget, two portals), their entry points, firewalls and roles.
- `20261102-vehicle-data-pool-context` — **Vehicle data pool vs. context** — `topics/architecture/vehicle-data-pool-context.md` — Which access mechanism (Portal pool, VehicleDataContext, widget) each system uses for vehicle data.

### widget
- `20261102-website-widget` — **Website Widget** — `topics/widget/website-widget.md` — Embeddable vehicle-database widget for customer sites: routes, proxy, config fields, security, inquiries, pool resolution, themes.
- `20261102-widget-customer-guide` — **Widget customer guide** — `topics/widget/widget-customer-guide.md` — Customer-facing steps to create, configure, embed and troubleshoot the Website Widget at /kunden-widget.

### scraper
- `20261102-olsx-scraper-import` — **OLSX scraper import** — `topics/scraper/olsx-scraper-import.md` — The three Superadmin scraper areas (control, classic import, output import) for OLSX vehicle data and their file sources.

### ecu-intelligence
- `20261102-ecu-intelligence` — **ECU Intelligence pipeline** — `topics/ecu-intelligence/ecu-intelligence.md` — Tool-news scraping, regex ECU detection and vehicle matching pipeline (steps 1-3), commands, scoring and known pitfalls.

### api
- `20261102-vehicle-db-api-integration` — **Vehicle DB API integration (customers)** — `topics/api/vehicle-db-api-integration.md` — How customers consume the rented vehicle-database API: credentials, headers, server-side proxy, endpoints, errors, caching.
- `20261102-openapi-spec` — **OpenAPI spec (docs/openapi-fahrzeugdatenbank.json)** — `topics/api/openapi-spec.md` — Vehicle-database OpenAPI spec v1.2.0: server, auth headers, endpoints and schemas.

### mobile
- `20261102-mobile-api` — **Mobile API (admin/CRM app)** — `topics/mobile/mobile-api.md` — Internal mobile-app API under /api/mobile for ROLE_ADMIN staff: login, push, dashboard, orders, tickets, customers, read-only vehicle DB.

### winols
- `20261102-winols-automod-job-api` — **WinOLS AutoMod Job API** — `topics/winols/automod-job-api.md` — Polling contract between WinOLS and the portal: GET/POST /api/v1/job, bearer auth, payloads and auto_mod_status values.
- `20261102-winols-automod-files` — **WinOLS AutoMod files and storage** — `topics/winols/automod-files-storage.md` — Code locations, runtime file paths, env/setup checklist and doc drift for the AutoMod integration in this codebase.
