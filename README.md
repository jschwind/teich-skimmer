# Teich-Skimmer

Web-App (PWA) zur Steuerung eines Teich-Skimmers über eine schaltbare Steckdose. Die App bietet einen Ein-Knopf-Betrieb: Skimmer deaktivieren pausiert die Pumpe für eine einstellbare Zeit (Standard 30 Minuten) und schaltet sie danach automatisch wieder ein.

Repo: <https://github.com/jschwind/teich-skimmer>

## Wie es funktioniert

Zwei Komponenten, ein gemeinsamer Zustand:

- **Web-App** (Docker, `web`): PWA mit Status-Karte und Pause-Button. Sie schreibt bei „deaktivieren" einen Zeitstempel in eine Lock-Datei (`share/skimmer.lock`).
- **Sync-Loop** (Docker, `sync`): Läuft sekündlich und setzt den Zustand gegen Home Assistant durch: Ist eine Pause aktiv und die Steckdose trotzdem an, wird sie ausgeschaltet. Ist die Pause abgelaufen und die Steckdose aus, wird sie eingeschaltet.

Dadurch ist es egal, wer die Steckdose zwischendurch schaltet (Handy, Automatisierung, physischer Knopf) – der Sollzustand aus der App gewinnt. Die Statusleiste unten zeigt den letzten erfolgreichen Datenabruf: **grün** = frisch, **gelb** = älter als 5 Minuten, **rot** = älter als 15 Minuten oder Fehler.

Ohne Netz zeigt die PWA eine **Offline-Ansicht**: App-Shell kommt aus dem Service-Worker-Cache, der letzte bekannte Status aus dem lokalen Speicher (mit Uhrzeit), alle Bedienelemente sind gesperrt. Sobald die Verbindung zurück ist, entsperrt die App von selbst und holt den aktuellen Stand.

Jede offene App meldet beim Status-Poll einen **Heartbeat** (Clientzeit, Sichtbarkeit, Bildschirmgröße, Zeitzone, IP) nach `share/heartbeat.json` im Volume – rein lokal zur Diagnose, es geht nichts nach außen. Wer das nicht will: Telemetrie-Block in `app/public/ajax.php` entfernen.

## Screenshots

<p align="center">
  <a href="docs/01-desktop.jpeg" target="_blank" rel="noopener"><img src="docs/01-desktop.jpeg" width="170" alt="App-Icon auf dem Homescreen" title="App auf dem Homescreen" /></a>
  <a href="docs/02-splashscreen.jpeg" target="_blank" rel="noopener"><img src="docs/02-splashscreen.jpeg" width="170" alt="Splashscreen beim App-Start" title="Splashscreen" /></a>
  <a href="docs/03-skimmer-active.jpeg" target="_blank" rel="noopener"><img src="docs/03-skimmer-active.jpeg" width="170" alt="Skimmer aktiv – Pumpe läuft" title="Skimmer aktiv" /></a>
  <a href="docs/04-skimmer-inactive.jpeg" target="_blank" rel="noopener"><img src="docs/04-skimmer-inactive.jpeg" width="170" alt="Skimmer inaktiv – Pause läuft" title="Skimmer inaktiv (Pause)" /></a>
  <a href="docs/05-offline.jpeg" target="_blank" rel="noopener"><img src="docs/05-offline.jpeg" width="170" alt="Offline-Ansicht mit letztem Stand" title="Offline-Ansicht" /></a>
</p>

*App auf dem Homescreen · Splashscreen · Skimmer aktiv · Skimmer inaktiv (Pause) · Offline-Ansicht*

## Voraussetzungen

- Docker inkl. `docker compose` (Docker Engine 20.10+, Compose v2) – auf einem beliebigen Linux-Server oder NAS
- Eine laufende Home-Assistant-Instanz im Netzwerk
- Eine über HA schaltbare Steckdose (z. B. Shelly, TP-Link, Zigbee-Steckdose), an der die Skimmer-Pumpe hängt
- Für die PWA-Installation auf dem Handy: HTTPS bzw. ein Reverse Proxy (siehe unten). Im reinen LAN mit `http://` funktioniert die App im Browser, nur „Zum Home-Bildschirm" verweigern manche Browser

## Installation (Docker-Variante)

```bash
git clone https://github.com/jschwind/teich-skimmer.git
cd teich-skimmer
cp .env.example .env
```

`.env` ausfüllen:

| Variable | Bedeutung | Beispiel |
| --- | --- | --- |
| `HA_URL` | URL der Home-Assistant-Instanz | `http://homeassistant.local:8123` |
| `HA_TOKEN` | Langzeit-Token (siehe unten) | `eyJhbGci...` |
| `SKIMMER_ENTITY_ID` | Entity-ID der Skimmer-Steckdose | `switch.steckdose_skimmer` |
| `PAUSE_MINUTES` | Dauer der Pause in Minuten (Standard 30) | `30` |
| `APP_TITLE` | Titel der Web-App | `Teich-Skimmer` |
| `PORT` | Port auf dem Host (Standard 8080) | `8080` |

Starten (baut das kleine Basis-Image beim ersten Mal automatisch):

```bash
docker compose up -d --build
```

Aufrufen: `http://<host>:8080/`

### Langzeit-Token in Home Assistant anlegen

1. HA öffnen, unten links auf das **Profil** klicken
2. Tab **Sicherheit**, ganz nach unten zu **Langzeit-Zugriffstoken**
3. **Token erstellen**, Namen vergeben (z. B. `teich-skimmer`), kopieren und in `.env` eintragen

Der Token läuft nicht ab und kann jederzeit im Profil widerrufen werden.

### Entity-ID herausfinden

HA -> **Entwicklerwerkzeuge** -> **Zustände**, Steckdose suchen, Entity-ID aus der ersten Spalte übernehmen (z. B. `switch.steckdose_skimmer`).

## Betrieb

- **Logs ansehen:** `docker compose logs -f web` bzw. `docker compose logs -f sync`
- **Neustart:** `docker compose restart`
- **Aktualisieren:** `git pull && docker compose up -d`
- **Status-LED der App:** Die Leiste unten bleibt gelb/rot, wenn HA nicht erreichbar ist oder Token/Entity falsch sind – zuerst `docker compose logs sync` prüfen

### HTTPS / Reverse Proxy (empfohlen für Handy-Nutzung)

PWA-Installation und Service Worker brauchen auf Handys eine sichere Verbindung. Üblich ist ein Reverse Proxy vor dem Stack, Beispiel für Caddy:

```
skimmer.example.com {
    reverse_proxy <host-ip>:8080
}
```

Mit einem Zertifikat (z. B. Let's Encrypt / Let's Encrypt DNS) ist die App dann unter `https://skimmer.example.com` als PWA installierbar. Alternativ reicht im eigenen Netz auch Tailscale mit seinem HTTPS-Zertifikat.

Hinweis: Die App hat **keine Anmeldung** – jeder, der die URL erreicht, kann den Skimmer pausieren. Für den Betrieb im eigenen Netzwerk ist das so gewollt; bei einem öffentlich erreichbaren Reverse Proxy sollte dieser eine Auth (z. B. Basic Auth, mTLS oder Access-Control) vor die App schalten.

## Dateien

```
teich-skimmer/
├── docker-compose.yml       # web + sync Services
├── Dockerfile               # Basis-Image, legt /share mit richtigen Rechten an
├── .env.example             # Vorlage für die Konfiguration
├── app/
│   ├── public/              # Web-App (PHP, statisch)
│   │   ├── index.php        # UI
│   │   ├── ajax.php         # Status/Toggle-API, Lock-Datei
│   │   ├── manifest.json    # PWA-Manifest
│   │   ├── sw.js            # Service Worker (Offline-Cache der App-Shell)
│   │   ├── icon-*.png       # App-Icons
│   │   └── src/             # style.css, script.js
│   ├── lib/ha.php           # HA-REST-Helper (curl)
│   └── sync.php             # Sync-Loop (setzt Sollzustand durch)
└── docs/
    ├── architektur.md       # Ablaufdiagramm/Details
    └── *.jpeg               # Screenshots (App, Splashscreen, Status, Offline)
```

## Fehlerbehebung

| Problem | Lösung |
| --- | --- |
| Leiste bleibt rot | `HA_URL`/`HA_TOKEN` prüfen, `docker compose logs sync` lesen |
| „Skimmer ist inaktiv" obwohl nie pausiert wurde | Reste in `share/skimmer.lock` – Datei kann geleert/gelöscht werden (`docker compose exec web sh -c ': > /share/skimmer.lock'`) |
| Änderungen an PHP/JS-Dateien wirken nicht | Browser-/SW-Cache: `$v` in `index.php` und `CACHE_NAME` in `sw.js` immer gemeinsam erhöhen; zusätzlich OPcache (2 s Revalidate) – kurz warten oder Container neu starten |
| PWA lässt sich nicht installieren | HTTPS nötig (Reverse Proxy), siehe oben |
| Pause endet nicht | Sync-Service läuft? `docker compose ps` – `sync` muss `Up` sein |

## Lizenz

MIT – siehe [LICENSE](LICENSE).
