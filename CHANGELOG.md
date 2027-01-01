# Changelog – EduKSX-AI

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- **Verlauf prüfen:** Geht eine Unterhaltung zum ersten Mal an einen Anbieter, fragt der Chat bei möglichen Personendaten
  im bisherigen Verlauf nach (#39).
- **Widerruf bei eingeschränktem Konto:** Widerruft jemand die Einwilligung zu einer Sitzung, löscht die Rolle
  «Datenschutz» die Aufnahme, ohne den Inhalt zu sehen (#33).
- **Modulwechsel** in der Kopfzeile mit der Liste aus EduKSX-Ident oder aus der Konfiguration (#15).
- **Nachweis:** Das Sicherheitsprotokoll zeigt, welche Datei an welchen Anbieter ging.

### Geändert

- **`eduksx/core` auf 0.19.0** (bisher 0.12.0-beta.12), mit vier Migrationen für Sicherheitsprotokoll, Anmeldung und
  eingeschränkte Bearbeitung. Sie laufen beim Start.
- **Angeheftete Unterhaltungen** werden ein Jahr nach der letzten Nachricht gelöscht. Die Liste zeigt das Datum 30 Tage
  vorher.

### Behoben

- «Mit EduKSX-Ident anmelden» führte auf eine Adresse, die es nicht gibt (#12).

### Sicherheit

- `vite-plus` 1.12.0 samt Vite-Alias behebt Sicherheitsmeldungen im Werkzeug für das Bauen der Oberfläche.
- `egulias/email-validator` 4.0.7 behebt zwei Sicherheitsmeldungen: eingeschleuste SMTP-Befehle und hohe Rechenlast durch präparierte Adressen.

## [0.1.0] – 2026-12-28

### In Kürze

EduKSX-AI ist ein KI-Assistent für die Schule. Sie können damit chatten, Dokumente befragen und Aufnahmen in Text umwandeln.
Die Schutzstufe bestimmt, wohin eine Anfrage gehen darf. Diese Version ist zum Ausprobieren: Verwenden Sie noch keine echten
Personendaten. Mit einem echten Sprachmodell ist sie noch nicht geprüft.

### Neu

- **Chat** mit laufend erscheinender Antwort, Abbrechen, neu erzeugen, Anhängen (PDF, Word, Excel, Text, Bild), Suche,
  Anheften und Rückmeldung. Betriebsort und Schutzstufe stehen bei jeder Antwort.
- **Schutzstufen:** Das Gateway lässt eine Anfrage nur an Betriebsorte, die für die Stufe freigegeben sind. Mögliche
  Personendaten werden vor dem Senden gemeldet.
- **Assistenten** mit Anweisungen, Modell, Wissen, Gesprächsanfängen, Freigabe, Export und Import.
- **Wissenssammlungen** mit Indexierung im Hintergrund und Quellenangaben in der Antwort. Der Suchindex entsteht auf dem
  eigenen Server oder bei einem Schweizer Anbieter, der für die Schutzstufe freigegeben ist (#35). Bevor gefundene Abschnitte
  mit möglichen Personendaten an einen Anbieter gehen, fragt der Chat nach (#37).
- **Modellwahl:** «Auto», nach Zweck (Text, Denken, Programmieren, Schnell) oder ein bestimmtes Modell. Eigene Favoriten
  mit Reihenfolge und ein eigenes Standardmodell unter «Meine Modelle» (#24, #25).
- **Modelle pro Gruppe:** Die Verwaltung kann ein Modell auf ausgewählte Gruppen beschränken. Alle anderen sehen es
  gesperrt, mit dem Grund (#23).
- **Meine Daten:** eigenes Konto, Unterhaltungen, Anhänge, Assistenten und Wissen als ZIP herunterladen (#16).
- **Einschränkung der Bearbeitung:** Die neue Rolle «Datenschutz» schränkt ein Konto sofort ein. Lesen und Herunterladen
  bleiben möglich, alles andere wird abgewiesen. Das Aufheben bestätigt eine zweite Person mit dieser Rolle (#16).
  Fehlt sie, bestätigt das Schulpräsidium. Fällige Überprüfungen und offene Anträge stehen auf der Startseite (#29).
- **Nutzungslimit** pro Person oder Gruppe in einem gleitenden Zeitfenster, mit Grund und Zeitpunkt, ab dem es
  weitergeht. Die Verwaltung sieht keinen Verbrauch (#26).
- **Transkription:** Eigene Diktate und Sitzungen in Text umwandeln, prüfen, herunterladen oder im Chat weiterbearbeiten.
  Sitzungen brauchen die bestätigte Einwilligung aller Teilnehmenden, eine Textvorlage dafür liegt bei. Gespräche über
  einzelne Personen laufen nur auf dem eigenen Server. Die Aufnahme wird gelöscht, sobald der Text vorliegt, der Text
  nach 30 Tagen (#18).
- **Werkzeuge** über das Model Context Protocol und Websuche (nur bei Stufe «öffentlich»).
- **Verwaltung** für Modelle, Betriebsorte, Werkzeuge, Rollen, Benutzer und Gruppen, Organisation, Datenschutz und
  Systemzustand.
- **Anmeldung** mit Passkey oder Passwort und zweitem Faktor, EduKSX-Ident vorbereitet.
- **Meine Rollen und Rechte:** eigene Rolle mit den Rechten, übrige Rollen und die Stelle, die sie vergibt (#15).
- **Sitemap** mit allen Seiten, Suche und Filter wie in den anderen Modulen (#15); Suchmaschinen sehen nur in
  Produktion die öffentlichen Seiten.
- **Erscheinungsbild:** Im Fenster «Erscheinungsbild» sind die Stile Klassisch, Campus, Bühne und Clay und passende
  Modul-Symbole wählbar, Vorgabe bleibt Klassisch. In Formularen ist «Speichern» erst nach einer Änderung aktiv
  (EduKSX-UI 0.18.0, #15).
- **API v1** mit OpenAPI-Beschreibung unter `/api/docs`.
- **Docker:** Image, `docker-lokal.ps1` für den eigenen Rechner (mit Einmal-Link für das eigene Konto in einer Datei; merkt sich den Port und meldet einen belegten vor dem Bauen, #9) und eine Vorführung mit erfundenen Daten.
