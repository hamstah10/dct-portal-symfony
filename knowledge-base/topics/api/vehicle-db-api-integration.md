---
id: 20261102-vehicle-db-api-integration
title: Vehicle DB API integration (customers)
tags: [api, vehicle-data, security]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-openapi-spec, 20261102-vehicle-data-pool-context]
summary: How customers consume the rented vehicle-database API: credentials, headers, server-side proxy, endpoints, errors, caching.
---

# Vehicle DB API integration (customers)

> Summary: How customers consume the rented vehicle-database API: credentials, headers, server-side proxy, endpoints, errors, caching.

## Context
Customer-facing guide in `docs/fahrzeugdatenbank-api-einbindung.md` (full PHP and Node proxy examples, frontend cascade code, response formats there).

## Details
- Base URL: `https://portal.dct-files.de/api/fahrzeugdatenbank`.
- Credentials from DCT: `API_TOKEN`, `TOKEN_ID`, optional `contextKey`, `poolKey`.
- Headers: `Authorization: Bearer <API_TOKEN>`, `X-Token-Id: <TOKEN_ID>`; optional `X-Vehicle-Data-Context`, `X-Vehicle-Data-Pool`.
- **Never expose the token in browser JS/HTML/apps.** Use a customer-side proxy that whitelists paths: `types`, `brands/{id}`, `series/{id}`, `models/{id}`, `engines/{id}`, `engine-details/{id}`, `track`; forwarded query params: `stageId`, `templateVariant`.
- Frontend flow: cascading selects type → brand → series → model → engine → engine-details.
- `engine-details` returns stages and ECUs. `toolEntries` (per-tool manufacturers/methods) supersedes legacy `toolManufacturer`/`toolManufacturerLogo`/`toolMethods`. Also `masterOptionName`, `optionHints`, `einbauHinweise` (with annotated images).
- Errors: `401` bad/missing token or token id; `404` pool or engine not found; empty `data` = no active follow-up data (disable next select). Abort stale requests.
- Caching: types 1–24 h; brands/series/models/engines 10 min–24 h; engine-details short (prices/settings change).
- Related docs referenced there: `docs/fahrzeugdatenbank-api-kunden.md`, `docs/openapi-fahrzeugdatenbank.json`, `docs/postman-vehicle.collection.json`, `docs/api.md`.

## Related
- [OpenAPI spec](openapi-spec.md) — see-also: formal endpoint list.
- [Vehicle data pool vs. context](../architecture/vehicle-data-pool-context.md) — prerequisite: meaning of contextKey/poolKey.
