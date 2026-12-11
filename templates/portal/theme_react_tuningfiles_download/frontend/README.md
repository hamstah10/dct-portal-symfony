# TuningFUX · Kundenportal für die Chiptuning-Datenbank

Eigenständiges React-/Vite-Frontend. Fahrzeugauswahl, Leistungsstufen, Pakete, Preise, Laufzeiten, Zugangsstatus und Buchungsbestätigungen werden von APIs geliefert. Kunden bleiben in der vorhandenen TuningFUX-Verwaltung. Das Frontend legt keine Benutzer oder Pakete selbst an.

## Lokal starten
Node.js 22+:
`npm ci`, dann `npm run demo`. Gehe zu http://127.0.0.1:5173. Melde dich mit `demo@tuningfux.example` an und öffne den im Demo-Portal angezeigten Testlink. Diese Möglichkeit existiert nur im lokalen Entwicklungsmodus.
Der Server startet nur lokal und verwendet ausdrücklich gekennzeichnete **Testdaten aus einer lokalen Demo-API**. Die Demo-Buchung liefert eine Musterrechnung zum Download und verschickt keine E-Mail. Sie verändert nur den Zustand dieses Demo-Prozesses. Neustart setzt ihn zurück. Es gibt keinen Rückfall auf Testdaten im Live-Build.

`npm test`: Adapter-Tests. `npm run build`: baut nur das Frontend nach `dist/`. `npm run preview`: prüft den Produktionsbuild ohne Demo.

## Live-Anbindung
Passe `public/portal-config.json` vor dem Build oder `dist/portal-config.json` am Webserver an. Alle API-Routen sind absichtlich leer. Ein produktiver Server muss Frontend und API-Zugänge unter **derselben öffentlichen Domain** ausliefern, z. B. mit den vorhandenen Symfony-Routen oder mit einem Reverse Proxy plus serverseitigem Adapter. Eine relative URL pro Feld, keine Secrets. Die Namen unten sind Konfigurationsfelder, **keine Behauptung über vorhandene produktive Endpunkte**.

| Feld | Erwarteter Vertrag |
| --- | --- |
| `session` | GET: `{ "authenticated": true, "displayName": "...", "csrfToken": "...", "billing":{"recipient":"Firma","lines":["Straße 1","12345 Ort"]} }` oder HTTP 401. Vorhandenes Bestandskunden-Login verwenden. |
| `loginRequest` | POST `{"email":"…" }`. Neutrale HTTP-202-Antwort für vorhandene und nicht vorhandene Adressen. Nur vorhandene Kunden erhalten den Bestätigungslink. Siehe Ablauf unten. |
| `packages` | GET: `{"packages":[{"id":"…","title":"…","description":"…","priceLabel":"…","durationLabel":"…","features":["…"],"bookable":true}]}`. Der Server liefert Preise inklusive gewünschter Währung/Darstellung, Kündigungs-/Laufzeittexte nach Bedarf als Beschreibung/Merkmale und das Buchungsrecht. |
| `access` | GET: `{"status":"inactive|pending|active|expired|revoked","validUntil":null,"invoiceApproval":"pending|confirmed","configuration":null}`. `configuration` wird erst nach Bestätigung mit Link geliefert (siehe unten). Ein Enddatum ist ISO-8601. |
| `bookings` | POST: `{"packageId":"…"}` mit `X-CSRF-Token` und `Idempotency-Key`. POST-Erfolg: Buchungsobjekt (siehe unten). GET auf denselben Pfad: `{"bookings":[…]}` mit den eigenen Buchungen, jüngste zuerst. Der Server leitet Kunde und Betrag selbst her. Die Buchung erfolgt auf Rechnung, ohne Online-Checkout im Frontend. |
| `demoVehicleBase` | API-Basis mit beschränkten Demodaten für angemeldete Kunden vor Freigabe. Gleicher Katalogvertrag wie bei `vehicleBase`, aber getrennte serverseitige Route und Datenauswahl. |
| `configurationOrigins` | Optionales Array exakter HTTPS-Origins für das bereits vorhandene Konfigurationsmodul auf anderer Domain. Relative Modulpfade auf der Portaldomain benötigen keine zusätzliche Origin. |
| `vehicleBase` | Basis für `types`, `brands/{typeId}`, `series/{brandId}`, `models/{seriesId}`, `engines/{modelId}`, `engine-details/{engineId}`. Entspricht den dokumentierten Katalogpfaden unter `/api/fahrzeugdatenbank`. Die UI nutzt `id` und `name`/ `label` sowie Motordaten und Stages (`horsepower`/`torque` bzw. `hp`/`nm`). Adapter bei abweichenden realen Antwortaufbauten gezielt ergänzen. |

Der serverseitige Fahrzeugzugang muss die Sitzung und die konkrete Kundenberechtigung auf **jedem** Abruf durchsetzen. Der dokumentierte gemeinsame Fahrzeugdaten-API-Schlüssel (Bearer-Token + `X-Token-Id`) bleibt ausschließlich am Server. Keine `VITE_*`-Variablen oder Browser-Web-Storage für Schlüssel. Ein Reverse Proxy, der nur einen globalen Token ergänzt, reicht nicht. Keine persönliche Antwort öffentlich cachen. HTTPS, vorhandene Cookie-/CSRF-Regeln und bestehende Mandantengrenzen beibehalten. Im Produktivsystem nie `demo: true` senden.

### Buchungsobjekt und Rechnung

Beispiel für POST-Erfolg und POST-Wiederholung mit identischem Idempotency-Key:

```json
{
  "id": "b_123",
  "status": "pending",
  "packageTitle": "Paket aus der API",
  "priceLabel": "49,00 €",
  "durationLabel": "30 Tage Laufzeit",
  "createdAt": "2026-12-11T12:00:00Z",
  "paymentStatus": "unpaid",
  "invoice": {
    "number": "RE-123",
    "pdfUrl": "/api/portal/rechnungen/b_123/pdf",
    "emailStatus": "sent"
  }
}
```

Der Server erstellt die Rechnung mit der Buchung und stellt ihr PDF mit dem ersten erfolgreichen POST bereit. Das PDF ist dieselbe Rechnung wie in der E-Mail. Der E-Mail-Versand erfolgt aus der Verwaltung an die dort hinterlegte E-Mail-Adresse, nicht aus dem Browser. `emailStatus`: `sent`, `queued`, `failed`. Nur bei `sent` steht im UI, dass die Verwaltung die Mail verschickt hat. Versand und Rechnungserstellung müssen auf Serverseite vor Duplikaten geschützt sein. Der PDF-Pfad muss auf derselben Domain liegen, für den angemeldeten Kunden autorisiert sein und `application/pdf` liefern; nirgends öffentlich cachen. Der Verlauf zeigt das gleiche PDF aus dem GET-Vertrag an. Die gezeigten Pfade und Zahlen sind Beispiele. `status: active` darf die API nur nach ihren Freischaltregeln setzen; der offene Rechnungsstatus aktiviert den Zugang nicht im Frontend.

## Ablauf vom Login bis zur Konfiguration

1. **E-Mail-Einstieg:** Login-Request prüft im Backend gegen bestehende Kunden. Weder Frontend noch API-Antwort verraten, ob eine Adresse existiert. Beschränke Anfragen pro Adresse und IP, verwende zeitlich begrenzte, einmalige Bestätigungslinks, blockiere fremde Origins und führe keine Authentifizierung allein anhand der eingegebenen Adresse durch. Die Bestätigungsroute setzt eine geschützte Session und leitet ins Portal zurück. Sitzung und Bestätigungslink werden vom vorhandenen Backend verarbeitet; der Demo-Link in der JSON-Antwort ist nur für die lokale Fixture erlaubt.
2. **Nach verifizierter Anmeldung:** Demo-API und Paket-API freigeben. Die vollständige Fahrzeugdaten-API bleibt bis zur Freischaltung gesperrt. Die Buchungsübersicht zeigt Preis, Laufzeit und, falls geliefert, vorhandene Rechnungsdaten. Buchungsidentität und Rechnungsanschrift werden durch die Verwaltung festgelegt.
3. **Auf Rechnung buchen:** Buchung und sofortigen Rechnungs-PDF-Link liefern; die Verwaltung mailt dieselbe Rechnung. Solange keine Admin-Bestätigung vorliegt, zeigt das Portal den offenen Status und keinen Konfigurationslink.
4. **Admin bestätigt die Rechnung:** Die vorhandene Verwaltung setzt `status: "active"` und `invoiceApproval: "confirmed"` und liefert `configuration: {"status":"ready","url":"/pfad-zur-vorhandenen-konfiguration","emailStatus":"sent"}`. Sie versendet einmalig die zweite E-Mail mit dem Link. Das Frontend zeigt danach denselben Link als „Paket konfigurieren“. `emailStatus: "sent"` nur nach bestätigtem Versand verwenden. Die Zielroute autorisiert den Kunden und sein Paket serverseitig; das UI ersetzt diese Prüfung nicht. Kein neues Konfigurationsmodul, kein neues Admin-Frontend.

Die Demo sendet keine E-Mails. Für Entwickler kann der lokale Testserver mit `DEMO_APPROVAL_KEY` gestartet werden; nur dann ist der Testendpunkt für eine simulierte Admin-Bestätigung aktiv. Er gehört nicht zum Produktionsbuild.

## Noch produktiv zu verifizieren
Reale Pfade und Beispielantworten für E-Mail-Login, Session, Demo, Pakete, Buchung, Rechnung und Zugangsstatus, sowie den Zielpfad des vorhandenen Konfigurationsmoduls. Der dokumentierte Fahrzeugdatenvertrag ist integriert, Live-Antworten wurden nicht abgefragt. Hier wurde ausschließlich der Demo-Vertrag verwendet.
