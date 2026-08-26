# Architektur

## Zustandsmodell

Kern ist die Lock-Datei `share/skimmer.lock` (Inhalt: Unix-Timestamp des letzten „Deaktivieren").

```
                 +-------------------+
                 |   Web-App (web)   |
                 |  Button: Pause    |
                 +--------+----------+
                          | schreibt Timestamp
                          v
              +-----------------------+
              | share/skimmer.lock    |
              +-----------+-----------+
                          | liest sekündlich
                          v
                 +-------------------+
                 |   Sync-Loop (sync) |
                 +--------+----------+
                          | REST-API
                          v
                 +-------------------+
                 |  Home Assistant   |
                 | switch.steckdose  |
                 +-------------------+
```

## Regeln des Sync-Loops (app/sync.php)

| Pause aktiv? (Timestamp >= jetzt − PAUSE_MINUTES) | Steckdose | Aktion |
| --- | --- | --- |
| ja | an | `turn_off` („Pause durchsetzen") |
| ja | aus | nichts |
| nein | aus | `turn_on` („Pause beendet / Sollzustand aktiv") |
| nein | an | nichts |

Folge: Wird die Steckdose während der Pause von außen (Zeitschaltung, Automatisierung, physisch) wieder eingeschaltet, schaltet der Loop sie innerhalb einer Sekunde erneut aus. Nach Ablauf der Pause wird die Pumpe zuverlässig wieder eingeschaltet, selbst wenn die App inzwischen geschlossen ist – der Zustand lebt im Container, nicht im Browser.

## Web-App (app/public)

- `ajax.php`, Aktion `status`: liest die Lock-Datei, liefert `active`, `timestamp` und `statusstring` („Bis HH:MM Uhr"). **Nimmt zusätzlich** Telemetrie des Clients entgegen (Zeit, Sichtbarkeit, Bildschirm, Zeitzone, IP), die unter `share/heartbeat.json` abgelegt wird – rein lokal, kein externer Aufruf.
- `ajax.php`, Aktion `toggle`: „Deaktivieren" schreibt den aktuellen Timestamp (Pause startet), „Aktivieren" setzt den Timestamp in die Vergangenheit (Pause endet sofort).
- `src/script.js`: fragt den Status sekündlich ab, färbt die Leiste unten (grün/gelb/rot, siehe README).
