# EduKSX-AI

Interne KI. Teil der EduKSX-Plattform.

Ein KI-Assistent für die Schule mit offenen Modellen, auf eigenem Server oder bei geprüften Schweizer Anbietern. Die
Schutzstufe der Daten bestimmt, wo eine Anfrage bearbeitet werden darf.

**Stand:** Erste Fassung 0.1.0 in Entwicklung, noch kein Release. **Nicht für echte Personendaten freigegeben:** Die
Prüfpunkte vor dem Echtbetrieb stehen im [Konzept](docs/KONZEPT-AI.md), Abschnitt 7.

## Auf dem eigenen Rechner ausprobieren

Voraussetzung sind Git und Docker Desktop (Linux-Container). In der PowerShell:

```powershell
.\docker-lokal.ps1
```

Das Skript holt den Stand aus GitHub, führt auf Wunsch einen Branch mit `main` zusammen, baut das Abbild und startet
den Container `eduksx-ai` unter <http://localhost:8090>. Die Vorführung enthält erfundene Konten und ein simuliertes
Modell. Mit `-OhneDemo` startet eine leere Anwendung. Lässt Windows das Skript nicht zu:
`powershell -ExecutionPolicy Bypass -File .\docker-lokal.ps1`.

Ein echtes Modell anbinden (zum Beispiel Ollama auf demselben Rechner): [Betrieb](docs/BETRIEB.md).

## Entwickeln

PHP 8.5, Node 26 und PostgreSQL 18; Zugang zur Datenbank in `.env` eintragen (Vorlage `.env.example`).

```bash
composer setup      # Pakete, Schlüssel, Datenbank, Oberfläche
php artisan ai:einrichten
composer dev        # Server und Oberfläche
composer ci:check   # Formatierung, Typen, Tests
```

## Dokumentation

| Thema | Datei |
| --- | --- |
| Konzept und Anforderungen | [KONZEPT-AI](docs/KONZEPT-AI.md) |
| Betrieb, Schlüssel, Modelle anbinden | [BETRIEB](docs/BETRIEB.md) |
| Umsetzungsstand | [PROJEKTSTAND](docs/PROJEKTSTAND.md) |
| Rollen und Rechte | [ROLLEN-RECHTE](docs/ROLLEN-RECHTE.md) |
| Datenschutz | [DATENSCHUTZ](docs/DATENSCHUTZ.md), [Verzeichnis](docs/DATENSCHUTZ-VERZEICHNIS.md), [Folgenabschätzung](docs/DATENSCHUTZ-FOLGENABSCHAETZUNG.md) |
| Fremde Komponenten | [LIZENZEN](docs/LIZENZEN.md) |

Plattformweite Vorgaben stehen in [EduKSX-Architektur](https://github.com/MarkusKeller8200/EduKSX-Architektur), der
klickbare Prototyp in [EduKSX-Prototyp](https://github.com/MarkusKeller8200/EduKSX-Prototyp).
