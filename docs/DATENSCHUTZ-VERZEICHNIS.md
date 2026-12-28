# Verzeichnis der Bearbeitungen – Modul `ai`

Nach der Vorlage aus EduKSX-Architektur. Arbeitshilfe, keine Rechtsberatung. **ENTWURF, durch keine Fachperson geprüft.**

Stand: 2026-12-24 · Modulversion: 0.1.0 (in Entwicklung) · Geprüft durch Fachperson: offen

## 1. Angaben zum Modul

| Feld | Inhalt | Status |
| --- | --- | --- |
| Modul | `ai`, EduKSX-AI – Interne KI | In Arbeit |
| Betriebsart | isoliert, eine Schule je Instanz (Entscheid 28.12.2026) | Erledigt 🟢 |
| Verantwortliche | die Schule bzw. Gemeinde als öffentliches Organ | Offen |
| Auftragsbearbeitungsvertrag | je externem Betriebsort nötig, liegt nicht vor | Offen |
| Anwendbares Recht | IDG Kanton Zürich | Offen |
| Höchste Datenklasse | besonders schützenswert | Im Test |
| Folgenabschätzung nötig? | ja, [Entwurf](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) | In Arbeit |
| Datenort | Schweiz; Betreiber und Standort noch zu bestimmen | Offen |

## 2. Bearbeitungen

Die Rechtsgrundlage trägt die Schule ein.

| Zweck | Betroffene | Daten | Tabellen | Operationen | Empfänger | Löschfrist | Status |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Chat | Mitarbeitende; Personen, die in Texten vorkommen | Titel, Nachrichten, Anhänge, Quellen (bis besonders schützenswert, verschlüsselt) | `conversations`, `messages`, `message_attachments`, `message_sources` | `listConversations`, `createMessage`, `createAttachment` und weitere unter `/v1/me` | Betriebsort, der für die Stufe freigegeben ist | 1 bis 365 Tage ohne Aktivität; angeheftete höchstens 365 Tage | Im Test |
| Transkription | Mitarbeitende; Teilnehmende von Sitzungen; Personen, über die gesprochen wird | Aufnahme und Text (verschlüsselt), Art, Schutzstufe, Zeitpunkt der bestätigten Einwilligung ohne Namen | `transcriptions` | nur Oberfläche | Betriebsort, der für die Stufe freigegeben ist; Gespräche über einzelne Personen nur eigener Server | Aufnahme sobald der Text vorliegt, spätestens nach 24 Stunden; Text 30 Tage; Bearbeitungen im Chat wie Unterhaltungen, nicht anheftbar | Im Test |
| Wissenssammlungen | Personen, die in Dokumenten vorkommen | Dateien, Textabschnitte, Vektoren (verschlüsselt) | `knowledge_collections`, `knowledge_files`, `knowledge_chunks` | `listKnowledgeCollections` | freigegebene Gruppen; Betriebsort | mit der Datei bzw. Sammlung | Im Test |
| Assistenten | Mitarbeitende | Verantwortliche Person, Anweisungen, Favoriten | `assistants`, `favorites` | `listAssistants`, `addFavorite` | freigegebene Gruppen | mit dem Assistenten | Im Test |
| Eigene Modellwahl | Mitarbeitende | Favoriten und eigenes Standardmodell, keine Nutzungsdaten | `model_preferences` | Oberfläche, `listModels` (nur die eigenen) | keine, auch nicht die Administration | mit dem Konto | Im Test |
| Konten und Anmeldung | Mitarbeitende | Name, E-Mail, Rolle, Gruppen, zweiter Faktor, letzter aktiver Tag | `users`, `user_group_members`, `auth_passkeys`, `sessions` | nur Oberfläche | keine | mit dem Konto | Im Test |
| Sicherheitsprotokoll | Mitarbeitende | Ereignis, Zeit, Konto-ID, nie Inhalte; bei Dateien, die an einen Anbieter gehen, Kennung der Datei und des Betriebsorts (5 Jahre) | `security_events` | nur Server | keine | nach EduKSX-Core | Im Test |
| Nutzungslimit | Mitarbeitende | Tokens je Person und Viertelstunde, nur solange ein Limit gilt | `usage_counters` | Seite «Meine Daten» (nur die eigenen), `createMessage` | keine, auch nicht die Administration | nach dem Zeitfenster von höchstens 24 Stunden, spätestens nach 26 Stunden | Im Test |
| Einschränkung der Bearbeitung | Mitarbeitende | Konto, Geschäftsnummer, Termin der Überprüfung, wer eingeschränkt und das Aufheben beantragt hat | `processing_restrictions` | nur Oberfläche | Rolle «Datenschutz»; Rolle «Schulpräsidium» nur Geschäftsnummer und Datum | bis zum Aufheben; Protokoll nach EduKSX-Core | Im Test |
| Nutzungsstatistik | keine Person | Zeit, Modell, Betriebsort, Stufe, Anzahl Tokens | `usage_events` | nur Oberfläche | keine | wie Unterhaltungen | Im Test |

## 3. Bekanntgaben und Unterauftragnehmer

| Empfänger | Zweck | Daten | Ort | Grundlage | Status |
| --- | --- | --- | --- | --- | --- |
| Interner KI-Server | Antwort, Suchindex und Transkription | alle Stufen | Schule | keine Bekanntgabe an Dritte | Offen |
| Schweizer Anbieter | Antwort, Suchindex, Transkription | bis zur freigegebenen Stufe, nie besonders schützenswert | Schweiz | Vertrag je Anbieter | Offen |
| Websuche, MCP-Werkzeuge | Suche | Suchbegriffe; Websuche nur bei «öffentlich» | je Werkzeug | Prüfung je Werkzeug | Offen |
| EduKSX-Ident | Anmeldung | Kennung, Name, E-Mail | Schweiz | Plattform | Offen |

## 4. Massnahmen

| Massnahme | Status |
| --- | --- |
| Schutzstufe auf dem Server erzwungen, mit Tests belegt | Im Test |
| Inhalte in Datenbank und Dateiablage verschlüsselt | Im Test |
| Unterhaltungen nur für die eigene Person sichtbar, auch nicht für die Administration | Im Test |
| Zweiter Faktor für die Administration und die Rolle «Datenschutz» | Im Test |
| Einschränken und Verwalten getrennt, Aufheben zu zweit, Wartefrist von 7 Tagen für neue Konten | Im Test |
| Export nur für das eigene Konto; kurz im Klartext in einem eigenen Ordner, danach gelöscht | Im Test |
| Sitzungen nur mit bestätigter Einwilligung; Widerruf löscht Aufnahme, Text und Unterhaltungen | Im Test |
| Protokolle ohne Inhalte | Im Test |
| Sicherung und Wiederherstellung geübt | Offen |
| Kopien für Entwicklung nur mit erfundenen Daten | Im Test |

## 5. Rechte der Betroffenen

| Recht | Umsetzung | Status |
| --- | --- | --- |
| Auskunft, Datenherausgabe | Eigene Unterhaltungen sind sichtbar und über die API lesbar; «Meine Daten» lädt alles als ZIP herunter. Was fehlt, steht darin in `LIESMICH.txt` | Im Test |
| Berichtigung | Konto durch die Administration | Im Test |
| Widerruf der Einwilligung (Sitzungen) | bei der protokollführenden Person; sie löscht alles mit einem Knopf. Ist ihr Konto eingeschränkt, löscht die Rolle «Datenschutz» ohne Einblick in den Inhalt (#33) | Im Test |
| Löschung | Unterhaltungen durch die Person, Konto durch die Administration, dazu die Löschfrist | Im Test |
| Einschränkung der Bearbeitung | Rolle «Datenschutz» unter «Eingeschränkte Konten»; fehlt die zweite Person, hebt das Schulpräsidium auf (#29) | Im Test |

## 6. Verlauf

- 2026-12-28: Frist für angeheftete Unterhaltungen, Widerruf bei eingeschränktem Konto und Nachweis beim Anbieter ergänzt.
- 2026-12-24: Transkription ergänzt.
- 2026-12-24: Rolle «Schulpräsidium» ergänzt.
- 2026-12-24: Datenexport, Einschränkung und Nutzungslimit ergänzt.
- 2026-12-24: Entwurf aus der ersten Fassung angelegt.
