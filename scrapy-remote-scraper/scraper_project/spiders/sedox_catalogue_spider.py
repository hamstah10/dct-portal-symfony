"""Sedox Performance Fahrzeugkatalog (Tuning-Configurator-iframe).

Die Katalogseite https://sedox-performance.com/vehicle-catalogue bindet einen iframe von
configurator.tuningfileserver.com ein. Dessen AJAX-Endpunkte liefern die Daten:

  /ajax/catalogue/manufacturers/<fid>/<typ>                  -> <option>-HTML (Marken)
  /ajax/catalogue/models/<fid>/<marke>                       -> <option>-HTML
  /ajax/catalogue/generations/<fid>/<modell>                 -> <option>-HTML
  /ajax/catalogue/engines/<fid>/<generation>                 -> <option>-HTML (nach Kraftstoff gruppiert)
  /ajax/catalogue/performance/<fid>/<marke>/<modell>/<gen>/<motor> -> JSON (Original, Stages, ECU, Optionen)

Die Endpunkte verlangen den Referer des iframes. Die Ausgabe hat dasselbe Format wie die anderen
Fahrzeug-Spider (Marke -> models -> versions -> engines) und wird vom OlsxVehicleImporter unveraendert importiert.

Modi:
  -a mode=brands:fetch              Markenliste des Typs nach data/brands/sedox_catalogue/<typ>_brands.json
  -a mode=scrape (Standard)         Marken scrapen, je Marke eine Datei data/output/sedox_catalogue/<typ>/<marke>.json

Filter (alle optional, Komma-Listen):  brand, model, generation, limit_brands, limit_engines
"""

import json
import os
import re
import unicodedata
from datetime import datetime, timezone

import scrapy
from scrapy.selector import Selector

DEFAULT_FID = "017835c2-9bf4-4f22-ac98-0be26171a715"

# Typ in unserem System -> Typ-ID im Sedox-Katalog
TYPE_IDS = {
    "car": 1,
    "truck": 2,
    "agricultural": 3,
    "boat": 4,
    "moto": 5,
}
TYPE_LABELS = {
    "car": "Car",
    "truck": "Truck",
    "agricultural": "Agricultural",
    "boat": "Boat",
    "moto": "Moto",
}
FUEL_MAP = {"petrol": "Benzin", "diesel": "Diesel", "hybrid": "Hybrid", "electric": "Elektro"}
STAGE_NAME_RE = re.compile(r"^\s*(?:st|stage)\s*(\d+)\s*(\+)?\s*$", re.I)
KW_RE = re.compile(r"\((\d+)\s*kw\)", re.I)
YEARS_RE = re.compile(r"\((\d{4})\s*(?:[-–]\s*(\d{4})|[>\-–])?\s*\)")


def slugify(value):
    value = unicodedata.normalize("NFKD", str(value or "")).encode("ascii", "ignore").decode("ascii")
    return re.sub(r"[^a-z0-9]+", "-", value.lower()).strip("-")


def split_list(value):
    return [part.strip().lower() for part in str(value or "").split(",") if part.strip()]


def matches_filter(filters, *candidates):
    """Leerer Filter = alles. Sonst muss ein Filterwert dem Slug oder Namen entsprechen oder damit beginnen."""
    if not filters:
        return True
    haystack = [str(c or "").lower() for c in candidates] + [slugify(c) for c in candidates]
    return any(h == f or h.startswith(f) or slugify(f) == h for f in filters for h in haystack if h)


def to_int(value):
    try:
        return int(round(float(value)))
    except (TypeError, ValueError):
        return None


def parse_series(value):
    try:
        return [float(x) for x in str(value or "").split(",") if x.strip() != ""]
    except ValueError:
        return []


def build_curve(rpms, percentages, peak, step=100):
    """Prozentwerte je Drehzahl-Stuetzstelle -> linear interpolierte Kurve [[rpm, wert], ...] ueber dem Nutzbereich."""
    if not peak or len(rpms) != len(percentages):
        return []
    nonzero = [i for i, v in enumerate(percentages) if v > 0]
    if not nonzero:
        return []
    start, end = max(nonzero[0] - 1, 0), min(nonzero[-1] + 1, len(rpms) - 1)
    points = []
    for i in range(start, end):
        r0, r1 = rpms[i], rpms[i + 1]
        v0, v1 = percentages[i] / 100 * peak, percentages[i + 1] / 100 * peak
        rpm = r0
        while rpm < r1:
            points.append([int(rpm), round(v0 + (v1 - v0) * (rpm - r0) / (r1 - r0), 1)])
            rpm += step
    points.append([int(rpms[end]), round(percentages[end] / 100 * peak, 1)])
    return points


def build_dyno_chart(info, row):
    rpms = parse_series(info.get("template_rpm_values"))

    def series(own, fallback):
        # Stage-eigene Templates sind oft nur "0" oder leer; dann gilt das Motor-Template.
        values = parse_series(own)
        return values if len(values) == len(rpms) and any(values) else parse_series(fallback)

    hp_pct = series(row.get("template_hp"), info.get("template_hp_percentage"))
    nm_pct = series(row.get("template_nm"), info.get("template_nm_percentage"))
    pairs = {
        "original": (to_int(info.get("power")), to_int(info.get("torque"))),
        "optimized": (to_int(row.get("power")), to_int(row.get("torque"))),
    }
    chart = {}
    for name, (power, torque) in pairs.items():
        curve = {"power": build_curve(rpms, hp_pct, power), "torque": build_curve(rpms, nm_pct, torque)}
        if curve["power"] and curve["torque"]:
            chart[name] = curve
    return chart if "optimized" in chart else None


class SedoxCatalogueSpider(scrapy.Spider):
    name = "sedox_catalogue"
    allowed_domains = ["configurator.tuningfileserver.com"]

    BASE_URL = "https://configurator.tuningfileserver.com"

    custom_settings = {
        "ROBOTSTXT_OBEY": False,
        "DOWNLOAD_DELAY": 0.3,
        "CONCURRENT_REQUESTS": 4,
        "CONCURRENT_REQUESTS_PER_DOMAIN": 4,
        "AUTOTHROTTLE_ENABLED": True,
        "AUTOTHROTTLE_TARGET_CONCURRENCY": 3.0,
        "RETRY_TIMES": 3,
        "FEEDS": {},
        "LOG_LEVEL": "INFO",
    }

    def __init__(
        self,
        type="car",
        mode="scrape",
        brand=None,
        model=None,
        generation=None,
        limit_brands=None,
        limit_engines=None,
        fid=None,
        output_dir=None,
        *args,
        **kwargs,
    ):
        super().__init__(*args, **kwargs)
        # Standard: ueber FlareSolverr, sobald FLARESOLVERR_URL konfiguriert ist (-a flaresolverr=0 schaltet ab).
        if getattr(self, "flaresolverr", None) is None:
            self.flaresolverr = "1" if os.getenv("FLARESOLVERR_URL") else "0"
        self.vehicle_type = (type or "car").strip().lower()
        if self.vehicle_type not in TYPE_IDS:
            raise ValueError(f"Unbekannter Typ '{type}'. Erlaubt: {', '.join(TYPE_IDS)}")
        self.type_id = TYPE_IDS[self.vehicle_type]
        self.mode = (mode or "scrape").strip()
        self.fid = (fid or os.getenv("SEDOX_FID") or DEFAULT_FID).strip()
        self.brand_filter = split_list(brand)
        self.model_filter = split_list(model)
        self.generation_filter = split_list(generation)
        self.limit_brands = to_int(limit_brands)
        self.limit_engines = to_int(limit_engines)
        self.output_dir = output_dir or f"data/output/{self.name}/{self.vehicle_type}"
        self.brands_path = f"data/brands/{self.name}/{self.vehicle_type}_brands.json"
        self.headers = {
            "Referer": f"{self.BASE_URL}/catalogue/iframe/{self.fid}",
            "X-Requested-With": "XMLHttpRequest",
            "Accept": "application/json, text/javascript, */*; q=0.01",
        }
        self.states = {}

    # ------------------------------------------------------------------ Einstieg

    def start_requests(self):
        yield self.api(f"manufacturers/{self.fid}/{self.type_id}", self.parse_brands)

    def api(self, path, callback, meta=None, errback=None):
        return scrapy.Request(
            f"{self.BASE_URL}/ajax/catalogue/{path}",
            headers=self.headers,
            callback=callback,
            errback=errback or self.on_error,
            meta=meta or {},
            dont_filter=True,
        )

    def payload(self, response):
        try:
            data = json.loads(response.text)
        except json.JSONDecodeError:
            self.logger.error("Keine JSON-Antwort von %s: %s", response.url, response.text[:200])
            return None
        if data.get("result") != "success":
            # Leere Listen kommen als "error" mit cnt=0, das ist kein Fehler.
            if data.get("cnt") not in (0, "0", None):
                self.logger.warning("API-Fehler bei %s: %s", response.url, data.get("message"))
            return None
        # Leere Marken liefern "message": [] statt Text; der Performance-Endpunkt liefert ein Objekt.
        if data.get("message") in (None, []):
            data["message"] = ""
        return data

    @staticmethod
    def options(html):
        """(id, slug, text, optgroup) je <option>."""
        selector = Selector(text=html or "")
        rows = []
        for option in selector.xpath("//option[@value]"):
            value = option.xpath("./@value").get()
            if not value:
                continue
            group = option.xpath("./parent::optgroup/@label").get()
            rows.append(
                (
                    value,
                    option.xpath("./@data-slug").get() or "",
                    " ".join(option.xpath(".//text()").getall()).strip(),
                    group or "",
                )
            )
        return rows

    # ------------------------------------------------------------------ Marken

    def parse_brands(self, response):
        data = self.payload(response)
        brands = [
            {"id": int(value), "slug": slug or slugify(text), "name": text}
            for value, slug, text, _ in self.options(data["message"] if data else "")
        ]
        brands.sort(key=lambda item: item["name"].lower())
        self.logger.info("%s Marken fuer Typ %s", len(brands), self.vehicle_type)

        if self.mode == "brands:fetch":
            os.makedirs(os.path.dirname(self.brands_path), exist_ok=True)
            with open(self.brands_path, "w", encoding="utf-8") as handle:
                json.dump(brands, handle, ensure_ascii=False, indent=2)
            self.logger.info("Markenliste nach %s geschrieben", self.brands_path)
            return

        selected = [b for b in brands if matches_filter(self.brand_filter, b["slug"], b["name"])]
        if self.limit_brands:
            selected = selected[: self.limit_brands]
        if not selected:
            self.logger.warning("Keine Marke passt zum Filter %s", self.brand_filter)
        for brand in selected:
            yield from self.start_brand(brand)

    def start_brand(self, brand):
        key = brand["slug"]
        self.states[key] = {
            "pending": 1,  # Die Modell-Anfrage zaehlt mit
            "failed": 0,
            "engines_done": 0,
            "engines_queued": 0,
            "brand": {
                "brand_slug": brand["slug"],
                "brand_name": brand["name"],
                "file_slug": brand["slug"],
                "source_id": brand["id"],
                "vehicle_type": TYPE_LABELS[self.vehicle_type],
                "scraper_source": self.name,
                "scraper_type": self.vehicle_type,
                "scraped_at": datetime.now(timezone.utc).isoformat(timespec="seconds"),
                "models": [],
            },
            "models": {},
            "versions": {},
        }
        yield self.api(f"models/{self.fid}/{brand['id']}", self.parse_models, meta={"brand": brand, "key": key}, errback=self.on_error)

    # ------------------------------------------------------------------ Modelle / Generationen

    def parse_models(self, response):
        key = response.meta["key"]
        brand = response.meta["brand"]
        state = self.states[key]
        data = self.payload(response)
        rows = [r for r in self.options(data["message"] if data else "") if matches_filter(self.model_filter, r[1], r[2])]
        for value, slug, text, _ in rows:
            model = {"slug": slug or slugify(text), "name": text, "source_id": int(value), "versions": []}
            state["brand"]["models"].append(model)
            state["models"][value] = model
            state["pending"] += 1
            yield self.api(
                f"generations/{self.fid}/{value}",
                self.parse_generations,
                meta={"brand": brand, "key": key, "model": model},
            )
        yield from self.finish_request(key)

    def parse_generations(self, response):
        key = response.meta["key"]
        brand, model = response.meta["brand"], response.meta["model"]
        state = self.states[key]
        data = self.payload(response)
        rows = [r for r in self.options(data["message"] if data else "") if matches_filter(self.generation_filter, r[1], r[2])]
        for value, slug, text, _ in rows:
            year_from, year_to = None, None
            match = YEARS_RE.search(text)
            if match:
                year_from = int(match.group(1))
                year_to = int(match.group(2)) if match.group(2) else None
            version = {
                "slug": slug or slugify(text),
                "name": text,
                "source_id": int(value),
                "year_from": year_from,
                "year_to": year_to,
                "engines": [],
            }
            model["versions"].append(version)
            state["pending"] += 1
            yield self.api(
                f"engines/{self.fid}/{value}",
                self.parse_engines,
                meta={"brand": brand, "key": key, "model": model, "version": version},
            )
        yield from self.finish_request(key)

    def parse_engines(self, response):
        key = response.meta["key"]
        brand, model, version = response.meta["brand"], response.meta["model"], response.meta["version"]
        state = self.states[key]
        data = self.payload(response)
        rows = self.options(data["message"] if data else "")
        seen = set()
        for value, slug, text, group in rows:
            if self.limit_engines and state["engines_queued"] >= self.limit_engines:
                break
            state["engines_queued"] += 1
            engine_slug = slug or slugify(text)
            if engine_slug in seen:
                engine_slug = f"{engine_slug}-{value}"
            seen.add(engine_slug)
            state["pending"] += 1
            yield self.api(
                f"performance/{self.fid}/{brand['id']}/{model['source_id']}/{version['source_id']}/{value}",
                self.parse_performance,
                meta={
                    "brand": brand,
                    "key": key,
                    "version": version,
                    "engine_id": int(value),
                    "engine_slug": engine_slug,
                    "engine_text": text,
                    "fuel_group": group,
                },
            )
        yield from self.finish_request(key)

    # ------------------------------------------------------------------ Motor

    def parse_performance(self, response):
        key = response.meta["key"]
        version = response.meta["version"]
        state = self.states[key]
        data = self.payload(response)
        if data is not None:
            engine = self.build_engine(response.meta, data["message"])
            version["engines"].append(engine)
        else:
            state["failed"] += 1
        state["engines_done"] += 1
        yield from self.finish_request(key)

    def build_engine(self, meta, info):
        text = meta["engine_text"]
        fuel_raw = (info.get("engine_fuel") or meta["fuel_group"] or "").strip()
        fuel = FUEL_MAP.get(fuel_raw.lower(), fuel_raw or None)
        kw_match = KW_RE.search(text)
        original = {
            "name": "Original",
            "power_ps": to_int(info.get("power")),
            "torque_nm": to_int(info.get("torque")),
            "power_kw": int(kw_match.group(1)) if kw_match else None,
        }

        stages = []
        for index, row in enumerate(info.get("stages") or [], start=1):
            number = STAGE_NAME_RE.match(row.get("name") or "")
            stage_no = int(number.group(1)) if number else index
            plus = "+" if number and number.group(2) else ""
            stages.append(
                {
                    "slug": f"stage-{stage_no}{'-plus' if plus else ''}",
                    "name": f"Stage {stage_no}{plus}" if number else (row.get("name") or f"Stage {index}"),
                    "stage_id": stage_no,
                    "power_ps": to_int(row.get("power")),
                    "torque_nm": to_int(row.get("torque")),
                    "power_increase_ps": to_int(row.get("power_inc")),
                    "torque_increase_nm": to_int(row.get("torque_inc")),
                    "hardware_note": (row.get("mods") or "").strip() or None,
                    "dyno_chart": build_dyno_chart(info, row),
                }
            )

        engine = {
            "slug": meta["engine_slug"],
            "source_id": meta["engine_id"],
            "name": f"{text} - {fuel}" if fuel else text,
            "display_name": text,
            "fuel_type": fuel,
            "in_development": bool(info.get("engine_in_development")),
            "original": original,
            "specifications_de": {
                "hubraum": f"{info['engine_capacity']} cm³" if info.get("engine_capacity") else None,
                "zylinder": info.get("engine_cylinders"),
                "motorkennbuchstabe": (info.get("engine_code") or "").strip(),
                "motortyp": info.get("template_name"),
            },
            "read_methods": info.get("ecu_work_methods") or [],
            "controllers": self.build_controllers(info),
            "stages": stages,
            "options": [
                {"name": o.get("name"), "code": o.get("code"), "description": o.get("description")}
                for o in (info.get("engine_options") or [])
                if o.get("name")
            ],
            "dyno_template": {
                "name": info.get("template_name"),
                "rpm_values": info.get("template_rpm_values"),
                "power_percentage": info.get("template_hp_percentage"),
                "torque_percentage": info.get("template_nm_percentage"),
            },
        }
        photo = info.get("model_photo") or info.get("generation_photo")
        if photo:
            engine["image"] = photo
        return engine

    @staticmethod
    def build_controllers(info):
        """'Bosch M3.8.3 / Bosch ME7.5' -> nach Hersteller gruppiert; MCU zuerst, dann TCU."""
        tools = info.get("ecu_work_tools") or []
        groups = {}
        order = []
        for field, kind in (("engine_ecu", "MCU"), ("engine_tcu", "TCU")):
            for part in re.split(r"\s*/\s*|\s*;\s*", str(info.get(field) or "")):
                part = part.strip()
                if not part:
                    continue
                pieces = part.split(None, 1)
                manufacturer = pieces[0] if len(pieces) > 1 else part
                model = pieces[1] if len(pieces) > 1 else part
                if manufacturer not in groups:
                    groups[manufacturer] = []
                    order.append(manufacturer)
                if not any(item["model"] == model and item["ecu_type"] == kind for item in groups[manufacturer]):
                    groups[manufacturer].append({"model": model, "ecu_type": kind, "tools": list(tools)})
        return [{"manufacturer": m, "items": sorted(groups[m], key=lambda i: i["ecu_type"] != "MCU")} for m in order]

    # ------------------------------------------------------------------ Abschluss

    def on_error(self, failure):
        request = failure.request
        key = request.meta.get("key")
        self.logger.error("Anfrage fehlgeschlagen: %s (%s)", request.url, failure.value)
        if key in self.states:
            self.states[key]["failed"] += 1
            yield from self.finish_request(key)

    def finish_request(self, key):
        state = self.states[key]
        state["pending"] -= 1
        if state["pending"] == 0:
            self.write_brand(key)
        return iter(())

    def write_brand(self, key):
        state = self.states[key]
        brand = state["brand"]
        brand["models"] = [m for m in brand["models"] if any(v["engines"] for v in m["versions"])]
        for model in brand["models"]:
            model["versions"] = [v for v in model["versions"] if v["engines"]]
            model["version_count"] = len(model["versions"])
            for version in model["versions"]:
                version["engine_count"] = len(version["engines"])
        brand["model_count"] = len(brand["models"])
        brand["engine_count"] = sum(v["engine_count"] for m in brand["models"] for v in m["versions"])
        if brand["engine_count"] == 0:
            # Eine Marke ohne Motoren waere beim Import nur eine leere Marke; bestehende Dateien bleiben unveraendert.
            self.logger.warning("%s: keine Motoren gefunden, es wird keine Datei geschrieben.", brand["brand_name"])
            return
        brand["scrape_status"] = "complete" if state["failed"] == 0 else "partial"
        brand["failed_requests"] = state["failed"]
        if self.limit_engines or self.model_filter or self.generation_filter:
            brand["scrape_status"] = "filtered" if state["failed"] == 0 else "partial"

        os.makedirs(self.output_dir, exist_ok=True)
        target = os.path.join(self.output_dir, f"{key}.json")
        temp = f"{target}.tmp"
        with open(temp, "w", encoding="utf-8") as handle:
            json.dump(brand, handle, ensure_ascii=False, indent=2)
        os.replace(temp, target)
        self.logger.info(
            "%s: %s Modelle, %s Motoren, Status %s -> %s",
            brand["brand_name"], brand["model_count"], brand["engine_count"], brand["scrape_status"], target,
        )
