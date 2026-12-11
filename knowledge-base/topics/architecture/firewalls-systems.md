---
id: 20261102-firewalls-systems
title: Parallel systems and firewalls
tags: [architecture, security, portal]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-vehicle-data-pool-context]
summary: The four parallel systems (backoffice, widget, two portals), their entry points, firewalls and roles.
---

# Parallel systems and firewalls

> Summary: The four parallel systems (backoffice, widget, two portals), their entry points, firewalls and roles.

## Context
One Symfony 8 codebase serves four separate systems, each with its own firewall. Check which one you are in before touching security or routing.

## Details
| System | Entry point | Firewall | Role |
|--------|------------|----------|------|
| EasyAdmin Backoffice | `/admin`, `/login` | `main` | `ROLE_ADMIN` |
| Kunden-Portal (Widget) | `/kunden-widget` | `customer_widget` | `ROLE_WEBSITE_WIDGET_CUSTOMER` |
| Chiptuningfile Portal | portal request matcher | `chiptuningfile_portal` | `ROLE_PORTAL_CUSTOMER` |
| Srfile Portal | portal request matcher | `srfile_portal` | `ROLE_PORTAL_CUSTOMER` |

- Chiptuningfile and Srfile portals use a React SPA frontend; rebuild after frontend changes.
- Admin page access also goes through `src/Service/AdminPageRegistry.php`.
- Docs: `docs/system-uebersicht-portale-admins.md`.

## Related
- [Vehicle data pool vs. context](vehicle-data-pool-context.md) — see-also: each system reaches vehicle data differently.
