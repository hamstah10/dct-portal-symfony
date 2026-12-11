---
id: 20261102-openapi-spec
title: OpenAPI spec (docs/openapi-fahrzeugdatenbank.json)
tags: [api, vehicle-data]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-vehicle-db-api-integration]
summary: Vehicle-database OpenAPI spec v1.2.0 (docs/openapi-fahrzeugdatenbank.json): server, auth headers, endpoints and schemas.
---

# OpenAPI spec (docs/openapi-fahrzeugdatenbank.json)

> Summary: Vehicle-database OpenAPI spec v1.2.0 (docs/openapi-fahrzeugdatenbank.json): server, auth headers, endpoints and schemas.

## Context
"TFD Fahrzeugdatenbank API" v1.2.0, the authoritative spec for the vehicle DB. It replaces the broader `docs/openapi.json` (auth/customers/orders, outdated server `verwaltung.tuningfux.de`) as the reference used in this KB.

## Details
- Servers: `https://portal.dct-files.de` (Production), `http://localhost`.
- Auth: `BearerAuth` (token from Verwaltung → API Tokens) plus required header `X-Token-Id`; optional `X-Vehicle-Data-Context` and `X-Vehicle-Data-Pool` to select a data pool.
- Endpoints under `/api/fahrzeugdatenbank`: overview, `types`, `brands/{typeId}`, `series/{brandId}`, `models/{seriesId}`, `engines/{modelId}`, `engine-details/{engineId}` (query `stageId`, `templateVariant`), `POST track`.
- Schemas of note: `VehicleEngineDetailsResponse`, `VehicleStage`, `VehicleEcu`, `VehicleEcuOption`, `EcuToolEntry`, `EcuOptionHintGroup`, `EinbauHinweis` (+ image annotations), `VehicleGearbox`, `VehicleFrontendSettings`, `PoolInfo`, `VehicleTrackRequest`, `ErrorResponse`.

## Related
- [Vehicle DB API integration](vehicle-db-api-integration.md) — see-also: practical customer guide; headers now match this spec.
