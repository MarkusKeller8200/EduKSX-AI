# Anbieterprüfung – Schweizer KI-Anbieter

Stand: 2026-12-25 · Zu #13 und AI-P-02. Arbeitshilfe aus öffentlichen Angaben, keine Rechtsberatung. Preise und Zusagen
stammen von Webseiten und sind vor einem Vertrag schriftlich zu bestätigen.

**Entscheid 2026-12-25:** EduKSX-AI startet mit einem Schweizer Anbieter nach Nutzung. Ein eigener Server lässt sich später als
weiterer Betriebsort ergänzen.

## 1. Was der Entscheid bedeutet

| Schutzstufe | Beim Anbieter | Status |
| --- | --- | --- |
| Öffentlich, intern (ohne Personendaten) | Start, sobald Vertrag und Freigabe eingetragen sind | Offen |
| Vertraulich (Personendaten) | erst nach Prüfung nach Abschnitt 3 und Vorabkontrolle (#2) | Offen |
| Besonders schützenswert | nicht möglich, nur auf einem eigenen Server. Damit gibt es vorerst auch keine Transkription von Gesprächen über einzelne Personen | Offen |
| Suchindex der Wissenssammlungen | beim Anbieter bis zu seiner freigegebenen Stufe, wenn dort ein Modell für den Suchindex zugeordnet ist (#35) | Im Test |

## 2. Vergleich

Preise in CHF ohne MWST, je Million Tokens (Eingabe / Antwort).

| | [Infomaniak](https://www.infomaniak.com/en/hosting/ai-services) | [Safe Swiss Cloud](https://safeswisscloud.com/en/private-ai/private-ai-api/) | [PHOENIQS](https://phoeniqs.com/de/produkte-und-services/model-as-a-service/phoeniqs-ai-model-service) |
| --- | --- | --- | --- |
| Kosten | nach Nutzung, kein Mindestbetrag gefunden; Apertus 70B [0.70 / 2.50](https://yardwork.dev/en/blog/european-ai-clouds) | mindestens 95 pro Monat; Apertus 70B [0.71 / 2.55](https://www.openstream.ch/vergleich-ki-anbieter-schweiz/) | [ab 50 pro Monat](https://documentation.kvant.cloud/en/maas/subscriptions) mit 50 Guthaben |
| Rechenort | Schweiz | Schweiz | Schweiz |
| Speicherung von Eingaben | keine, laut Website | keine, nur Metadaten | keine, laut Website |
| Training mit Eingaben | nein | nein | nein |
| Zertifikate | ISO 27001 (Dritte) | ISO 27001, 27017, 27018 | [ISO 27001, ISAE 3402 Typ II](https://phoeniqs.com/en/certificates-and-compliance) |
| Vertrag Auftragsbearbeitung | [öffentlich](https://www.infomaniak.com/documents/privacy/DPA/Vereinbarung_zur_Datenverarbeitung_(DPA).pdf), Schweizer Recht, Gerichtsstand Genf, Prüfrecht | [öffentlich](https://safeswisscloud.com/data-processing-agreement/), Meldung einer Verletzung innert 48 Stunden, kein Prüfrecht gefunden | nicht gefunden |
| Unterauftragnehmer | je Dienst in den Bedingungen, Widerspruch innert 30 Tagen | Everyware AG, Phoenix Technologies AG | nicht gefunden |
| Lücke im Vertrag | KI, kantonales Recht und Amtsgeheimnis nicht erwähnt; Übermittlung in die EU nicht ausgeschlossen | kantonales Recht und Amtsgeheimnis nicht erwähnt | Vertrag anfordern |
| Transkription | Whisper, Text kommt [zeitversetzt](https://github.com/jleonor/InfomaniakAiTools) (Angabe Dritter), geht erst nach #32 | Whisper, 0.007 pro Minute; direkte Antwort zu testen | vorhanden, auch Schweizerdeutsch; Schnittstelle zu testen |
| Suchindex | Modell vorhanden, Preis nicht geprüft | ja | ja |
| Status | Offen | Offen | Offen |

**Swisscom** ist nicht weiter verglichen: Die gefundenen Preise sind Monatspauschalen ab CHF 1'000 und stammen von August 2025.

### Empfehlung (EMPFOHLEN, Status Offen)

1. **Probebetrieb mit Infomaniak**, nur «öffentlich» und «intern» ohne Personendaten: kein Mindestbetrag, Apertus vorhanden.
2. **Vor Personendaten** die Fragen aus Abschnitt 4 an Infomaniak und Safe Swiss Cloud schicken und den Anbieter nehmen, der alle
   schriftlich beantwortet. Safe Swiss Cloud nennt heute mehr Zertifikate und die Unterauftragnehmer mit Namen.

## 3. Prüfliste vor Personendaten

Nach dem [Leitfaden Bearbeiten im Auftrag](https://docs.datenschutz.ch/u/d/publikationen/leitfaeden/leitfaden_bearbeiten_im_auftrag.pdf) der Datenschutzbeauftragten des Kantons
Zürich und ihren Angaben zur [Auslagerung in der Volksschule](https://www.datenschutz.ch/lexika/volksschule/auslagerung).

| Nr. | Punkt | Grundlage | Status |
| --- | --- | --- | --- |
| 1 | Schriftlicher Vertrag mit Verantwortung, Verfügungsmacht der Schule und Zweckbindung | § 25 IDV | Offen |
| 2 | Genehmigung der vorgesetzten Stelle bei besonderen Personendaten | § 25 Abs. 3 IDV | Offen |
| 3 | Amtsgeheimnis und Schweigepflicht ausdrücklich im Vertrag | Leitfaden S. 6, 10 | Offen |
| 4 | Unterauftragnehmer offengelegt, Änderung nur mit Zustimmung oder Kündigungsrecht | Leitfaden S. 10 | Offen |
| 5 | Prüfrecht oder Berichte unabhängiger Prüfstellen | Leitfaden S. 10, 11 | Offen |
| 6 | Schweizer Recht und Gerichtsstand | Leitfaden S. 11 | Offen |
| 7 | Löschung nach Vertragsende, Herausgabe der Daten | Leitfaden S. 10, 11, 14 | Offen |
| 8 | Keine Speicherung, kein Training, Rechenort Schweiz schriftlich bestätigt | AI-P-02 | Offen |
| 9 | Kein Zugriff nach US CLOUD Act (Eigentümer, Unterauftragnehmer) | AI-P-02 | Offen |
| 10 | AGB Auslagerung Informatikleistungen des Kantons als Vertragsbestandteil (empfohlen) | Lexikon Volksschule, Auslagerung | Offen |
| 11 | Lizenz jedes verwendeten Modells geprüft | AI-P-03 | Offen |
| 12 | Vorabkontrolle bzw. Folgenabschätzung | #2 | In Arbeit |

## 4. Anfrage an die Anbieter (Vorlage)

> Guten Tag
>
> Wir sind eine öffentliche Schule im Kanton Zürich und möchten Ihre KI-Schnittstelle für eine interne Anwendung nutzen, später
> auch mit Personendaten. Bitte beantworten Sie uns schriftlich:
>
> 1. Werden Eingaben, Antworten und Tonaufnahmen gespeichert, auch kurz oder bei Fehlern? Welche Metadaten speichern Sie, wie lange?
> 2. Verwenden Sie oder Dritte die Daten für Training oder Verbesserungen?
> 3. Wo wird gerechnet? Können Sie eine Verarbeitung ausserhalb der Schweiz, auch bei Ausfall und Support, ausschliessen?
> 4. Welche Unterauftragnehmer sind für diesen Dienst beteiligt? Untersteht eine beteiligte Firma dem US CLOUD Act?
> 5. Schliessen Sie einen Vertrag zur Auftragsbearbeitung nach § 25 IDV des Kantons Zürich ab, mit Amtsgeheimnis und den AGB
>    Auslagerung Informatikleistungen?
> 6. Gibt es ein Prüfrecht oder aktuelle Prüfberichte (ISO 27001 mit Geltungsbereich, ISAE 3402)?
> 7. Liefert Ihre Transkription den Text direkt in der Antwort? Wann wird die Aufnahme gelöscht?
> 8. Was kostet der Dienst für rund 50 Personen, gibt es einen Mindestbetrag und lässt sich eine Obergrenze einstellen?
>
> Freundliche Grüsse

## 5. Einrichten für den Probebetrieb

| Schritt | Wer | Status |
| --- | --- | --- |
| Konto beim Anbieter eröffnen, Kostenobergrenze setzen, falls möglich | Schule | Offen |
| Zugangsschlüssel als `AI_SECRET_INFOMANIAK` hinterlegen ([Betrieb](BETRIEB.md), Abschnitt 2) | Betrieb | Offen |
| Adresse der Schnittstelle eintragen, Vertrag und Freigabe erfassen, «Zulässig bis» höchstens «intern» | Administration | Offen |
| Ein Chat-Modell und ein Modell für den Suchindex beim **gleichen** Betriebsort zuordnen und einschalten, sonst findet die Suche nur gleiche Wörter; «Verbindung testen» (#11) | Administration | Offen |
| Bestehende Sammlungen: Schutzstufe prüfen, dann «Neu indexieren» | Verantwortliche der Sammlung | Offen |

## 6. Verlauf

- 2026-12-25: Entscheid zum Betriebsmodell, Vergleich aus öffentlichen Angaben angelegt.
