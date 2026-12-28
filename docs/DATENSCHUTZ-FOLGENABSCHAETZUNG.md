# Datenschutz-Folgenabschätzung – Modul `ai`

Nach der Vorlage aus EduKSX-Architektur. Im Kanton Zürich gilt zusätzlich die Vorlage des Kantons. Arbeitshilfe, keine
Rechtsberatung. **ENTWURF, durch keine Fachperson geprüft.** Einschätzungen sind Vorschläge.

Stand: 2026-12-24 · Modulversion: 0.1.0 (in Entwicklung) · Geprüft durch Fachperson: offen

## 1. Vorhaben

Mitarbeitende der Schule nutzen einen KI-Assistenten mit offenen Modellen für Texte, Fragen und eigene Dokumente und wandeln Diktate und
Sitzungen in Text um. Die
Eingaben können Angaben über Lernende und Eltern enthalten. Zwecke, Daten und Empfänger stehen im
[Verzeichnis der Bearbeitungen](DATENSCHUTZ-VERZEICHNIS.md).

## 2. Notwendigkeit und Verhältnismässigkeit

| Frage | Antwort | Status |
| --- | --- | --- |
| Ist jede Datenkategorie nötig? | Das Modul verlangt keine Personendaten von Lernenden. Es warnt, wenn eine Eingabe solche enthalten könnte. Die Nutzungsstatistik enthält keine Person. | In Arbeit |
| Gibt es eine mildere Lösung? | Pseudonyme in der Eingabe; Regel und Schulung legt die Schule fest. | Offen |
| Wie lange werden Daten aufbewahrt? | Einstellbar von 1 bis 365 Tagen. Angeheftete Unterhaltungen höchstens 365 Tage nach der letzten Nachricht (Entscheid 28.12.2026). | Im Test |
| Braucht es Aufnahmen von Sitzungen? | Freiwillig, das Protokoll von Hand bleibt möglich. Die Aufnahme ist nur Zwischenschritt und wird sofort gelöscht. Rechtsgrundlage durch die Schule zu bestätigen. | Offen |
| Daten Minderjähriger? | In Texten und Sitzungen möglich. Lernende haben keinen Zugang. | In Arbeit |

## 3. Risiken für die Betroffenen

| Risiko | Wahrscheinlichkeit | Schwere | Massnahmen | Restrisiko | Status |
| --- | --- | --- | --- | --- | --- |
| Besonders schützenswerte Daten gelangen zu einem externen Anbieter | mittel | hoch | Stufe je Unterhaltung, Weiterleitung auf dem Server erzwungen, Warnung vor dem Senden. Die Warnung erkennt nicht alles. | mittel | Im Test |
| Anbieter speichert Eingaben oder trainiert damit | mittel | hoch | Aktivierung nur mit Vertrag und Freigabe | offen, je Anbieter | Offen |
| Sitzung wird ohne Wissen oder Einwilligung aufgenommen (Art. 179ter StGB) | mittel | hoch | Bestätigung vor dem Hochladen, Textvorlage, Widerruf löscht alles. Das Modul kann die Angabe nicht prüfen. | mittel | Im Test |
| Falsche Angabe (Diktat statt Sitzung, «keine einzelnen Personen») bringt heikle Gespräche zu einem Anbieter | mittel | hoch | klare Fragen mit Beispielen, Warnung vor der ersten Frage im Chat; Schulung nötig | mittel | Im Test |
| Eine geprüfte Frage geht für die Suche an den Anbieter, bevor die Rückfrage zu gefundenen Abschnitten erscheint (Auflage 26) | mittel | mittel | Frage selbst ist vorher geprüft; nur ein Anbieter, der für die Stufe freigegeben ist | mittel | Im Test |
| Fehler der Umwandlung verfälschen, was jemand gesagt hat | hoch | mittel | Hinweis beim Text und im Chat; der Text ist nur Arbeitskopie | mittel | Im Test |
| Zugriff mit gestohlenem Konto | tief | hoch | Passkey, zweiter Faktor für die Administration, Sperre | tief | Im Test |
| Dokument enthält versteckte Anweisungen | mittel | mittel | fremde Texte sind gekennzeichnet und schalten Werkzeuge ab, nur lesende Werkzeuge | mittel | Im Test |
| Falsche Antwort führt zu einem falschen Entscheid über eine Person | mittel | hoch | Hinweis im Chat, Quellen; die Schule muss den Einsatz für Entscheide regeln | mittel | Offen |
| Abfluss über Protokolle oder Sicherungen | tief | hoch | Protokolle ohne Inhalte, Inhalte verschlüsselt | tief | Im Test |
| Verlust des Schlüssels macht Inhalte unlesbar | tief | mittel | Schlüssel getrennt sichern ([Betrieb](BETRIEB.md)) | tief | Offen |

## 4. Massnahmen und Nachweise

| Nachweis | Status |
| --- | --- |
| Automatische Tests zu Schutzstufe, Rechten, Löschung und Verschlüsselung | Im Test |
| Sicherheitsprüfung und Penetrationstest | Offen |
| Nutzungsregeln und Schulung | Offen |
| Ablauf bei Datenschutzverletzungen | Offen |

## 5. Ergebnis

| Punkt | Ergebnis | Status |
| --- | --- | --- |
| Restrisiko | noch nicht beurteilt | Offen |
| Vorabkontrolle | Vorschlag: ja, wegen besonders schützenswerter Daten und neuer Technik; Entscheid durch die Schule | Offen |
| Freigabe durch die verantwortliche Stelle | keine | Offen |

## 6. Verlauf

- 2026-12-24: Transkription ergänzt (#18).
- 2026-12-24: Entwurf angelegt.
