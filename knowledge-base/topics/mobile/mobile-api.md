---
id: 20261102-mobile-api
title: Mobile API (admin/CRM app)
tags: [api, security]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-firewalls-systems]
summary: Internal mobile-app API under /api/mobile for ROLE_ADMIN staff: login, push, dashboard, orders, tickets, customers, read-only vehicle DB.
---

# Mobile API (admin/CRM app)

> Summary: Internal mobile-app API under /api/mobile for ROLE_ADMIN staff: login, push, dashboard, orders, tickets, customers, read-only vehicle DB.

## Context
Source `docs/api-mobile.md` (status 2026-08-06). For staff `User` accounts with `ROLE_ADMIN`, not customers (`Kunde`). Root: `https://portal.dct-files.de/api/mobile`, JSON, `Authorization: Bearer <token>`.

## Details
- Auth: `POST /auth/login` (email, password, optional `portalKey`) → token, user, portal. Errors: 422 missing fields, 401 bad credentials, 403 inactive or no `ROLE_ADMIN`. Token expires; **no refresh or logout endpoint**.
- Invalid/expired token on any endpoint: 401 `"Access-Token ist ungueltig oder abgelaufen."`.
- Push: `POST /auth/push-token` (Expo token, 204; 422 if empty), `POST /push/test`.
- `GET /dashboard`: portal info, `kpis`, `statusBreakdown`, `recentOrders` (computed over all orders/customers; `open` = eingegangen, in_bearbeitung, onhold).
- Orders: `GET /orders` (`status`, `search`, `limit` 1–100 default 20, `offset`), `GET /orders/{id}`, `PATCH /orders/{id}/status`. Allowed: eingegangen, in_bearbeitung, onhold, parked, abgeschlossen, abgelehnt (else 422).
- Tickets: `GET /tickets` (search only in `subject`), `GET /tickets/{id}` with messages, `POST /tickets/{id}/reply` (empty message 422), `PATCH /tickets/{id}/status`.
- Customers: `GET /customers` (search over name, email, firm, Kundennummer), `GET /customers/{id}` (404 "Kunde nicht gefunden.").
- Vehicle DB read-only: `/vehicle/types`, `brands/{typeId}`, `series/{brandId}`, `models/{seriesId}`, `engines/{modelId}`, `engine-details/{engineId}`.

## Related
- [Parallel systems and firewalls](../architecture/firewalls-systems.md) — see-also: separate staff auth vs. customer portals.
