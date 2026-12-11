---
id: 20261102-winols-automod-job-api
title: WinOLS AutoMod Job API
tags: [api, ops, security]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-winols-automod-files]
summary: Polling contract between WinOLS and the portal: GET/POST /api/v1/job, bearer auth, payloads and auto_mod_status values.
---

# WinOLS AutoMod Job API

> Summary: Polling contract between WinOLS and the portal: GET/POST /api/v1/job, bearer auth, payloads and auto_mod_status values.

## Context
Source `docs/winols/api.md` (v1.0), Postman: `docs/winols/postman.collection.json`. WinOLS is the central processing instance and polls every 2 minutes (no push). A third-party system must replicate this API identically so the existing Lua script works unchanged. Reference implementation named in the doc: `portal.tuningfiles-download.com/api/v1`.

## Details
- Auth: static `Authorization: Bearer <API_TOKEN>` agreed in advance; missing/invalid → 401.
- Flow: GET job → download `file` URL → tune → POST result.
- `GET /api/v1/job`: oldest open job only, one at a time. `{status:true, order:{ulid, file_name, file, auto_mod_status:2, modification:{name, options[]}}}` or `order:null` (never an HTTP error when empty).
  - `modification.name` e.g. "Stage 1", "Stage 2", "Stage 1 + DTC"; Eco/Truck-Eco mapped to "Stage 1". `options` are slugs (`DTC`, `EGR`); **Vmax is never sent** (implicitly active for any real modification).
- `POST /api/v1/job` (multipart): `ulid` (req), `auto_mod_status` (req; 3 success, 9 failed), `file` (required on 3), `winols_id` (optional). Response `{status, message}`.
- Status values: 0 unavailable, 1 pending decryption, 2 decrypted/ready, 3 result received, 4 completed, 9 failed.
- On 9: no file expected, admin gets an e-mail. On 3: portal finalises and delivers to the end customer.

## Related
- [WinOLS AutoMod files and storage](automod-files-storage.md) — implementation: where code and files live.
