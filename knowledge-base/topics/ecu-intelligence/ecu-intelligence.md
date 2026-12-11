---
id: 20261102-ecu-intelligence
title: ECU Intelligence pipeline
tags: [ops, vehicle-data]
created: 2026-11-02
updated: 2026-11-02
related: [20261102-olsx-scraper-import]
summary: Tool-news scraping, regex ECU detection and vehicle matching pipeline (steps 1-3), commands, scoring and known pitfalls.
---

# ECU Intelligence pipeline

> Summary: Tool-news scraping, regex ECU detection and vehicle matching pipeline (steps 1-3), commands, scoring and known pitfalls.

## Context
Separate from the OLSX scraper. EasyAdmin section "ECU Intelligence". Status 2026-07-06; step 4 (review/publishing layer) deliberately not built.

## Details
### 1. Scrape + import
- Entities `ToolProvider`, `ToolNewsSource`, `ToolNewsItem`. Spiders in `scrapy-remote-scraper/scraper_project/spiders/`: `autotuner_news`, `magicmotorsport_news` (Yoast JSON-LD), `alientech_news` (WordPress REST `news/{id}?_embed=1`).
- All support `-a limit=N` and `-a year=YYYY`; MagicMotorsport listing is not strictly chronological (pinned first entry).
- New provider = spider file **and** entry in `SPIDER_MAP` in `src/Command/ToolNewsRunCommand.php`; the `spiderName` admin field alone does nothing. Also whitelist in `skip_validation_spiders` (`pipelines.py`).
- Commands: `app:tool-news:run {provider} [--year=]`, `app:tool-news:import {file}` (dedup by `url` + `contentHash`).
- Local `.venv` was rebuilt; `twisted` must be pinned `<24` for Scrapy 2.11.2.

### 2. ECU detection
- `EcuDetector` (regex only, DB patterns optional). Additive confidence: 0.25 manufacturer, 0.25 name, 0.15 family, 0.15 MCU, 0.10 method, 0.05 protocol, 0.05 vehicle hint; capped 1.0.
- Commands: `app:tool-news:analyze [--news-id= --provider= --only-new --force]`, `app:ecu-patterns:seed` (21 patterns).

### 3. Vehicle matching
- Entities `VehicleCoverageMatch` (status new/review/confirmed/rejected/ignored/published), `VehiclePlatformAlias`; migration `Version20260706220000`.
- `VehicleMatcher` weights: name 0.35, family 0.20, MCU 0.15, vehicle hint 0.15, manufacturer 0.10, protocol/method 0.05. Levels: exact ≥0.85, strong ≥0.70, likely ≥0.50, else possible; <0.35 not stored.
- Commands: `app:vehicle-platform-aliases:seed`, `app:tool-news:match-vehicles [--detected-ecu-id= --provider= --only-new --force]`.
- `publish` only sets a status flag; nothing is written to configurator/API.
- Limits: `VehicleEngine` has no ECU name/MCU/year fields (year stays null); local DB lacks Fiat/Peugeot/Citroen engines.

### EasyAdmin pitfalls
- `TextField` throws on array values (even `onlyOnDetail`) → use generic `Field` with `formatValue` returning `Twig\Markup`.
- `ImageField` requires `setUploadDir()` on forms → use `UrlField` for external URLs.
- `TextField::setMaxLength()` rejects negatives → omit on detail pages.

## Related
- [OLSX scraper import](../scraper/olsx-scraper-import.md) — contrast: independent scraper, same admin area family.
