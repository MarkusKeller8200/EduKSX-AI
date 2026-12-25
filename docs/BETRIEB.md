# Betrieb – EduKSX-AI

Stand: 2026-12-24 · Fassung 0.1.0 in Entwicklung. Das Image läuft auf dem eigenen Rechner; ein Betrieb mit echten
Personendaten setzt die Prüfpunkte in [KONZEPT-AI](KONZEPT-AI.md), Abschnitt 7 voraus.

## 1. Auf dem eigenen Rechner

`docker-lokal.ps1` erledigt alles; die Parameter stehen am Anfang der Datei. Es entstehen:

| Was | Name |
| --- | --- |
| Anwendung | Container `eduksx-ai`, nur unter <http://localhost:8090> |
| Datenbank | Container `eduksx-ai-db` (PostgreSQL 18), von aussen nicht erreichbar |
| Daten | Volumes `eduksx-ai-daten` und `eduksx-ai-db`, bleiben bei jedem Update |
| Kopie des Codes und Einstellungen | `%LOCALAPPDATA%\eduksx-ai-docker` |

Beim ersten Aufruf entsteht das Konto `administration@schule.example` (anders mit `-AdminMail`). Der Link zum Setzen des
Passworts gilt 72 Stunden und einmal. Er steht in `%LOCALAPPDATA%\eduksx-ai-docker\einmal-link.url`; ein Doppelklick
öffnet ihn. Ist er verbraucht oder abgelaufen, erstellt `-NeuerLink` einen neuen und setzt Passwort und zweiten Faktor
des Kontos zurück. Ein Passwort speichert das Skript nie.

**Port:** Vorgabe ist 8090, anders mit `-Port`. Nach einem erfolgreichen Start merkt sich das Skript den Port in
`%LOCALAPPDATA%\eduksx-ai-docker\port.txt`. Ist er belegt, meldet es das vor dem Bauen und nennt einen freien.

Den Schlüssel der Anwendung erzeugt der erste Start; er liegt im Volume `eduksx-ai-daten`.

## 2. Ein Modell anbinden

**Ollama auf demselben Rechner:** In der Vorgabe ist `host.docker.internal:11434` als interne Adresse erlaubt.

1. In der Verwaltung unter «Betriebsorte» einen internen Server mit der Adresse `http://host.docker.internal:11434/v1`
   anlegen, freigeben, einschalten und «Verbindung testen».
2. Unter «Modelle» das Modell mit der Kennung aus `ollama list` anlegen, dem Betriebsort zuordnen und einschalten.
3. Das Modell als Standard der gewünschten Schutzstufen setzen.

**Anbieter mit Zugangsschlüssel:** Der Schlüssel steht nie in der Datenbank. In `einstellungen.env` die Zeile
`AI_SECRET_INFOMANIAK=…` ergänzen, das Skript erneut starten und beim Betriebsort den Verweis `INFOMANIAK` eintragen.
Aktivieren lässt sich ein externer Betriebsort erst mit abgeschlossenem Vertrag und Freigabe.

## 3. Umgebungsvariablen

| Variable | Bedeutung |
| --- | --- |
| `APP_ENV`, `APP_URL` | In Produktion `production` und die https-Adresse |
| `APP_KEY` | Verschlüsselt Unterhaltungen, Dateien und Suchindex. In Produktion Pflicht. **Geht er verloren, sind die Inhalte verloren.** Getrennt von der Datenbank sichern |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | PostgreSQL 18; Tabellen im Schema `ai` |
| `AI_ROLE` | `web`, `worker`, `scheduler` oder `alles` |
| `AI_INTERNAL_HOSTS` | Erlaubte Adressen im eigenen Netz, mit Komma getrennt. Alle anderen internen Adressen sind gesperrt |
| `AI_SECRET_<VERWEIS>` | Zugangsschlüssel eines Betriebsorts oder Werkzeugs |
| `AI_LEGAL_OPERATOR`, `AI_LEGAL_CONTACT`, `AI_LEGAL_PRIVACY_CONTACT` | Angaben für Impressum und Datenschutzerklärung |
| `DB_QUEUE_RETRY_AFTER` | Im Image 660. Länger als der längste Auftrag (600 Sekunden), sonst läuft er doppelt |
| `AI_TIMEOUT_TRANSCRIPTION` | Höchstdauer einer Umwandlung in Sekunden, Vorgabe 540 |
| `AI_DEMO` | Vorführung; in Produktion bricht der Start damit ab |

`APP_KEY`, `DB_PASSWORD` und `AI_SECRET_…` lassen sich auch als Datei übergeben: Name mit `_FILE` und dem Pfad.

## 4. Aufgaben

| Aufgabe | Wann |
| --- | --- |
| Suchindex neuer Dateien | sofort, Rolle `worker` |
| Betriebsorte prüfen | alle 15 Minuten, Rolle `scheduler` |
| Aufnahmen in Text umwandeln, danach Aufnahme löschen | sofort, Rolle `worker` |
| Liegen gebliebene Aufnahmen löschen | stündlich, Rolle `scheduler` |
| Löschfristen (`ai:loeschfristen`, mit `--vorschau` nur zählen) | täglich 03:15 |
| Abgelaufene Zähler des Nutzungslimits und Reste abgebrochener Exporte löschen | stündlich |

Erstes Konto der Administration: `php artisan ai:erster-admin name@schule.example`. Der Link gilt 72 Stunden und einmal.

**Transkription:** Unter «Modelle» ein Modell mit dem Zweck «Transkription» (zum Beispiel Whisper) einem Betriebsort zuordnen
und einschalten. Der Betriebsort braucht die OpenAI-kompatible Schnittstelle `/audio/transcriptions` und muss den Text
direkt zurückgeben. Anbieter, die nur eine Auftragsnummer liefern, gehen noch nicht. Die Rollen `worker` und `scheduler`
müssen laufen, sonst wird die Frist von 24 Stunden für Aufnahmen nicht eingehalten.

**Rolle «Datenschutz»:** Zwei Personen die Rolle geben, bevor eine Einschränkung nötig wird. Neue Konten mit dieser Rolle
können Konten sofort einschränken, aber erst nach 7 Tagen aufheben. Fehlt die zweite Person, bestätigt die Rolle «Schulpräsidium». Auch sie früh vergeben: Ein neues Konto wartet
30 Tage, und nach jeder Änderung an der Rolle «Datenschutz» ist dieser Weg 30 Tage gesperrt.

## 5. Offen vor dem Echtbetrieb

| Punkt | Status |
| --- | --- |
| Reverse Proxy mit TLS; Antworten dürfen dort nicht gepuffert werden, Uploads bis 55 MB zulassen | Offen |
| Sicherung und Wiederherstellung von Datenbank, Dateien und `APP_KEY` üben | Offen |
| Ordner `recordings` der Dateiablage von der Sicherung ausnehmen: Aufnahmen sind nach 24 Stunden gelöscht, in Sicherungen blieben sie länger | Offen |
| Überwachung (`/up`) anbinden | Offen |
| Server für die Modelle dimensionieren (AI-P-06) | Offen |
