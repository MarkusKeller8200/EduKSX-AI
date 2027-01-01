# Übergabe an einen neuen Chat – EduKSX-AI

Stand: **2026-12-28** – Erste Fassung als Version 0.1.0.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-28)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende `KONZEPT-*.md`.

**Stand Code und CI**

- `main` enthält die erste Fassung (Pull Request #3, gemergt 2026-12-24).
- Version 0.1.0 (Auftrag vom 28.12.2026). Tag und Release legt `release.yml` nach dem Merge des Release-PR an.
- Nächster Meilenstein: «0.2.0 – Echtbetrieb mit Schweizer Anbieter» mit allen offenen Issues (#2, #4, #5, #11 bis #15, #32, #33, #39).
- Prüfen: `composer ci:check` (183 Tests). Die Pflichtprüfung heisst `ci`; `abbild` baut und startet das Docker-Image.
- Dependabot prüft seit #52 auch Composer, npm und Docker (vorher nur Actions). `eduksx/core` kommt als eigener Pull Request ohne
  Wartezeit; vor dem Merge Brüche und Migrationen in den Versionshinweisen prüfen. Status: Im Test.
- `eduksx/core` 0.19.0 ist übernommen, samt den Migrationen des Core. Status: Im Test.

**Offene Punkte**

| Punkt | Status |
| --- | --- |
| Test der ersten Fassung durch Projektverantwortliche:r (#10); läuft lokal auf Port 8092, `docker-lokal.ps1` auf Windows geprüft | Erledigt 🟢 |
| Einstellungen ohne API (Liste «Von Hand», Art «erledigen») im Browser gesetzt | Erledigt |
| Secret `BLUEPRINT_ADMIN_TOKEN` eingetragen | Erledigt |
| Repository-Einstellungen (Ruleset, Umgebungen, Actions) mit dem Workflow «Einstellungen anwenden» gesetzt | Erledigt |
| Werte für die Auslieferung in `blueprint.toml` (`APP_URL`, `DEPLOY_*`) und Secrets der Umgebung `produktion` eintragen, sobald ein Server feststeht | Offen |
| Datenschutz-Folgenabschätzung bzw. Vorabkontrolle (#2), Entwurf liegt vor | In Arbeit |
| Modelle pro Gruppe (#23), «Auto» und Zwecke (#24), eigene Favoriten (#25): Vorschläge aus den Issues übernommen | Erledigt 🟢 |
| Skript merkt sich den Port (#9), Datenexport und Einschränkung (#16), Nutzungslimit (#26) | Erledigt 🟢 |
| Aufheben durch das Schulpräsidium, Hinweis auf fällige Überprüfungen (#29) | Erledigt 🟢 |
| Transkription (#18): Diktate und Sitzungen; Ausgestaltung nach dem Vorschlag im Issue | Erledigt 🟢 |
| Aufnehmen direkt im Browser: EduKSX-Core sperrt das Mikrofon, [EduKSX-Core #531](https://github.com/MarkusKeller8200/EduKSX-Core/issues/531) | Offen |
| Anbieter, die Aufnahmen zeitversetzt umwandeln (Infomaniak laut Angabe Dritter): #32 | Offen |
| Anbieter wählen und prüfen (#13): Vergleich, Prüfliste und Anfrage in [ANBIETERPRUEFUNG](ANBIETERPRUEFUNG.md) | In Arbeit |
| Suchindex beim Schweizer Anbieter (#35): bestehende Sammlungen brauchen danach einmal «Neu indexieren» | Erledigt 🟢 |
| Rückfrage, bevor gefundene Abschnitte mit Personendaten an einen Anbieter gehen (#37) | Erledigt 🟢 |
| Verlauf vor dem Wechsel vom eigenen Server zu einem Anbieter prüfen (#39) | Im Test |
| Widerruf bei eingeschränktem Konto durch die Rolle «Datenschutz» (#33) | Im Test |
| Angeheftete Unterhaltungen höchstens ein Jahr; Nachweis der Dateien beim Anbieter im Sicherheitsprotokoll | Im Test |
| Anmeldung mit EduKSX-Ident (#12): Schritte in [BETRIEB](BETRIEB.md), Abschnitt 5; braucht Ident mit https | In Arbeit |
| Rechteübersicht, Sitemap und Modulwechsel (#15) | Im Test |
| Echtes Modell testen (#11): zuerst Ollama auf dem PC, Schritte in [BETRIEB](BETRIEB.md), Abschnitt 2; danach Infomaniak | Offen |
| EduKSX-UI 0.18.0 (#15): Stile, Modul-Symbole, eingeklappte Seitenleiste mit Kurzwort, «Speichern» erst nach einer Änderung | Im Test |
| Prüfpunkte vor dem Echtbetrieb (#14): KONZEPT-AI, Abschnitt 7 | Offen |
| Konformität (#4) und Fremdkomponenten (#5) prüfen | Offen |
| Branches `paket/eduksx-ui-0.15.0` bis `-0.17.0` löschen, nur nach Rückfrage | Offen |

**Abgelegte Dateien aus Chats:** keine

**Hinweise für die Arbeit**

- Token `BLUEPRINT_ADMIN_TOKEN` nie in zwei Chats gleichzeitig bearbeiten: GitHub speichert die ganze Repository-Liste,
  die spätere Änderung überschreibt die frühere. Danach immer die Liste kontrollieren.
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

### Sitzung 2026-12-28 – Entscheide per Kachel

- Entschieden: #11 zuerst Ollama, #39 nachfragen, #33 Rolle «Datenschutz» ohne Einblick, Angeheftete höchstens ein Jahr,
  Nachweis im Sicherheitsprotokoll, #13 Anfrage an zwei Anbieter, #12/#15 vorbereiten, Betriebsart «isoliert».
- Umgesetzt: #33, #39, Frist, Nachweis, Modulwechsel. Beim Test mit dem Test-Anbieter gefunden und behoben: Der Knopf «Mit
  EduKSX-Ident anmelden» führte auf eine Adresse, die es nicht gibt.

### Sitzung 2026-12-28 – Version 0.1.0

- Auftrag im Chat: erste Version, Issues im Test abhaken und schliessen. Geschlossen: #9, #10, #16, #18, #23 bis #26, #29, #35
  und #37. Der Meilenstein 0.1.0 enthält alle geschlossenen Issues.
- Offene Issues und solche ohne Version sind in 0.2.0 eingeplant. Bei #15 fehlt nur noch der Modulwechsel.
- Die Status in den Datenschutz-Dokumenten bleiben, bis die Nachprüfung erfolgt ist (#2, #14).

### Sitzung 2026-12-28 – Blueprint und EduKSX-UI

- Blueprint 0.17.0 kommt mit dem Update-PR #46. EduKSX-UI von 0.15.0 auf 0.18.0 angehoben (#15); die Pull Requests #42, #44
  und #45 des Workflows «Pakete aus Releases» sind damit überholt.
- Alle vier Stile sind freigegeben, Vorgabe Klassisch. Wer sie einschränken will, übergibt `styles` an `AppearanceButton`.

### Sitzung 2026-12-25 – Betriebsmodell und Suche

- Per Kachel entschieden: #13 (Schweizer Anbieter nach Nutzung) und #17 (Vektoren bleiben verschlüsselt). Anbieter aus
  öffentlichen Angaben verglichen; angefragt ist noch keiner.
- #35 umgesetzt: Suchindex beim freigegebenen Anbieter. #37 umgesetzt: Rückfrage bei gefundenen Personendaten.
- #15 teilweise umgesetzt: Rechteübersicht und Sitemap, EduKSX-UI 0.15.0. #17 und #19 geschlossen.

### Sitzung 2026-12-24 – Transkription

- Offene Fragen per Kachel: #19 (vorerst nein) und #18 (Diktate und Sitzungen, nach Inhalt getrennt) entschieden, #13 und
  #17 noch offen.
- Umgesetzt: #18. Datenschutzprüfung zuerst «nicht freigeben»; nach den
  Korrekturen «unbedenklich mit Auflagen». Offen sind die Auflagen 16 bis 19.

### Sitzung 2026-12-24 – Aufheben ohne zweite Person

- Umgesetzt: #29 nach E84 h, Vorschlag im Issue per Kachel freigegeben. Datenschutzprüfung «unbedenklich mit Auflagen».
- Ohne Klärung ist aus KONZEPT-AI, Abschnitt 8 nichts mehr machbar.

### Sitzung 2026-12-24 – Datenexport, Einschränkung, Nutzungslimit

- Umgesetzt: #9, #16 und #26 mit den Vorschlägen aus den Issues. Datenschutzprüfung: zuerst «nicht freigeben», nach den
  Korrekturen «unbedenklich mit Auflagen», siehe [DATENSCHUTZ-AUFLAGEN](DATENSCHUTZ-AUFLAGEN.md).
- Neu als Issue: #29. #9 ist mit PowerShell 7 geprüft, noch nicht mit Windows PowerShell 5.1.

### Sitzung 2026-12-24 – Modellwahl

- Auftrag im Chat: offene Punkte aus dem Konzept weiterführen. Umgesetzt: #23, #24 und #25 mit den Vorschlägen aus den
  Issues. Die Bestätigung dieser Vorschläge durch Projektverantwortliche:r steht aus.
- Als Nächstes ohne fremde Hilfe machbar: #9, #16 und #26. Eine Klärung brauchen #2, #13, #15, #17, #18 und #19, eine
  echte Umgebung #11 und #12.

### Sitzung 2026-12-24 – Vergleich mit Mammouth AI

- Modellwahl und Rechte von Mammouth AI angesehen. Vier Ideen als Issues mit `triage` angelegt (Auswahl per Kachel):
  #23 bis #26. Umgesetzt ist nichts, die Freigabe steht aus.

### Sitzung 2026-12-24 – Erste Fassung

- Blueprint angewendet, Anwendung, Tests, Docker-Image und Skript für den eigenen Rechner erstellt.
- Auftrag im Chat vom 24.12.2026 gilt als Freigabe der Umsetzung.

## Entscheide

Entscheid 2026-12-24: Die Bearbeitung eines Kontos schränkt eine eigene Rolle «Datenschutz» ein, nie die Administration.
Einschränken wirkt sofort, das Aufheben bestätigt eine zweite Person mit der Rolle.

Entscheid 2026-12-24: Fehlt die zweite Person, bestätigt das Schulpräsidium (E84 h). Fällige Überprüfungen meldet ein
Hinweis in der App, keine E-Mail.

Entscheid 2026-12-24: Lernende erhalten vorerst keinen Zugang; später prüfen (#19).

Entscheid 2026-12-24: Transkription für Diktate und Sitzungen. Gespräche über einzelne Personen nur auf dem eigenen Server,
Team-Sitzungen auch beim geprüften Schweizer Anbieter (#18).

Entscheid 2026-12-25: EduKSX-AI startet mit einem Schweizer Anbieter nach Nutzung, zuerst ohne Personendaten (#13).

Entscheid 2026-12-25: Die Vektoren der Wissenssammlungen bleiben verschlüsselt, kein pgvector (#17).

Entscheid 2026-12-25: Der Suchindex darf bei einem für die Stufe freigegebenen Schweizer Anbieter entstehen, «besonders
schützenswert» nie (#35).

Entscheid 2026-12-25: Enthalten gefundene Abschnitte mögliche Personendaten über der Stufe, fragt der Chat nach, bevor sie an
einen Anbieter gehen (#37).

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.
