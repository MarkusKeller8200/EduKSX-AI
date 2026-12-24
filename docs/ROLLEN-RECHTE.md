# Rollen und Rechte – ai

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | `staff` | `privacy` | `president` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `accounts.confirm_lift` | Aufheben bestätigen, wenn die zweite Person fehlt | `ai:accounts.admin` | privileged |  |  |  |  |  | ✓ | ✓ |
| `accounts.restrict_processing` | Bearbeitung von Konten einschränken | `ai:accounts.admin` | privileged |  |  |  |  | ✓ |  | ✓ |
| `administration.access` | Verwaltung öffnen | `ai:administration.admin` | privileged |  |  | ✓ |  |  |  | ✓ |
| `assistants.share` | Assistenten freigeben | `ai:assistants.write` | normal |  | ✓ | ✓ |  |  |  | ✓ |
| `assistants.write` | Eigene Assistenten erstellen | `ai:assistants.write` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `attachments.write` | Dateien anhängen | `ai:attachments.write` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `confidential_data.process` | Vertrauliche Daten verarbeiten | `ai:confidential_data.write` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `conversations.write` | Chat verwenden | `ai:conversations.write` | normal | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `knowledge.share` | Wissenssammlungen freigeben | `ai:knowledge.write` | normal |  | ✓ | ✓ |  |  |  | ✓ |
| `knowledge.write` | Eigene Wissenssammlungen erstellen | `ai:knowledge.write` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `models.choose` | Modell wählen | `ai:models.write` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `transcriptions.write` | Transkription verwenden | `ai:transcriptions.write` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `web_search.use` | Websuche verwenden | `ai:web_search.write` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).
