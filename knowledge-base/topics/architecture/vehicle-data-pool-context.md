---
id: 20261102-vehicle-data-pool-context
title: Vehicle data pool vs. context
tags: [architecture, vehicle-data, api]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-firewalls-systems]
summary: Which access mechanism (Portal pool, VehicleDataContext, widget) each system uses for vehicle data.
---

# Vehicle data pool vs. context

> Summary: Which access mechanism (Portal pool, VehicleDataContext, widget) each system uses for vehicle data.

## Context
Two distinct mechanisms exist; applying the wrong one returns the wrong dataset.

## Details
- **A. Direct pool (`Portal.vehicleDataPool`)**: Superadmin Portal, Chiptuningfile system (portal + cpt.tuningfux.de). `VehicleApiProxy` appends `poolKey` automatically.
- **B. Context (`VehicleDataContext`)**: external API clients (header/query `contextKey`), public DB at `/chiptuning` and `/api/fahrzeugdatenbank/*` via `VehicleDataContextResolver`.
- **Website Widget**: `WebsiteWidgetConfig.vehicleDataPool` first, then the widget's `ApiToken` context, then `live` fallback.
- Key files: `src/Service/VehicleApiProxy.php`, `src/Service/VehicleDataContextResolver.php`, `src/Entity/VehicleDataPool.php`, `src/Entity/VehicleDataContext.php`.
- Full matrix: `docs/system-datenkontexte-pools.md`.

## Related
- [Parallel systems and firewalls](firewalls-systems.md) — prerequisite: know which system you are in.
