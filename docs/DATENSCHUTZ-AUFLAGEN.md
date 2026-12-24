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

Urteile: «unbedenklich», «unbedenklich mit Auflagen» oder «nicht freigeben». Ein Urteil über einen Plan gilt nicht für
die Umsetzung.

**Nicht geprüft:** Verträge, Hosting, Rechtsgrundlagen; die Korrekturen zu den Auflagen 7 bis 9 nach der Nachprüfung

## Auflagen

| Nr. | Prüfung | Schwere | Kurztext | Fundstelle bzw. Umsetzung | Status |
| --- | ------- | ------- | -------- | ------------------------- | ------ |
| 1 | P1 | blockierend | Verbrauch je Gruppe verrät einzelne Personen | `UsageLimits`, keine Anzeige, Gruppenlimit ab 5 Mitgliedern | Im Test |
| 2 | P1 | blockierend | Administration umgeht die zweite Person | `AccountRestrictions`, Wartefrist 7 Tage, Liste der Rolle | Im Test |
| 3 | P1 | blockierend | Eingeschränktes Konto bleibt änderbar | `EnsureProcessingAllowed`, `UserController`, `IsShared` | Im Test |
| 4 | P1 | blockierend | Export bleibt im Klartext auf dem Server | `DataExport`, eigener Ordner, stündliches Aufräumen | Im Test |
| 5 | P1 | blockierend | Eigene Daten fehlen im Export | `DataExport`, `LIESMICH.txt` | Im Test |
| 6 | P1 | vor dem Echtbetrieb | Kein Weg ohne zweite Person, fällige Überprüfung wird nicht gemeldet | #29 | Offen |
| 7 | P2 | vor dem Echtbetrieb | Neues Konto schränkt Administration oder Rolle «Datenschutz» ein | `AccountRestrictions`, Wartefrist auch dafür | Im Test |
| 8 | P2 | Hinweis | Umbenennen und neue E-Mail eines Kontos stehen nicht im Protokoll | Liste der Rolle zeigt E-Mail und Alter des Kontos | In Arbeit |
| 9 | P2 | Hinweis | Mit mehreren eigenen Konten in einer Gruppe lässt sich der Verbrauch einer Person eingrenzen | Restrisiko; gesperrte Konten zählen nicht mit | Offen |

Schwere: blockierend (vor dem Merge), vor dem Echtbetrieb, Hinweis. Nummern werden nicht neu vergeben.
