# Betrieb – EduKSX-AI

Stand: 2026-12-28 · Fassung 0.1.0 in Entwicklung. Das Image läuft auf dem eigenen Rechner; ein Betrieb mit echten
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

Test auf dem eigenen PC (#11), Angaben aus der Modellbibliothek von Ollama, hier nicht ausprobiert:

| Schritt | Status |
| --- | --- |
| Ollama installieren, dann `ollama pull gemma4:e4b` (Chat, ab 6.6 GB) und `ollama pull bge-m3` (Suchindex, 1.2 GB). Bei wenig Grafikspeicher `qwen3.5:4b` (3.4 GB) | Offen |
| Unter 24 GB Grafikspeicher ist der Kontext auf 4096 Tokens gekürzt: Umgebungsvariable `OLLAMA_CONTEXT_LENGTH=16384` setzen und Ollama neu starten | Offen |
| Betriebsort und beide Modelle wie oben anlegen; `bge-m3` mit dem Zweck «Suchindex» | Offen |
| Frage stellen, PDF anhängen, Sammlung mit einer Datei anlegen und dazu fragen; nur erfundene Daten | Offen |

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
| `EDUKSX_IDENT_ISSUER`, `EDUKSX_IDENT_CLIENT_ID`, `EDUKSX_FEDERATION_IDENT_SECRET` | Anmeldung mit EduKSX-Ident; ein, sobald Aussteller und Client-ID gesetzt sind |
| `EDUKSX_IDENT_URL` | Adresse von Ident für die Modulliste, falls sie vom Aussteller abweicht |
| `EDUKSX_ORGANIZATION_ID` | Kennung der Schule, gleich wie in Ident; sonst bleibt die Liste aus Ident leer. Vor dem ersten Start setzen |
| `EDUKSX_MODULES` | Modulwechsel ohne Ident, als JSON: `[{"module":"flow","name":"EduKSX-Flow","url":"https://flow.schule.example"}]` |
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

**Widerruf zu einer Sitzung:** Ist das Konto der hochladenden Person eingeschränkt, löscht die Rolle «Datenschutz» unter
«Eingeschränkte Konten» › «Widerruf». Nötig sind das Datum der Sitzung und die Geschäftsnummer.

**Rolle «Datenschutz»:** Zwei Personen die Rolle geben, bevor eine Einschränkung nötig wird. Neue Konten mit dieser Rolle
können Konten sofort einschränken, aber erst nach 7 Tagen aufheben. Fehlt die zweite Person, bestätigt die Rolle «Schulpräsidium». Auch sie früh vergeben: Ein neues Konto wartet
30 Tage, und nach jeder Änderung an der Rolle «Datenschutz» ist dieser Weg 30 Tage gesperrt.

## 5. EduKSX-Ident testen (#12, #15)

Ident braucht eine https-Adresse; mit `http://localhost` als Aussteller geht es nicht. EduKSX-AI darf dabei auf
`http://localhost:8092` laufen, wenn Ident diese Rücksprungadresse für den Test zulässt.

| Schritt | Erwartet | Status |
| --- | --- | --- |
| In Ident einen Client für `ai` anlegen, Rücksprung `<Adresse>/anmelden/extern/ident/rueck` | Client-ID und Geheimnis | Offen |
| Aussteller, Client-ID, Geheimnis und Kennung der Schule in `einstellungen.env` eintragen, Skript neu starten | Knopf «Mit EduKSX-Ident anmelden» | Offen |
| Zum ersten Mal mit Ident anmelden | einmalige Bestätigung mit E-Mail und Passwort des bestehenden Kontos | Offen |
| Abmelden, wieder mit Ident anmelden | direkt im Chat; oben rechts der Modulwechsel mit den Modulen aus Ident | Offen |
| Konto in der Verwaltung sperren, dann mit Ident anmelden | abgewiesen | Offen |
| Mit einer Person ohne Konto in EduKSX-AI anmelden | kein Konto entsteht, keine Anmeldung | Offen |

## 6. Offen vor dem Echtbetrieb

| Punkt | Status |
| --- | --- |
| Reverse Proxy mit TLS; Antworten dürfen dort nicht gepuffert werden, Uploads bis 55 MB zulassen | Offen |
| Sicherung und Wiederherstellung von Datenbank, Dateien und `APP_KEY` üben | Offen |
| Ordner `recordings` der Dateiablage von der Sicherung ausnehmen: Aufnahmen sind nach 24 Stunden gelöscht, in Sicherungen blieben sie länger | Offen |
| Überwachung (`/up`) anbinden | Offen |
| Server für die Modelle dimensionieren (AI-P-06) | Offen |
