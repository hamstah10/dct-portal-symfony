---
id: 20261102-winols-automod-files
title: WinOLS AutoMod files and storage
tags: [ops, portal]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-winols-automod-job-api]
summary: Code locations, runtime file paths, env/setup checklist and doc drift for the AutoMod integration in this codebase.
---

# WinOLS AutoMod files and storage

> Summary: Code locations, runtime file paths, env/setup checklist and doc drift for the AutoMod integration in this codebase.

## Context
Source `docs/winols/dateien-und-ablage.md`; `docs/winols/tasks.md` is an older Codex task spec.

## Details
- API: `src/Controller/Api/AutoModJobApiController.php`. Entity `Auftrag` fields: `ulid`, `autoModEnabled`, `autoModStatus`, `winolsId`, `autoModSubmittedAt`, `autoModFailureReason`, `finishedFilePath`, `finishedFileName`, `finishedFiles`. Repository: `findNextAutoModJob()` (oldest with enabled and status 2), `findByUlid()`.
- Migration `Version20260703043000`; token via env `WINOLS_API_TOKEN` → `winols.api_token` in `config/services.yaml`. Never in frontend.
- Order creation: `OrderController::applyAutoModEligibility()` in `src/Portals/Chiptuningfile/` and `src/Portals/No1tuningfiles/` (duplicated, keep in sync). Sets enabled, `ulid`, status 2 when a real Base64 file exists and order is not `autoReady`.
- No decryption worker exists: file is already Base64 in `auftrag.file_data`, so status 2 is set directly on submit.
- Runtime paths: `public/storage/tmp/decode/{ulid}.bin` (created on GET), `public/uploads/auftraege/fertig/{auftrag_id}/{name}_mod.ext` (on POST). DB paths are relative to `public/`.
- Downloads: `/orders/{id}/download-original` and `/download-modified` in each portal's `PortalDashboardController`.
- Realtime: success/failure publishes `order.status_changed` via `PortalRealtimePublisher`/Mercure; failure mail uses `PORTAL_MAILER_FROM`, `PORTAL_REGISTRATION_NOTIFY_TO`.
- Frontend (React): `FileWizard.jsx`, `OrderLive.jsx`, `OrderDetail.jsx`, `OrdersNew.jsx`, `lib/ordersBootstrap.js`; rebuild after changes.
- Setup checklist: run migration; set token; make `decode/` web-reachable; write permissions on `decode/` and `fertig/`; test with the Postman collection (401 without token, job/null, POST 3 with file, POST 9).
- **Doc drift:** status 3 is documented as an intermediate state, but the controller sets 4 directly. `tasks.md` describes starting at status 1 and client polling; the implementation starts at 2 and WinOLS polls the portal.

## Related
- [WinOLS AutoMod Job API](automod-job-api.md) — prerequisite: the external contract.
