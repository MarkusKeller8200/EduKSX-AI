# Konzept: EduKSX-AI – Interne KI

Stand: 2026-12-28 · Modulschlüssel `ai` (noch im Modulregister einzutragen) · Status: **ENTWURF, erste Fassung veröffentlicht (0.1.0)** · Verantwortlich: Markus Keller

**Verbindlichkeit** (nach [KONZEPT-VORLAGE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-VORLAGE.md)): **BESCHLOSSEN** = Vorgabe von Markus Keller mit Datum,
**EMPFOHLEN** = Vorschlag, **OFFEN** = vor der Umsetzung zu entscheiden, **ZU PRÜFEN** = Recht, Technik, Lizenz oder Kosten klären.
Der **Status** nennt den Stand der Arbeit: Offen, In Arbeit, Im Test, Erledigt. Ein Konzept ist keine Freigabe: Umgesetzt wird
erst, was als Issue mit `_1 bereit` freigegeben ist.

## 1. Ziel

EduKSX-AI ist die interne KI-Plattform der Schule: Chat, Assistenten und Wissenssammlungen in einer Oberfläche, wie man sie von
bekannten KI-Assistenten kennt. Die Modelle sind offen und laufen auf einem eigenen KI-Server oder bei einem geprüften Schweizer
Anbieter. Jede Unterhaltung, jeder Assistent und jede Sammlung hat eine Schutzstufe; Anfragen gehen nur an Betriebsorte, die dafür
freigegeben sind.

**Nichtziele:** kein Training und keine Feinabstimmung eigener Modelle, kein Betrieb der GPU-Hardware, keine Bild- und
Videoerzeugung, keine Nutzung durch Lernende ohne eigenes Konzept (Rolle vorbereitet, aber ausgeschaltet).

## 2. Ablauf

1. **Chat öffnen** und Modell wählen. Gesperrte Modelle nennen den Grund.
2. **Schutzstufe prüfen.** Erkennt die Plattform mögliche Personendaten, schlägt sie vor dem Senden eine höhere Stufe vor.
3. **Anfrage senden.** Das Gateway wählt den ersten freigegebenen Betriebsort, der diese Stufe bearbeiten darf, den internen Server
   zuerst. Gibt es keinen, wird die Anfrage abgewiesen.
4. **Antwort lesen.** Sie erscheint laufend, nennt den Betriebsort und bei Wissenssammlungen die Quellen (Datei und Stelle).

Dazu kommen Assistenten (Anweisungen, Modell, Wissen, Freigabe), Wissenssammlungen, Werkzeuge über MCP und eine Verwaltung für
Modelle, Betriebsorte, Rollen, Datenschutz und Systemzustand.

### Schutzstufen (AI4)

| Stufe | Beispiele | Datenklasse (DB B2) | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| öffentlich | Texte der Website, Gesetze | öffentlich | öffentlich |
| intern | interne Abläufe ohne Personen | intern | intern |
| vertraulich | Personendaten, vertrauliche Geschäfte | personenbezogen | intern |
| besonders schützenswert | Gesundheit, Sonderpädagogik, Massnahmen | besonders schützenswert | vertraulich |

EduKSX-AI stuft Personendaten damit strenger ein als der Kanton. «Besonders schützenswert» läuft nur auf dem internen Server.
Websuche gibt es nur bei «öffentlich». Welche Stufe ein externer Anbieter bearbeiten darf, legt die Datenschutzprüfung fest.
Zugangsdaten und Schlüssel gehören in keine Stufe und nie in den Chat.

## 3. Entscheide

| Nr. | Frage | Entscheid | Verbindlichkeit | Status |
| --- | --- | --- | --- | --- |
| AI1 | Name | EduKSX-AI, Untertitel «Interne KI» | BESCHLOSSEN 23.11.2026 | Erledigt 🟢 |
| AI2 | Modelle und Orte | offene Modelle (Apertus, Qwen, DeepSeek, GLM, Kimi …) auf eigenem Server oder in geschützter Schweizer Cloud; Schweizer Anbieter nur nach Datenschutzprüfung | BESCHLOSSEN 23.11.2026 | Erledigt 🟢 |
| AI3 | Namen im Produkt | Modelle und öffentlich angebotene Schweizer Anbieter dürfen genannt und verlinkt werden | BESCHLOSSEN 23.11.2026 | Erledigt 🟢 |
| AI4 | Schutzstufen | vier Stufen wie im Prototyp, Zuordnung nach Abschnitt 2 | BESCHLOSSEN 24.12.2026 (Kachel); Zuordnung EMPFOHLEN | Erledigt 🟢 |
| AI5 | Anbindung externer KI-Anbieter | eigenes Gateway in EduKSX-AI als Ausnahme zur Regel «Fremdsysteme mit Personendaten nur über Connectors» (#134), weil Antworten laufend übertragen und die Schutzstufe je Anfrage geprüft wird; in EduKSX-Architektur nachzuführen | BESCHLOSSEN 24.12.2026 (Kachel) | Offen |
| AI6 | Betriebsmodell | Start mit einem Schweizer Anbieter nach Nutzung, zuerst ohne Personendaten; ein eigener Server kann später dazukommen und bleibt für «besonders schützenswert» nötig. Vergleich und Prüfliste: [ANBIETERPRUEFUNG](ANBIETERPRUEFUNG.md) | BESCHLOSSEN 25.12.2026 (Kachel) | In Arbeit |
| AI7 | Technik | umgesetzt: eigenes Gateway in PHP (OpenAI-kompatibel, ohne weiteren Dienst); Suche ohne pgvector, weil die Vektoren verschlüsselt sind (trägt einige Tausend Abschnitte). Die Vektoren bleiben verschlüsselt, pgvector kommt nicht: 2'000 Abschnitte brauchen rund 0,4 bis 1,1 Sekunden. vLLM erst mit einem eigenen Server | BESCHLOSSEN 25.12.2026 (Kachel, Verschlüsselung) | Im Test |
| AI8 | Zugang für Lernende | vorerst nein, später prüfen; die Rolle bleibt vorbereitet und gesperrt. Vor einer Prüfung nötig: Betrieb für Mitarbeitende erprobt, eigenes Konzept (Alter, Aufsicht, Lehrmittel), eigene Folgenabschätzung und Vorabkontrolle, Information der Eltern ([Datenschutzbeauftragte ZH](https://www.datenschutz.ch/tb/2023/einsatz-von-ki-in-schulen)) | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| AI9 | Icon | EduKSX-UI enthält ab 0.13.0 ein eigenes Icon «ai»; EduKSX-AI verwendet es | EMPFOHLEN | Im Test |

## 4. Abgleich mit EduKSX-Architektur

| Stand im Prototyp | Gilt für dieses Konzept | Grundlage | Status |
| --- | --- | --- | --- |
| Modulschlüssel `ai` verwendet | Schlüssel ist im Modulregister noch nicht vergeben; Eintrag beantragt | [REGISTER-MODULE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/REGISTER-MODULE.md) | Offen |
| Vier Stufen Schutzbedarf | bleiben, mit Zuordnung zu Datenklassen und Kanton | Kachel 24.12.2026, DZ1 | Erledigt 🟢 |
| Eigenes Gateway zu externen Anbietern | bleibt als Ausnahme nach AI5 | Kachel 24.12.2026 | Erledigt 🟢 |
| Anmeldung nur über EduKSX-Ident, keine lokalen Konten | Lokales Login ist Standard in jedem Modul, Erwachsene mit Passkey (AN1, AN13); vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12); Ident ist ein weiterer Anbieter | [KONZEPT-ANMELDUNG](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ANMELDUNG.md) | Erledigt 🟢 |
| Personen, Organisation und Schuljahre aus EduKSX-Core | `core` ist nur eine Bibliothek ohne Daten. Personen, Klassen und Schuljahr führt `connect`, Konten und Rollen `ident`. Bis `connect` produktiv ist, darf ein eigenständiges Modul Stammdaten befristet selbst führen, mit `platform_id` | [MODULE-UEBERSICHT](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/MODULE-UEBERSICHT.md), #135 | Erledigt 🟢 |
| PostgreSQL 16, DB-Standard 1.3, API-Standard 1.2 | PHP 8.5, Laravel 13, Inertia/React/TypeScript, Node 26, PostgreSQL 18; DB-Standard 1.6 und API-Standard 1.4 (Stand 20.12.2026). SQL und OpenAPI des Prototyps sind vor der Übernahme daran anzugleichen | [KONZEPT-STACK](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-STACK.md) | Erledigt 🟢 |
| Eigene Oberflächen-Bausteine des Prototyps | Bausteine und Farben aus `@eduksx/ui` (DS32, DS34) | [KONZEPT-DESIGN](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DESIGN.md) | Erledigt 🟢 |

**Verhältnis zu «Fragen (KI)» in EduKSX-Codex:** Codex beantwortet Fragen zu öffentlichen Rechtstexten, jede Person mit eigenem
Schlüssel, auch bei Anbietern ausserhalb der Schweiz. Für EduKSX-AI gilt das nicht: Hier werden interne Daten bearbeitet. Codex
und Glossary werden in EduKSX-AI als Werkzeuge über MCP genutzt.

## 5. Anforderungen

### 5.1 Fachlich

| ID | Anforderung | Priorität | Herkunft im Prototyp | Status |
| --- | --- | --- | --- | --- |
| AI-F-01 | Chat mit fortlaufender Antwort (Ereignisstrom), Abbrechen, Neu erzeugen, Kopieren; Antworten mit Markdown. | MUSS | Chat | Erledigt 🟢 |
| AI-F-02 | Unterhaltungen: Liste nach Zeit gruppiert, Suche im Titel und Inhalt, Anheften, Umbenennen, Löschen. | MUSS | Chat › Liste | Erledigt 🟢 |
| AI-F-03 | Modellwahl je Unterhaltung; nur Modelle mit zulässigem Betriebsort wählbar, gesperrte mit Grund. | MUSS | Chat › Modell | Erledigt 🟢 |
| AI-F-04 | Schutzstufe je Unterhaltung (öffentlich, intern, vertraulich, besonders schützenswert); Wechsel prüft Modell und Wissen. | MUSS (BESCHLOSSEN, AI4) | Chat › Schutzbedarf | Erledigt 🟢 |
| AI-F-05 | Anzeige des Betriebsorts bei jeder Unterhaltung und Antwort (intern bzw. Anbieter und Standort). | MUSS | Chat › Betriebsort | Erledigt 🟢 |
| AI-F-06 | Prüfung auf mögliche Personendaten vor dem Senden mit Vorschlag, den Schutzbedarf zu erhöhen. | MUSS | Dialog «Mögliche Personendaten», auch für gefundene Abschnitte bei einem Anbieter (#37) | Erledigt 🟢 |
| AI-F-07 | Dateien anhängen (PDF, Word, Excel, Text, Bild bei Modellen mit Bildverständnis). | MUSS | Anhang | Erledigt 🟢 |
| AI-F-08 | Wissenssammlungen: Dateien hochladen, Indexierung im Hintergrund, Status je Datei, Schutzbedarf, Freigabe. | MUSS | Wissen | Erledigt 🟢 |
| AI-F-09 | Antworten mit Wissen nennen ihre Quellen (Datei und Stelle). | MUSS | Quellen | Erledigt 🟢 |
| AI-F-10 | Assistenten mit Anweisungen, Modell, Wissen, Schutzbedarf, Gesprächsanfängen und Freigabe (nur ich, Gruppen, Organisation). | MUSS | Assistenten | Erledigt 🟢 |
| AI-F-11 | Assistenten exportieren und importieren (JSON «eduksx-ai-assistant/1», ohne Wissen und Freigabe). | SOLL | Exportieren/Importieren | Erledigt 🟢 |
| AI-F-12 | Rückmeldung je Antwort (hilfreich/nicht hilfreich mit Grund und freiwilliger Bemerkung). | SOLL | Daumen | Erledigt 🟢 |
| AI-F-13 | Websuche nur bei Schutzbedarf «öffentlich» und wenn eingeschaltet. | MUSS | Websuche | Erledigt 🟢 |
| AI-F-14 | Werkzeuge über das Model Context Protocol, u. a. EduKSX-Codex (Rechtssammlung) und EduKSX-Glossary; je Werkzeug «zulässig bis». | SOLL | Werkzeuge | Erledigt 🟢 |
| AI-F-15 | Modellkatalog: Kennung, Herkunft, Lizenz, Grösse, Kontext, Fähigkeiten, Betriebsorte; neue Modelle ausgeschaltet. | MUSS | Verwaltung › Modelle | Erledigt 🟢 |
| AI-F-16 | Standardmodell je Schutzbedarf. | MUSS | Verwaltung › Modelle | Erledigt 🟢 |
| AI-F-17 | Betriebsorte mit Art, Standort, Schnittstelle, Nachweisen, CLOUD Act, Vertrag (ADV), Freigabe und «zulässig bis»; Verbindung testen. | MUSS | Verwaltung › Betriebsorte | Erledigt 🟢 |
| AI-F-18 | Rollen mit Rechtematrix; Administration fest. | MUSS | Verwaltung › Rollen & Rechte | Erledigt 🟢 |
| AI-F-19 | Personen (aus EduKSX-Ident) mit Rolle, Gruppen und Sperre; Gruppen für Freigaben. | MUSS | Verwaltung › Benutzer & Gruppen | Erledigt 🟢 |
| AI-F-20 | Organisationsangaben und Hinweis an das Modell (Ton, Schreibweise), jeder Unterhaltung vorangestellt. | SOLL | Verwaltung › Organisation | Erledigt 🟢 |
| AI-F-21 | Datenschutzregeln: Aufbewahrung 1–365 Tage, Schutzbedarf neuer Unterhaltungen, Protokollierung nur Metadaten, Personendaten-Prüfung. | MUSS | Verwaltung › Datenschutz | Erledigt 🟢 |
| AI-F-22 | Systemzustand: Erreichbarkeit und Antwortzeit je Betriebsort, GPU-Auslastung eigener Hardware, Suchindex, Nutzung je Modell, Rückmeldungen. | SOLL | Verwaltung › Systemzustand | Erledigt 🟢 |
| AI-F-24 | Modelle auf Gruppen beschränken, zusätzlich zur Schutzstufe (#23). | SOLL (EMPFOHLEN) | neu, Vergleich Mammouth AI | Erledigt 🟢 |
| AI-F-25 | Wahl nach Zweck oder «Auto» nach festen Regeln (#24). | SOLL (EMPFOHLEN) | neu, Vergleich Mammouth AI | Erledigt 🟢 |
| AI-F-26 | Eigene Favoriten und eigenes Standardmodell (#25). | SOLL (EMPFOHLEN) | neu, Vergleich Mammouth AI | Erledigt 🟢 |
| AI-F-27 | Eigene Daten als ZIP herunterladen (#16). | MUSS (Architektur) | neu | Erledigt 🟢 |
| AI-F-28 | Bearbeitung eines Kontos einschränken, Rolle «Datenschutz», Aufheben zu zweit (#16). | MUSS (Architektur, E84) | neu | Erledigt 🟢 |
| AI-F-29 | Nutzungslimit pro Person oder Gruppe im gleitenden Zeitfenster (#26). | SOLL (EMPFOHLEN) | neu, Vergleich Mammouth AI | Erledigt 🟢 |
| AI-F-30 | Aufheben durch das Schulpräsidium, wenn die zweite Person fehlt; Hinweis auf fällige Überprüfungen (#29). | MUSS (Architektur, E84 h) | neu | Erledigt 🟢 |
| AI-F-23 | Transkription (Sprache zu Text) für Sitzungen und Diktate. | SOLL (Entscheid 24.12.2026) | Seite «Transkription» | Erledigt 🟢 |

### 5.2 Nicht fachlich

| ID | Anforderung | Priorität | Status |
| --- | --- | --- | --- |
| AI-NF-01 | Anfragen an Modelle nur über ein internes Gateway mit OpenAI-kompatibler Schnittstelle; Anbieter austauschbar. | MUSS | Im Test |
| AI-NF-02 | Weiterleitung erzwingt den Schutzbedarf serverseitig (nicht nur in der Oberfläche): kein zulässiger Ort → Anfrage abgewiesen. | MUSS | Im Test |
| AI-NF-03 | Eingaben werden bei keinem Anbieter gespeichert oder zum Training verwendet (vertraglich, ADV). | MUSS | Offen |
| AI-NF-04 | Suchindex, Dateien und Unterhaltungen in der Schweiz (Objektspeicher verschlüsselt). | MUSS | In Arbeit |
| AI-NF-05 | Protokoll nur mit Metadaten, nie mit Inhalten; Löschung nach Aufbewahrungsfrist. | MUSS | Im Test |
| AI-NF-06 | Erste Zeichen einer Antwort auf dem internen Server < 2 s (Modell bis 70 Mrd. Parameter). | SOLL | Offen |
| AI-NF-07 | Zugangsschlüssel der Anbieter nur im Tresor; in der Datenbank nur Verweise. | MUSS | Im Test |
| AI-NF-08 | Barrierefreiheit nach WCAG 2.1 AA, Bedienung per Tastatur (Enter senden, Umschalt+Enter Zeile). | MUSS | Im Test |

«Schutzbedarf» in den Tabellen meint die Schutzstufe aus Abschnitt 2.

## 6. Umsetzung

- **Weiterleitung:** erster aktiver, freigegebener Betriebsort des Modells mit `max_protection_level ≥ Schutzstufe`, interner
  Server zuerst. Der Server erzwingt die Regel, nicht nur die Oberfläche. Für Werkzeuge gilt dieselbe Regel.
- **Interner Server:** Inferenz mit vLLM, Schnittstelle wie bei OpenAI.
- **Wissen:** Dateien in Abschnitte zerlegen, Einbettung auf dem internen Server, Suche in PostgreSQL. Ohne internen Server
  darf ein Schweizer Anbieter den Suchindex rechnen, der für die Schutzstufe der Sammlung freigegeben ist (#35, BESCHLOSSEN
  25.12.2026); «besonders schützenswert» bleibt intern. Die Sammlung nennt den Anbieter vor dem Hochladen. Abschnitte mit
  möglichen Personendaten über der Stufe kommen dort nicht in den Suchindex. Findet die Suche sie trotzdem und schreibt ein
  Anbieter die Antwort, fragt der Chat vorher nach: Stufe erhöhen, weglassen oder bewusst senden (#37, BESCHLOSSEN 25.12.2026). Die Frage selbst
  geht nach ihrer eigenen Prüfung für die Suche nur an den Ort, der auch die Antwort schreibt, also schon vor dieser Rückfrage.
- **Antworten** als Ereignisstrom (`delta`, `sources`, `done`).
- **Tabellen** (Schema `ai`): `ai_settings`, `roles`, `role_permissions`, `user_accounts`, `user_groups`, `user_group_members`,
  `inference_endpoints`, `endpoint_checks`, `models`, `model_groups`, `model_preferences`, `model_capabilities`, `model_deployments`, `default_models`, `tools`,
  `knowledge_collections`, `knowledge_files`, `knowledge_chunks`, `assistants`, `assistant_collections`, `group_shares`,
  `favorites`, `conversations`, `conversation_collections`, `messages`, `message_attachments`, `message_sources`, `usage_events`,
  `usage_counters`, `processing_restrictions`.
  Unterhaltungen sind persönlich; Dateien liegen im Objektspeicher.
- **API:** `/api/v1/me/conversations`, `/api/v1/org/assistants`, `/api/v1/org/knowledge-collections` und die Verwaltung.

### Rechte

| Recht (Scopes) | Administration | Wissensredaktion | Mitarbeitende | Lernende (optional) |
|---|---|---|---|---|
| Chat – `ai:conversations.*`, `ai:messages.write` | ✓ | ✓ | ✓ | ✓ (nur freigegebene Assistenten) |
| Assistenten/Wissen erstellen – `ai:assistants.write`, `ai:knowledge.write` | ✓ | ✓ | ✓ (eigene) | – |
| Für Gruppen/Organisation freigeben | ✓ | ✓ | – | – |
| Vertrauliche Daten verarbeiten | ✓ | ✓ | ✓ | – |
| Verwaltung – `ai:{models,endpoints,tools,roles,groups,settings,status}.admin` | ✓ | – | – | – |

Die feste Rolle «Datenschutz» (Entscheid 24.12.2026) hat als einzige das Recht `ai:accounts.restrict_processing`. Die
Administration kann es weder selbst erhalten noch einer anderen Rolle geben. Dasselbe gilt für `ai:accounts.confirm_lift`
der festen Rolle «Schulpräsidium» (#29). Vollständige Tabelle:
[ROLLEN-RECHTE](ROLLEN-RECHTE.md).

### Schnittstellen

| Partner | Richtung | Inhalt |
|---|---|---|
| Interner KI-Server (vLLM) | ↔ | Chat, Einbettung, Transkription (OpenAI-kompatibel) |
| Schweizer Anbieter (Inferenz-API bzw. GPU) | ↔ | Chat für freigegebene Schutzbedarfsstufen |
| EduKSX-Ident | ← | Personen, Gruppen, Anmeldung (OIDC) |
| EduKSX-Codex, EduKSX-Glossary, EduKSX-Flow | ↔ | Werkzeuge über MCP |
| EduKSX-Sign | → | Entwurf aus dem Chat in die persönliche Ablage übernehmen (später) |

### Modelle (Stand 23.11.2026, vor dem Einsatz neu prüfen)

| Modell | Herkunft | Quelle |
|---|---|---|
| Apertus 1.5 (8B, 70B) | Swiss AI Initiative (ETH Zürich, EPFL, CSCS) | <https://huggingface.co/swiss-ai> |
| Qwen3.5 / Qwen3 Embedding | Qwen (Alibaba) | <https://huggingface.co/Qwen> |
| DeepSeek V4.1 Flash | DeepSeek | <https://huggingface.co/deepseek-ai> |
| GLM-5.2 | Z.ai (Zhipu) | <https://huggingface.co/zai-org> |
| Kimi K3 | Moonshot AI | <https://huggingface.co/moonshotai> |
| gpt-oss 120B, Whisper large-v3 | OpenAI (offene Gewichte) | <https://huggingface.co/openai> |

### Schweizer Anbieter (Stand 23.11.2026, Datenschutzprüfung der Schule steht aus)

Übersicht: [Vergleich KI-Anbieter Schweiz (openstream)](https://www.openstream.ch/vergleich-ki-anbieter-schweiz/).
Angaben laut Anbieter bzw. Vergleich; die Datenschutzprüfung der Schule steht aus.

| Anbieter | Art | Standort laut Anbieter | Im Prototyp |
|---|---|---|---|
| [Infomaniak](https://www.infomaniak.com) | Inferenz-API, OpenAI-kompatibel | Genf | freigegeben bis «vertraulich» (Beispiel) |
| [PHOENIQS](https://www.phoeniqs.com) | Inferenz-API (u. a. Apertus 70B) | Arlesheim BL | in Prüfung |
| [Swisscom Swiss AI Platform](https://www.swisscom.ch) | Inferenz-API | Schweiz | in Prüfung |
| [Safe Swiss Cloud](https://www.safeswisscloud.ch) | Inferenz-API | Zürich | in Prüfung |
| [Exoscale](https://www.exoscale.com) | dedizierte Inferenz (Zone CH) | Genf, Zürich | in Prüfung |
| [cloudscale.ch](https://www.cloudscale.ch) | GPU-Server, Modell selbst betrieben | Rümlang ZH, Lupfig AG | freigegeben bis «vertraulich» (Beispiel) |
| [MAIA](https://www.getmaia.ai/de/) | KI-Plattform (SaaS) | EU | abgelehnt als Betriebsort: Hosting EU, Komplettplattform |

Hyperscaler mit Rechenzentren in Zürich und Genf unterstehen laut Vergleich dem US CLOUD Act und sind deshalb
nicht aufgeführt.

«Freigegeben» in dieser Tabelle ist nur ein Beispiel aus dem Prototyp, keine Freigabe durch die Schule.

### Stand der ersten Fassung (24.12.2026)

Der Auftrag vom 24.12.2026 im Chat gilt als Freigabe für die Umsetzung. Diese Punkte weichen vom Konzept ab oder präzisieren es:

| Punkt | Umsetzung | Verbindlichkeit | Status |
| --- | --- | --- | --- |
| Betriebsart | isoliert, eine Schule je Instanz; `organization_id` ist in allen Tabellen vorhanden | BESCHLOSSEN 28.12.2026 | Erledigt 🟢 |
| Konten | Tabelle heisst `users` statt `user_accounts`, damit die Anmeldung aus EduKSX-Core passt | EMPFOHLEN | Im Test |
| Verschlüsselung | Unterhaltungen, Dateien und Suchindex sind mit dem Schlüssel der Anwendung verschlüsselt; die Suche liest sie im Speicher | EMPFOHLEN | Im Test |
| Aufbewahrung | angeheftete Unterhaltungen bleiben höchstens 365 Tage nach der letzten Nachricht; die Liste zeigt das Datum 30 Tage vorher | BESCHLOSSEN 28.12.2026 (Kachel) | Im Test |
| Werkzeuge (MCP) | nur lesende Werkzeuge, eine Runde je Antwort und nie zusammen mit Dokumenten, Wissen oder Websuche | EMPFOHLEN | Im Test |
| Einstufung | sobald eine Unterhaltung Nachrichten hat, lässt sich die Stufe nur noch erhöhen | EMPFOHLEN | Im Test |
| Modelle pro Gruppe (#23) | eine Gruppe genügt; ohne Beschränkung für alle offen; wird die letzte Gruppe gelöscht, bleibt das Modell gesperrt; Assistenten mit einem gesperrten Modell sind sichtbar, aber gesperrt mit Grund | EMPFOHLEN | Im Test |
| «Auto» und Zwecke (#24) | feste Regeln, keine Auswertung des Inhalts: Schutzstufe und Gruppe, Fähigkeit, bei Bildern Bildverständnis, dann eigenes Standardmodell, Standardmodell der Verwaltung, erstes nach Namen. Bei Assistenten mit festem Modell gilt dieses | EMPFOHLEN | Im Test |
| Einschränkung (#16) | gilt je Konto und sofort; Lesen, Herunterladen und Sperren bleiben möglich. Eigene Umsetzung nach E84, bis EduKSX-Core sie für Module anbietet | EMPFOHLEN | Im Test |
| Wartefrist (#16) | Nach Anlegen, Rollenwechsel oder Zurücksetzen gilt 7 Tage: nichts aufheben, überprüfen oder ablehnen und keine Konten der Rollen «Administration» und «Datenschutz» einschränken. Sonst könnte die Administration die Trennung mit eigenen Konten umgehen | EMPFOHLEN | Im Test |
| Weg über das Schulpräsidium (E84 h, #29) | bestätigt nur, wenn ausser der antragstellenden Person niemand mit der Rolle «Datenschutz» handeln kann; 30 Tage gesperrt, nachdem jemand diese Rolle verloren hat, gesperrt, gelöscht, zurückgesetzt oder eingeschränkt wurde; 30 Tage Wartefrist für ein neues Konto. Sieht nur Geschäftsnummer und Datum | BESCHLOSSEN (Architektur) | Im Test |
| Fällige Überprüfung (#29) | Hinweis auf der Startseite für die Rolle «Datenschutz», 30 Tage später auch für das Schulpräsidium, ohne E-Mail | Entscheid 24.12.2026 | Im Test |
| Nutzungslimit (#26) | gezählt werden nur Tokens je Person und Viertelstunde, solange ein Limit gilt. Verbrauch sieht nur die Person selbst. Ein Gruppenlimit wirkt erst ab 5 nicht gesperrten Mitgliedern, sonst verriete es einzelne Personen | EMPFOHLEN | Im Test |
| Transkription (AI-F-23) | Diktate und Sitzungen, Sitzungen nur mit bestätigter Einwilligung aller. Gespräche über einzelne Personen gelten fest als «besonders schützenswert» (eigener Server), Team-Sitzungen gehen bis «vertraulich» auch an einen geprüften Schweizer Anbieter | BESCHLOSSEN 24.12.2026 | Im Test |
| Transkription, Ablauf (#18) | Aufnahme gelöscht, sobald der Text vorliegt, spätestens nach 24 Stunden; Text nach 30 Tagen. Der Chat verwendet den Text, ohne ihn zu kopieren; solche Unterhaltungen lassen sich nicht anheften. Löschen nimmt Aufnahme, Text und Unterhaltungen mit. Wechselt der Betriebsort, braucht es eine neue Einwilligung. Keine Erkennung, wer spricht | EMPFOHLEN | Im Test |
| Widerruf bei eingeschränktem Konto (#33) | die Rolle «Datenschutz» löscht die Sitzung mit frischem zweitem Faktor. Sie sucht mit Datum und Geschäftsnummer in den 14 Tagen ab der Sitzung und sieht nur Zeitpunkt und Zustand, nie Titel oder Text; jede Suche steht im Sicherheitsprotokoll. Wartefrist 7 Tage wie beim Aufheben | BESCHLOSSEN 28.12.2026 (Kachel), Ausgestaltung EMPFOHLEN | Im Test |
| Verlauf bei einem neuen Anbieter (#39) | geprüft wird, was dieser Anbieter noch nicht erhalten hat, samt Anhängen und Text der Aufnahme. Die Zustimmung gilt nur für den angezeigten Anbieter. Bilder lassen sich nicht prüfen | BESCHLOSSEN 28.12.2026 (Kachel) | Im Test |
| Nachweis der Dateien beim Anbieter | Eintrag `knowledge.sent_to_provider` im Sicherheitsprotokoll vor dem Senden: Kennung der Datei und des Betriebsorts, Schutzstufe, kein Dateiname; Frist 5 Jahre | BESCHLOSSEN 28.12.2026 (Kachel), Frist EMPFOHLEN | Im Test |
| Modulwechsel (#15) | Liste aus EduKSX-Ident bei der Anmeldung, sonst `EDUKSX_MODULES`; ohne Module kein Knopf. Nur https-Adressen | BESCHLOSSEN 28.12.2026 (Kachel) | Im Test |
| Aufnehmen im Browser | EduKSX-Core sperrt das Mikrofon auf allen Seiten; bis dahin Hochladen einer Datei ([EduKSX-Core #531](https://github.com/MarkusKeller8200/EduKSX-Core/issues/531)) | ZU PRÜFEN | Offen |
| Rolle Lernende (AI8) | vorbereitet, nicht zuweisbar | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |

## 7. Prüfpunkte vor dem Echtbetrieb

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| AI-P-01 | Datenschutz-Folgenabschätzung bzw. Vorabkontrolle mit der zuständigen Datenschutzstelle; Einordnung der Schutzbedarfsstufen nach ISMS der Schule. | Datenschutz | Offen |
| AI-P-02 | Je Anbieter: Vertrag zur Auftragsdatenbearbeitung, Datenstandort Schweiz, keine Speicherung/kein Training, Unterauftragnehmer, CLOUD-Act-Frage schriftlich geklärt. | Recht | Offen |
| AI-P-03 | Lizenz jedes Modells geprüft (kommerzielle bzw. öffentliche Nutzung, Einschränkungen eigener Lizenzen). | Recht | Offen |
| AI-P-04 | Weiterleitung nach Schutzbedarf serverseitig getestet (auch direkte API-Aufrufe, Assistent mit tieferem Schutzbedarf, Wechsel mitten in der Unterhaltung). | Sicherheit | Im Test |
| AI-P-05 | Personendaten-Prüfung mit Testsätzen (AHV-Nummer, Geburtsdatum, Gesundheitsangaben) und Fehlalarm-Quote gemessen. | Tests | In Arbeit |
| AI-P-06 | Hardware des internen Servers für die gewählten Modelle dimensioniert (GPU-Speicher, gleichzeitige Nutzende, Antwortzeit). | Betrieb | Offen |
| AI-P-07 | Protokoll enthält keine Inhalte (Stichprobe Gateway-, Server- und Anbieterprotokolle). | Datenschutz | In Arbeit |
| AI-P-08 | Löschung nach Aufbewahrungsfrist inkl. Anhängen und Suchindex nachgewiesen. | Datenschutz | In Arbeit |
| AI-P-09 | Werkzeuge (MCP) nur mit Rechten der angemeldeten Person; Anweisungen aus Dokumenten und Websuche können keine Werkzeuge auslösen (Prompt-Injection-Test). | Sicherheit | In Arbeit |
| AI-P-10 | Gateway, vLLM und Oberflächen-Komponenten in `third-party.json` mit Lizenz und Pflege eingetragen. | Betrieb | In Arbeit |

Gemeinsame Prüfpunkte aller Module:

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| G-01 | Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nach IDG Kanton Zürich geprüft; Verzeichnis der Bearbeitungstätigkeiten nachgeführt. | Datenschutz | In Arbeit |
| G-02 | ISDS-Konzept (Schutzbedarf, Massnahmen) erstellt; Personendaten nur so viele wie nötig (Datenminimierung). | Datenschutz | Offen |
| G-03 | Datenhaltung und Sicherungen in der Schweiz; Auftragsbearbeitungsvertrag mit dem Betreiber. | Datenschutz | Offen |
| G-04 | Aufbewahrungs- und Löschfristen je Tabelle festgelegt (Archivgesetz, Personalrecht), Löschung bzw. Anonymisierung automatisiert. | Datenschutz | In Arbeit |
| G-05 | Anmeldung nach KONZEPT-ANMELDUNG umgesetzt: Passkey für Erwachsene (AN13), vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12), Ident als weiterer Anbieter; zwei Notfallkonten. | Sicherheit | In Arbeit |
| G-06 | Mandantentrennung technisch durchgesetzt (Row-Level-Security o. ä.) und mit Tests über zwei Mandanten belegt. | Sicherheit | Offen |
| G-07 | Rechte-Matrix umgesetzt und je Rolle automatisiert getestet (positiv und negativ). | Sicherheit | Im Test |
| G-08 | Änderungsprotokoll (wer, wann, alt/neu) für alle fachlichen Tabellen; Protokolle manipulationssicher und mit Frist. | Sicherheit | In Arbeit |
| G-09 | Sicherheitsprüfung (OWASP ASVS Stufe 2, Penetrationstest) ohne offene hohe Befunde; CodeQL und Abhängigkeitsprüfung grün. | Sicherheit | Offen |
| G-10 | OpenAPI-Beschreibung vollständig, Konformitätstests gegen die laufende API grün (Fehlerformat, ETag/If-Match, Seiten). | Schnittstellen | In Arbeit |
| G-11 | Ereignisse an andere Module beschrieben, mit Wiederholung bei Ausfall und Idempotenz. | Schnittstellen | Offen |
| G-12 | Barrierefreiheit WCAG 2.1 AA geprüft (Tastatur, Screenreader, Kontrast, Status nicht nur über Farbe). | Bedienung | In Arbeit |
| G-13 | Auftritt nach CI MarKusSXCH; keine Fremd-/Herstellernamen; Begriffe über EduKSX-Glossary. | Bedienung | Offen |
| G-14 | Sicherung und Wiederherstellung getestet; RTO/RPO dokumentiert und eingehalten. | Betrieb | Offen |
| G-15 | Überwachung (Verfügbarkeit, Fehler, Laufzeiten) ohne Personendaten in Protokollen; Betriebshandbuch vorhanden. | Betrieb | In Arbeit |
| G-16 | Datenübernahme aus Prototyp bzw. Altsystem getestet; Testdaten des Prototyps nicht in der Produktion. | Betrieb | Offen |
| G-17 | Abnahme durch Projektverantwortliche:r mit Pilotschule; Schulung und Hilfetexte bereit. | Abnahme | Offen |

## 8. Offene Punkte

| Punkt | Issue | Verbindlichkeit | Status |
| --- | --- | --- | --- |
| Erste Fassung testen | [#10](https://github.com/MarkusKeller8200/EduKSX-AI/issues/10) | Auftrag 24.12.2026 | Erledigt 🟢 |
| Echtes Sprachmodell anbinden und testen, zuerst mit Ollama auf dem PC ([Betrieb](BETRIEB.md), Abschnitt 2) | [#11](https://github.com/MarkusKeller8200/EduKSX-AI/issues/11) | BESCHLOSSEN 28.12.2026 (Kachel) | Offen |
| Anmeldung mit EduKSX-Ident testen; mit dem Test-Anbieter aus EduKSX-Core geprüft, Schritte mit echtem Ident in [Betrieb](BETRIEB.md), Abschnitt 5 | [#12](https://github.com/MarkusKeller8200/EduKSX-AI/issues/12) | BESCHLOSSEN 28.12.2026 (Kachel) | In Arbeit |
| Betriebsmodell und Kosten (AI6), Anbieterprüfung: Vertrag, Standort, kein Training, CLOUD Act | [#13](https://github.com/MarkusKeller8200/EduKSX-AI/issues/13) | Betriebsmodell BESCHLOSSEN 25.12.2026, Anbieter OFFEN | In Arbeit |
| Prüfpunkte vor dem Echtbetrieb (Abschnitt 7) | [#14](https://github.com/MarkusKeller8200/EduKSX-AI/issues/14) | OFFEN | Offen |
| Folgenabschätzung bzw. Vorabkontrolle nach IDG vor dem Echtbetrieb (DZ8) | [#2](https://github.com/MarkusKeller8200/EduKSX-AI/issues/2) | BESCHLOSSEN (Architektur) | In Arbeit |
| Rechteübersicht, Sitemap und Modulwechsel aus EduKSX-UI | [#15](https://github.com/MarkusKeller8200/EduKSX-AI/issues/15) | BESCHLOSSEN (Architektur) | Im Test |
| Datenexport und Einschränkung der Bearbeitung | [#16](https://github.com/MarkusKeller8200/EduKSX-AI/issues/16) | BESCHLOSSEN (Architektur) | Erledigt 🟢 |
| pgvector für grosse Bestände (AI7) | [#17](https://github.com/MarkusKeller8200/EduKSX-AI/issues/17) | BESCHLOSSEN 25.12.2026: nein, Vektoren bleiben verschlüsselt | Erledigt 🟢 |
| Suchindex beim Schweizer Anbieter | [#35](https://github.com/MarkusKeller8200/EduKSX-AI/issues/35) | BESCHLOSSEN 25.12.2026 (Kachel) | Erledigt 🟢 |
| Gefundene Abschnitte mit Personendaten bei einem Anbieter | [#37](https://github.com/MarkusKeller8200/EduKSX-AI/issues/37) | BESCHLOSSEN 25.12.2026 (Kachel): nachfragen | Erledigt 🟢 |
| Verlauf vor dem Wechsel zu einem Anbieter prüfen | [#39](https://github.com/MarkusKeller8200/EduKSX-AI/issues/39) | BESCHLOSSEN 28.12.2026 (Kachel): prüfen und nachfragen | Im Test |
| Widerruf bei einem eingeschränkten Konto | [#33](https://github.com/MarkusKeller8200/EduKSX-AI/issues/33) | BESCHLOSSEN 28.12.2026 (Kachel): Rolle «Datenschutz», ohne Einblick | Im Test |
| Transkription (AI-F-23) | [#18](https://github.com/MarkusKeller8200/EduKSX-AI/issues/18) | BESCHLOSSEN 24.12.2026, Ausgestaltung EMPFOHLEN | Erledigt 🟢 |
| Zugang für Lernende (AI8) | [#19](https://github.com/MarkusKeller8200/EduKSX-AI/issues/19) | BESCHLOSSEN 24.12.2026: vorerst nein | Erledigt 🟢 |
| Modelle pro Gruppe freigeben | [#23](https://github.com/MarkusKeller8200/EduKSX-AI/issues/23) | EMPFOHLEN | Erledigt 🟢 |
| Modell nach Zweck wählen, mit «Auto» als Vorgabe | [#24](https://github.com/MarkusKeller8200/EduKSX-AI/issues/24) | EMPFOHLEN | Erledigt 🟢 |
| Eigene Favoriten und Standardmodell im Chat | [#25](https://github.com/MarkusKeller8200/EduKSX-AI/issues/25) | EMPFOHLEN | Erledigt 🟢 |
| Nutzungslimit pro Person oder Gruppe | [#26](https://github.com/MarkusKeller8200/EduKSX-AI/issues/26) | EMPFOHLEN | Erledigt 🟢 |
| Skript merkt sich den Port | [#9](https://github.com/MarkusKeller8200/EduKSX-AI/issues/9) | EMPFOHLEN | Erledigt 🟢 |
| Einschränkung ohne zweite Person aufheben, fällige Überprüfung melden | [#29](https://github.com/MarkusKeller8200/EduKSX-AI/issues/29) | BESCHLOSSEN (Architektur, E84) | Erledigt 🟢 |
| Modulschlüssel `ai` ins Register, Betriebsart «isoliert» (BESCHLOSSEN 28.12.2026) und Gateway-Ausnahme (AI5) nachführen | in EduKSX-Architektur | OFFEN | Offen |

## 9. Quellen

| Was | Wo |
| --- | --- |
| Klickbarer Prototyp | <https://markuskeller8200.github.io/EduKSX-Prototyp/interne-ki/> |
| Code und README des Prototyps | [`prototypen/interne-ki`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/tree/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/interne-ki) |
| Pflichtenheft (Ausgangslage dieses Konzepts) | [`docs/umsetzung/ai/PFLICHTENHEFT.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/ai/PFLICHTENHEFT.md) |
| Datenbankstruktur (SQL) | [`docs/umsetzung/ai/datenbank.sql`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/ai/datenbank.sql) |
| API-Beschreibung (OpenAPI) | [`docs/umsetzung/ai/openapi.yaml`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/ai/openapi.yaml) |
| Konventionen Datenbank und API | [`docs/umsetzung/README.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/README.md) |

Die Links zeigen auf den Stand 68d93d2 vom 17.12.2026. SQL und OpenAPI sind bewusst nur verlinkt, damit es keine zweite Fassung
gibt; sie kommen erst mit dem Grundgerüst als Migrationen und `openapi/ai-v1.json` in dieses Repository. Dazu ausgewertet:
die Chats des Projekts «EduKSX-Prototyp» bis 15.12.2026.

## 10. Verlauf

- 2026-12-28: Version 0.1.0. Projektverantwortliche:r hat die Issues der ersten Fassung abgenommen (#10 und Folge-Issues); Offenes ist in
  0.2.0 eingeplant.
- 2026-12-28: EduKSX-UI 0.18.0 übernommen (#15): Stile und Modul-Symbole wählbar, Vorgabe Klassisch; Space Grotesk selbst gehostet.
- 2026-12-25: Rechteübersicht und Sitemap aus EduKSX-UI 0.15.0 (#15). Die Daten der Rechteübersicht entstehen im Modul, bis der
  EduKSX-Core seinen Baustein veröffentlicht und die in EduKSX-AI änderbaren Rechte kennt.
- 2026-12-25: Rückfrage, bevor gefundene Personendaten an einen Anbieter gehen (#37).
- 2026-12-25: Suchindex auch beim freigegebenen Schweizer Anbieter (#35).
- 2026-12-25: Entscheide per Kachel: Start mit Schweizer Anbieter nach Nutzung (AI6, #13), Vektoren bleiben verschlüsselt (AI7, #17).
- 2026-12-24: Transkription umgesetzt (AI-F-23, #18). Entscheide per Kachel: Diktate und Sitzungen, Sitzungen nach Inhalt getrennt; Lernende vorerst ohne Zugang (AI8, #19).
- 2026-12-24: Aufheben durch das Schulpräsidium und Hinweis auf fällige Überprüfungen umgesetzt (AI-F-30, #29), Vorschlag per Kachel freigegeben.
- 2026-12-24: Datenexport, Einschränkung und Nutzungslimit umgesetzt (AI-F-27 bis 29). Entscheid per Kachel: eigene Rolle «Datenschutz»; die übrigen Vorschläge sind noch zu bestätigen.
- 2026-12-24: Modelle pro Gruppe, «Auto» und Zwecke, eigene Favoriten umgesetzt (AI-F-24 bis 26); Vorschläge aus den Issues übernommen, Bestätigung durch Projektverantwortliche:r steht aus.
- 2026-12-24: Offene Punkte mit Issues verknüpft, Icon (AI9) nachgeführt.
- 2026-12-24: Erste Fassung umgesetzt, Stand je Anforderung nachgeführt, Abweichungen in Abschnitt 6.
- 2026-12-24: Konzeptentwurf aus Prototyp 0.1.2, Pflichtenheft und Chats zusammengeführt; AI4 und AI5 per Kachel entschieden.
