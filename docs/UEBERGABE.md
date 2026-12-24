# Übergabe an einen neuen Chat – EduKSX-AI

Stand: **2026-12-24** – Erste Fassung umgesetzt, Pull Request als Entwurf offen, noch kein Release.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-24)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende `KONZEPT-*.md`.

**Stand Code und CI**

- `main` enthält nur das Konzept. Die Umsetzung liegt auf `claude/project-thread-v1xfw9`.
- Kein Release. Das erste nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check` (88 Tests). Die Pflichtprüfung heisst `ci`; `abbild` baut und startet das Docker-Image.

**Offene Punkte**

| Punkt | Status |
| --- | --- |
| Test der ersten Fassung durch Projektverantwortliche:r mit `docker-lokal.ps1` | Offen |
| Repository-Einstellungen des Blueprints (Ruleset, Umgebungen, Actions) von Hand anwenden | Offen |
| Issue «Datenschutz: DSFA bzw. Vorabkontrolle klären» | Offen |
| Übrige Punkte: PROJEKTSTAND › «Offen bzw. geplant» | Offen |

**Abgelegte Dateien aus Chats:** keine

**Hinweise für die Arbeit**

- Vorführung: `AI_DEMO=true` und `APP_ENV=local`; Anmeldung per Klick, Antworten simuliert.
- Im Test löst Laravel `CommandStarting` nicht aus; `tests/TestCase.php` legt das Schema `ai` deshalb selbst an.
- Abbrechen und Fortschritt laufen über die Guzzle-Option `progress`; eigene curl-Optionen dafür lehnt Guzzle ab.
- `docker-lokal.ps1` braucht UTF-8 mit BOM, sonst zeigt Windows PowerShell 5.1 Umlaute falsch.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-24 – Erste Fassung

- Blueprint angewendet, Anwendung, Tests, Docker-Image und Skript für den eigenen Rechner erstellt.
- Auftrag im Chat vom 24.12.2026 gilt als Freigabe der Umsetzung.

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.
