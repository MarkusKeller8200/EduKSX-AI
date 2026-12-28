# Register der Datenschutz-Auflagen – EduKSX-AI

Hier stehen die Auflagen aus den Datenschutzprüfungen (anwendbares Recht: IDG (Kanton Zürich)). Das Register gilt ab
Personendaten. Berührt eine Arbeit Personendaten, Anmeldung, Rechte, Protokolle, Exporte, Schnittstellen oder externe Dienste, prüft sie der
Subagent `privacy-reviewer`: zuerst den Plan, dann die Umsetzung. Eine solche Arbeit gilt erst als fertig, wenn ihre
Auflagen hier erfüllt sind. Das Register ist keine Rechtsauskunft und keine Aussage, dass das Projekt
datenschutzkonform ist. Es enthält keine Personendaten.

**Status je Auflage:** Offen, In Arbeit, Im Test, 🟢 Erledigt. Eine Auflage setzt erst die Nachprüfung bzw.
Projektverantwortliche:r auf «Erledigt». Offene Auflagen werden nachgeführt, nie stillschweigend gestrichen.

**Beta-Regel (ab «besonders schützenswert»):** Ein Pull Request darf als Beta gemergt werden, wenn nur Auflagen der Schwere «vor dem Echtbetrieb» offen sind; blockierende Auflagen sind vorher erfüllt. Vor dem Echtbetrieb werden alle Einwände, besonders die des Datenschutzes, in einer abschliessenden Prüfung erneut aufgenommen.

## Prüfungen

Geprüft hat jeweils der `privacy-reviewer` in eigenem Kontext, nicht die Stelle, die geplant oder umgesetzt hat.

| Prüfung | Datum | Gegenstand (Plan, Issue, PR) | Urteil | Auflagen |
| ------- | ----- | ---------------------------- | ------ | -------- |
| P1 | 2026-12-24 | Umsetzung #16 und #26 | nicht freigeben | 1 bis 6 |
| P2 | 2026-12-24 | Nachprüfung #16 und #26 | unbedenklich mit Auflagen | 6 bis 9 |
| P3 | 2026-12-24 | Umsetzung #29 | unbedenklich mit Auflagen | 10 bis 12 |
| P4 | 2026-12-24 | Plan #18 | nicht freigeben | im Issue eingearbeitet |
| P5 | 2026-12-24 | Umsetzung #18 | nicht freigeben | 13 bis 18 |
| P6 | 2026-12-24 | Nachprüfung #18 | unbedenklich mit Auflagen | 16 bis 19 |
| P7 | 2026-12-25 | Umsetzung #35 | nicht freigeben | 20 bis 23 |
| P8 | 2026-12-25 | Nachprüfung #35 | unbedenklich mit Auflagen | 21, 22 |
| P9 | 2026-12-25 | Umsetzung #37 | unbedenklich mit Auflagen | 24 bis 27 |
| P10 | 2026-12-28 | Umsetzung #33 und #39, Frist für Angeheftete, Nachweis beim Anbieter, Modulwechsel | nicht freigeben | 28 bis 33 |

Urteile: «unbedenklich», «unbedenklich mit Auflagen» oder «nicht freigeben». Ein Urteil über einen Plan gilt nicht für
die Umsetzung.

**Nicht geprüft:** Verträge, Hosting, Rechtsgrundlagen; die Korrekturen zu den Auflagen 7 bis 10, 12 und 28 bis 31 nach der jeweiligen Prüfung

## Auflagen

| Nr. | Prüfung | Schwere | Kurztext | Fundstelle bzw. Umsetzung | Status |
| --- | ------- | ------- | -------- | ------------------------- | ------ |
| 1 | P1 | blockierend | Verbrauch je Gruppe verrät einzelne Personen | `UsageLimits`, keine Anzeige, Gruppenlimit ab 5 Mitgliedern | Im Test |
| 2 | P1 | blockierend | Administration umgeht die zweite Person | `AccountRestrictions`, Wartefrist 7 Tage, Liste der Rolle | Im Test |
| 3 | P1 | blockierend | Eingeschränktes Konto bleibt änderbar | `EnsureProcessingAllowed`, `UserController`, `IsShared` | Im Test |
| 4 | P1 | blockierend | Export bleibt im Klartext auf dem Server | `DataExport`, eigener Ordner, stündliches Aufräumen | Im Test |
| 5 | P1 | blockierend | Eigene Daten fehlen im Export | `DataExport`, `LIESMICH.txt` | Im Test |
| 6 | P1 | vor dem Echtbetrieb | Kein Weg ohne zweite Person, fällige Überprüfung wird nicht gemeldet | #29, `LiftController`, Hinweis auf der Startseite | Im Test |
| 7 | P2 | vor dem Echtbetrieb | Neues Konto schränkt Administration oder Rolle «Datenschutz» ein | `AccountRestrictions`, Wartefrist auch dafür | Im Test |
| 8 | P2 | Hinweis | Umbenennen und neue E-Mail eines Kontos stehen nicht im Protokoll | Liste der Rolle zeigt E-Mail und Alter des Kontos | In Arbeit |
| 9 | P2 | Hinweis | Mit mehreren eigenen Konten in einer Gruppe lässt sich der Verbrauch einer Person eingrenzen | Restrisiko; gesperrte Konten zählen nicht mit | Offen |
| 10 | P3 | vor dem Echtbetrieb | Protokoll liess ableiten, dass eine Person mit der Rolle «Datenschutz» eingeschränkt wurde | Eintrag `account.privacy_withdrawn` ohne Konto | Im Test |
| 11 | P3 | vor dem Echtbetrieb | Ein Konto mit der Rolle «Datenschutz», das niemand benutzt, zählt als zweite Person und blockiert das Schulpräsidium | Restrisiko; die Liste der Rolle zeigt jedes Konto | Offen |
| 12 | P3 | Hinweis | Alter Antrag oder Antrag ohne Rolle liess sich bestätigen, wenn der tägliche Lauf ausfällt | `AccountRestrictions::authorityBlock` prüft beides | Im Test |
| 13 | P5 | blockierend | Informationstext verschwieg, dass Bearbeitungen im Chat länger bleiben als der Text | `MeetingNotice`, Fristen und Sicherungen ergänzt | Im Test |
| 14 | P5 | vor dem Echtbetrieb | Mögliche Personendaten im Text der Aufnahme wurden vor dem Senden nicht gemeldet | `ChatService::inspect`, bei der ersten Frage | Im Test |
| 15 | P5 | vor dem Echtbetrieb | Einwilligung war nicht an den angezeigten Betriebsort gebunden | `TranscriptionController`, `Transcriber`, Vergleich beim Hochladen und beim Umwandeln | Im Test |
| 16 | P5 | vor dem Echtbetrieb | Bei einem eingeschränkten Konto ruhen die Fristen, auch die 24 Stunden für Aufnahmen, und die Person kann einen Widerruf nicht umsetzen | Entscheid 28.12.2026: Die Rolle «Datenschutz» löscht ohne Einblick (`AccountRestrictions::withdrawConsent`, #33); `MeetingNotice` Version 2 nennt die ruhenden Fristen | Im Test |
| 17 | P5 | vor dem Echtbetrieb | Rechtsgrundlage (§ 8 IDG), Vorabkontrolle, Vertrag für Audio, Regel für Aufnahmen auf Geräten | Schule, #2 und #14 | Offen |
| 18 | P5 | Hinweis | Aufnahmen ohne Eintrag blieben liegen; Aufnahmen in Sicherungen | `Transcriber::sweepRecordings`; Sicherung in [Betrieb](BETRIEB.md) | In Arbeit |
| 19 | P6 | Hinweis | Text kann bis 31 Tage bleiben (täglicher Lauf); die Version des Informationstextes belegt Ort und Chat-Frist nicht; Vergleich des Orts ohne Art und bei Diktaten nur beim Hochladen | `Transcriber`, `MeetingNotice` | Offen |
| 20 | P7 | blockierend | Hinweis versprach, dass erkannte Personendaten nicht zum Anbieter gehen; als gefundene Quelle gehen sie an den Ort der Antwort | Hinweis berichtigt; der Chat fragt vor dem Senden nach (#37) | Im Test |
| 21 | P7 | vor dem Echtbetrieb | Prüfung je Abschnitt übersieht Klassenlisten (Spalte «Geburtsdatum») und Folgeteile eines Kapitels | Hinweis nennt die Lücke; Schutzstufe setzt die verantwortliche Person | Offen |
| 22 | P7 | vor dem Echtbetrieb | Kein Nachweis, welche Datei an welchen Anbieter ging | `KnowledgeIndex`, Eintrag `knowledge.sent_to_provider` im Sicherheitsprotokoll, 5 Jahre; Frist durch die Schule zu bestätigen | Im Test |
| 23 | P7 | Hinweis | «Neu indexieren» sendet auch früher geladene Dateien | Hinweis in der Sammlung | Im Test |
| 24 | P9 | vor dem Echtbetrieb | Die Rückfrage zeigte nur Dateinamen, die Person konnte sie nicht beurteilen | `ChatService::knowledge`, Dialog zeigt Stelle und Text | Im Test |
| 25 | P9 | vor dem Echtbetrieb | Frühere Antworten gehen beim Wechsel zu einem Anbieter ungeprüft mit | `ChatService::history`, Rückfrage mit den Stellen (#39) | Im Test |
| 26 | P9 | vor dem Echtbetrieb | Die geprüfte Frage geht für die Suche an den Anbieter, bevor die Rückfrage zu den Abschnitten erscheint | in KONZEPT-AI, Abschnitt 6, und in der Folgenabschätzung, Abschnitt 3 | Im Test |
| 27 | P9 | Hinweis | «Mit den Abschnitten senden» sucht neu; inzwischen geladene Dateien können mitgehen | Restrisiko | Offen |
| 28 | P10 | blockierend | Hilfe und Verwaltung sagten, angeheftete Unterhaltungen bleiben | Texte in `hilfe.tsx` und `admin/datenschutz.tsx` | Im Test |
| 29 | P10 | vor dem Echtbetrieb | Zustimmung zum Verlauf galt auch für einen anderen Anbieter, der inzwischen an der Reihe war | `history_confirmed_for` mit der Kennung des Betriebsorts | Im Test |
| 30 | P10 | vor dem Echtbetrieb | Bei über 200 Unterhaltungen fehlten alte angeheftete in der Liste und damit der Hinweis auf das Löschen | `ChatController`, angeheftete zuerst | Im Test |
| 31 | P10 | vor dem Echtbetrieb | Mit vielen Suchen liess sich eine Liste der Sitzungen anlegen, ohne Grund im Protokoll | Suche nur mit Datum und Geschäftsnummer, beides im Protokoll; Wartefrist 7 Tage | Im Test |
| 32 | P10 | Hinweis | Eine fälschlich als «Diktat» erfasste Sitzung findet die Rolle «Datenschutz» nicht | Restrisiko; nach dem Aufheben löscht die Person selbst | Offen |
| 33 | P10 | Hinweis | Ist die Datei gelöscht, zeigt der Nachweis nur noch ihre Kennung | bewusst ohne Dateiname (Entscheid 28.12.2026) | Offen |

Schwere: blockierend (vor dem Merge), vor dem Echtbetrieb, Hinweis. Nummern werden nicht neu vergeben.
