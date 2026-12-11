---
id: 20261102-olsx-scraper-import
title: OLSX scraper import
tags: [vehicle-data, ops]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-vehicle-data-pool-context]
summary: The three Superadmin scraper areas (control, classic import, output import) for OLSX vehicle data and their file sources.
---

# OLSX scraper import

> Summary: The three Superadmin scraper areas (control, classic import, output import) for OLSX vehicle data and their file sources.

## Context
Status 2026-04-21. Independent of the ECU tool-news scraper.

## Details
- Routes: `/admin/fahrzeugdatenbank/scraper` (control), `/scraper/import` (classic), `/scraper/import-output`.
- Classic import: root files `scrapy-remote-scraper/olsx_brands_<type>_*.json`; preview of one file, pool selection, history of root files.
- Output import: `scrapy-remote-scraper/data/output/<type>/*.json`, read recursively, grouped by type (`car`, `moto`, `atv`, `agricultural`, ...), per-type table with select-all, multi-file selection, combined preview, own history (only logs under `data/output`).
- `ScraperImportAnalyzer` reads both layouts and detects single-brand files.
- Key files: `src/Controller/Admin/Scraper{Control,Import,OutputImport}Controller.php`, `src/Service/ScraperImportAnalyzer.php`, `src/Repository/ScraperImportLogRepository.php`, `templates/admin/scraper_import/`.

## Related
- [Vehicle data pool vs. context](../architecture/vehicle-data-pool-context.md) — see-also: imports target a selected pool.
