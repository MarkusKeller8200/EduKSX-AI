# EduKSX-AI – Projektstand

> Stand 2026-12-28: Version 0.1.0, erste Fassung, von Projektverantwortliche:r abgenommen. Alle Muss-Anforderungen haben eine
> Umsetzung; nur mit simulierten Modellen geprüft, noch mit keinem echten (#11). Nicht für echte Personendaten freigegeben.

## Umgesetzt

| Bereich | Stand | Status | Konzept |
| --- | --- | --- | --- |
| Chat, Schutzstufen, Gateway | AI-F-01 bis 07, 12, 13; AI-NF-01, 02 | Erledigt 🟢 | [KONZEPT-AI](KONZEPT-AI.md) |
| Modellwahl | AI-F-24 bis 26: Modelle pro Gruppe, «Auto» und Zwecke, eigene Favoriten | Erledigt 🟢 | KONZEPT-AI |
| Wissen und Assistenten | AI-F-08 bis 11 | Erledigt 🟢 | KONZEPT-AI |
| Werkzeuge (MCP) | AI-F-14, nur lesend | Erledigt 🟢 | KONZEPT-AI |
| Verwaltung | AI-F-15 bis 22 | Erledigt 🟢 | KONZEPT-AI |
| Eigene Daten, Einschränkung | AI-F-27, 28, 30: ZIP «Meine Daten», Rollen «Datenschutz» und «Schulpräsidium» | Erledigt 🟢 | KONZEPT-AI |
| Nutzungslimit | AI-F-29, pro Person oder Gruppe | Erledigt 🟢 | KONZEPT-AI |
| Transkription | AI-F-23: Diktate und Sitzungen als Datei, nur mit simuliertem Modell geprüft | Erledigt 🟢 | KONZEPT-AI |
| Anmeldung | Passkey, Passwort mit zweitem Faktor; EduKSX-Ident mit dem Test-Anbieter geprüft, Modulwechsel | Im Test | KONZEPT-ANMELDUNG (Architektur) |
| API v1 | 12 Pfade, `openapi/ai-v1.json` | Im Test | API-Standard (Architektur) |
| Eigene Rollen und Rechte | `/konto/rechte` (RO29) | Erledigt 🟢 | KONZEPT-ROLLEN (Architektur) |
| Sitemap | `/sitemap`, `sitemap.xml`, `robots.txt` (Regeln S1 bis S7) | Erledigt 🟢 | KONZEPT-MODULVORLAGE (Architektur) |
| Docker | Image, `docker-lokal.ps1` | Erledigt 🟢 | [BETRIEB](BETRIEB.md) |

## Offen bzw. geplant

Die offenen Punkte mit Issue und Status stehen in [KONZEPT-AI](KONZEPT-AI.md), Abschnitt 8.

## Technik

- Laravel 13, Inertia mit React und TypeScript, `eduksx/core`, `@eduksx/ui`, PostgreSQL 18 (Schema `ai`).
- `app/Gateway`: Auswahl des Betriebsorts, Anfrage an das Modell, Schutz vor fremden Adressen, simuliertes Modell.
- `app/Chat`: Ablauf einer Nachricht, Aufbau der Eingabe, Erkennung möglicher Personendaten.
- `app/Transcription`: Umwandlung, Fristen und Informationstext für Teilnehmende.
- `app/Knowledge`: Text lesen, zerlegen, suchen. `app/Tools`: MCP und Websuche.
- `app/Access`: Datenexport und Einschränkung. `app/Chat/UsageLimits.php`: Nutzungslimit.
- `app/Data/AiSchema.php`: Beschreibung und Datenklasse jeder Spalte; Tests prüfen, dass nichts fehlt.
- Prüfen: `composer ci:check` (158 Tests, rund 45 Sekunden, braucht PostgreSQL mit der Datenbank `ai_test`).
