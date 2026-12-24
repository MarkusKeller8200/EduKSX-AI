# EduKSX-AI – Projektstand

> Stand 2026-12-24: Die erste Fassung ist umgesetzt und wartet auf den Test durch Projektverantwortliche:r. Noch kein
> Release. Alle Muss-Anforderungen haben eine Umsetzung; nur mit simulierten Modellen geprüft, noch mit keinem echten.

## Umgesetzt

| Bereich | Stand | Status | Konzept |
| --- | --- | --- | --- |
| Chat, Schutzstufen, Gateway | AI-F-01 bis 07, 12, 13; AI-NF-01, 02 | Im Test | [KONZEPT-AI](KONZEPT-AI.md) |
| Wissen und Assistenten | AI-F-08 bis 11 | Im Test | KONZEPT-AI |
| Werkzeuge (MCP) | AI-F-14, nur lesend | Im Test | KONZEPT-AI |
| Verwaltung | AI-F-15 bis 22 | Im Test | KONZEPT-AI |
| Anmeldung | Passkey, Passwort mit zweitem Faktor; EduKSX-Ident vorbereitet | Im Test | KONZEPT-ANMELDUNG (Architektur) |
| API v1 | 12 Pfade, `openapi/ai-v1.json` | Im Test | API-Standard (Architektur) |
| Docker | Image, `docker-lokal.ps1` | Im Test | [BETRIEB](BETRIEB.md) |

## Offen bzw. geplant

| Punkt | Status |
| --- | --- |
| Test mit einem echten Modell (Ollama, vLLM oder Anbieter) | Offen |
| Anmeldung mit einem echten EduKSX-Ident | Offen |
| Betriebsmodell (AI6), Lernende (AI8), Icon (AI9), pgvector (AI7) | Offen |
| Transkription (AI-F-23, KANN) | Offen |
| Export «Meine Daten», Einschränkung der Bearbeitung | Offen |
| Prüfpunkte vor dem Echtbetrieb (KONZEPT-AI, Abschnitt 7) | Offen |

## Technik

- Laravel 13, Inertia mit React und TypeScript, `eduksx/core`, `@eduksx/ui`, PostgreSQL 18 (Schema `ai`).
- `app/Gateway`: Auswahl des Betriebsorts, Anfrage an das Modell, Schutz vor fremden Adressen, simuliertes Modell.
- `app/Chat`: Ablauf einer Nachricht, Aufbau der Eingabe, Erkennung möglicher Personendaten.
- `app/Knowledge`: Text lesen, zerlegen, suchen. `app/Tools`: MCP und Websuche.
- `app/Data/AiSchema.php`: Beschreibung und Datenklasse jeder Spalte; Tests prüfen, dass nichts fehlt.
- Prüfen: `composer ci:check` (88 Tests, rund 15 Sekunden, braucht PostgreSQL mit der Datenbank `ai_test`).
