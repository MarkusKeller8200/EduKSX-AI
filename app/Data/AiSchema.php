<?php

namespace App\Data;

use App\Enums\ModelPurpose;
use App\Enums\ProtectionLevel;
use EduKSX\Core\Data\DataClass;
use EduKSX\Core\Database\TableKind;

/**
 * Deutsche Beschreibung (DB-Standard A8), Datenklasse (B2) und Tabellenart (A3a) aller Tabellen des Moduls an einem Ort.
 * Der AppServiceProvider reicht sie an eduksx/core weiter; der Konformitätstest prüft, dass nichts fehlt.
 *
 * Je Spalte: [Datenklasse, Begriff, Verwendung, Werte]. Standardspalten (id, organization_id, created_at …) sind intern.
 */
final class AiSchema
{
    private const I = DataClass::Internal;

    private const P = DataClass::Personal;

    private const S = DataClass::Sensitive;

    private const X = DataClass::Secret;

    private const STANDARD = ['id', 'organization_id', 'created_at', 'created_by_id', 'updated_at', 'updated_by_id', 'lock_version', 'event_id'];

    /** @return array<string, array{kind: TableKind, table: array{0: string, 1: string, 2: string}, columns: array<string, array<int, mixed>>}> */
    private static function tables(): array
    {
        $levels = ProtectionLevel::labels();
        $level = [self::I, 'Schutzstufe', 'bestimmt zulässige Betriebsorte', $levels];
        $scope = [self::I, 'Freigabe', 'wer den Eintrag sieht', ['private' => 'nur ich', 'groups' => 'ausgewählte Gruppen', 'organization' => 'ganze Organisation']];
        $org = TableKind::Organization;

        return [
            'ai_settings' => ['kind' => $org, 'table' => ['Einstellungen der KI-Plattform', 'Organisation', 'Verwaltung › Organisation und › Datenschutz'], 'columns' => [
                'display_name' => [self::I, 'Name der Organisation', 'in Briefen und Antworten'],
                'postal_address' => [self::I, 'Postadresse', 'in Briefen'],
                'phone' => [self::I, 'Telefon Sekretariat', 'in Briefen'],
                'email' => [self::I, 'E-Mail Sekretariat', 'in Briefen'],
                'website' => [self::I, 'Website', 'in Antworten'],
                'model_instructions' => [self::I, 'Hinweis an das Modell', 'Ton und Regeln, jeder Unterhaltung vorangestellt'],
                'retention_days' => [self::I, 'Aufbewahrung (Tage)', 'danach werden Unterhaltungen gelöscht'],
                'default_protection_level' => [self::I, 'Schutzstufe neuer Unterhaltungen', 'Vorgabe', $levels],
                'usage_logging' => [self::I, 'Protokollierung', 'nie Inhalte', ['metadata' => 'nur Metadaten', 'off' => 'aus']],
                'personal_data_check' => [self::I, 'Personendaten prüfen', 'vor dem Senden eine höhere Stufe vorschlagen'],
                'show_error_notice' => [self::I, 'Hinweis «KI kann Fehler machen»', 'im Chat anzeigen'],
                'usage_limit_tokens' => [self::I, 'Nutzungslimit pro Person (Tokens)', 'leer = kein Limit'],
                'usage_window_hours' => [self::I, 'Zeitfenster (Stunden)', 'gleitend, für die Limits pro Person und pro Gruppe'],
            ]],
            'roles' => ['kind' => $org, 'table' => ['Rolle', 'Organisation', 'Verwaltung › Rollen & Rechte'], 'columns' => [
                'role_key' => [self::I, 'Schlüssel', 'admin, editor, staff, learner'],
                'name' => [self::I, 'Name', 'Anzeige'],
                'description' => [self::I, 'Beschreibung', 'Anzeige'],
                'is_fixed' => [self::I, 'Fest', 'nicht änderbar (Administration)'],
                'is_assignable' => [self::I, 'Zuweisbar', 'aus bei «Lernende», bis der Zugang geklärt ist'],
            ]],
            'role_permissions' => ['kind' => TableKind::Helper, 'table' => ['Recht einer Rolle', 'Organisation', 'Matrix in Verwaltung › Rollen & Rechte'], 'columns' => [
                'role_id' => [self::I, 'Rolle'],
                'permission' => [self::I, 'Recht', 'Schlüssel aus config/eduksx.php'],
            ]],
            'users' => ['kind' => $org, 'table' => ['Konto einer Person', 'Organisation', 'Verwaltung › Benutzer & Gruppen'], 'columns' => [
                'platform_id' => [self::I, 'Plattform-ID', 'Person in EduKSX-Ident, sobald verbunden'],
                'name' => [self::P, 'Name', 'Anzeige'],
                'email' => [self::P, 'E-Mail', 'Anmeldekennung'],
                'password' => [self::X, 'Passwort', 'nur als Prüfwert'],
                'remember_token' => [self::X, 'Merker', 'vom Framework verlangt, ungenutzt'],
                'role_id' => [self::I, 'Rolle', 'bestimmt die Rechte'],
                'two_factor_secret' => [self::X, 'Zweiter Faktor', 'Geheimnis der Authenticator-App, verschlüsselt'],
                'two_factor_recovery_codes' => [self::X, 'Wiederherstellungscodes', 'nur als Prüfwerte, verschlüsselt'],
                'two_factor_confirmed_at' => [self::I, 'Zweiter Faktor bestätigt am'],
                'two_factor_last_step' => [self::I, 'Letzter Zeitschritt', 'verhindert doppelte Verwendung eines Codes'],
                'is_blocked' => [self::I, 'Gesperrt', 'kein Zugang'],
                'is_demo' => [self::I, 'Demo-Konto', 'nur in der Vorführung'],
                'last_active_on' => [self::P, 'Zuletzt aktiv', 'nur das Datum'],
            ]],
            'user_groups' => ['kind' => $org, 'table' => ['Gruppe', 'Organisation', 'Freigabe von Assistenten und Sammlungen'], 'columns' => [
                'name' => [self::I, 'Gruppe'],
                'description' => [self::I, 'Beschreibung'],
                'source' => [self::I, 'Herkunft', 'wer die Gruppe pflegt', ['manual' => 'hier angelegt', 'ident' => 'aus EduKSX-Ident']],
                'usage_limit_tokens' => [self::I, 'Nutzungslimit der Gruppe (Tokens)', 'alle Mitglieder zusammen; leer = kein Limit'],
            ]],
            'user_group_members' => ['kind' => TableKind::Link, 'table' => ['Mitglied einer Gruppe', 'Organisation', 'Verwaltung › Benutzer & Gruppen'], 'columns' => [
                'user_group_id' => [self::I, 'Gruppe'],
                'user_id' => [self::P, 'Person'],
            ]],
            'usage_counters' => ['kind' => TableKind::Helper, 'table' => ['Verbrauch einer Person im Zeitfenster', 'persönlich', 'nur für das Nutzungslimit und nur solange eines gilt; gelöscht nach dem Fenster, spätestens nach 26 Stunden'], 'columns' => [
                'user_id' => [self::P, 'Person', 'sieht nur die Person selbst'],
                'period_started_at' => [self::P, 'Viertelstunde', 'Beginn'],
                'tokens' => [self::P, 'Tokens', 'Eingabe und Antwort zusammen'],
            ]],
            'inference_endpoints' => ['kind' => $org, 'table' => ['Betriebsort', 'Organisation', 'Ort, an dem Modelle rechnen; Verwaltung › Betriebsorte'], 'columns' => [
                'name' => [self::I, 'Name'],
                'endpoint_kind' => [self::I, 'Art', 'Betriebsmodell', ['internal' => 'interner Server', 'ch_api' => 'Schweizer Inferenz-API', 'ch_gpu' => 'Schweizer Cloud mit eigener GPU', 'foreign' => 'ausserhalb der Schweiz']],
                'location' => [self::I, 'Standort'],
                'base_url' => [self::I, 'Adresse', 'OpenAI-kompatible Schnittstelle'],
                'api_style' => [self::I, 'Schnittstelle', 'Protokoll', ['openai' => 'OpenAI-kompatibel', 'demo' => 'simuliert (nur Vorführung)']],
                'secret_reference' => [self::I, 'Zugangsschlüssel', 'nur der Verweis, nie der Schlüssel'],
                'infrastructure' => [self::I, 'Infrastruktur'],
                'certifications' => [self::I, 'Nachweise'],
                'subject_to_cloud_act' => [self::I, 'US CLOUD Act', 'Anbieter betroffen'],
                'dpa_status' => [self::I, 'Vertrag (ADV)', 'Auftragsdatenbearbeitung', ['not_needed' => 'nicht nötig', 'open' => 'offen', 'in_review' => 'in Prüfung', 'signed' => 'abgeschlossen']],
                'max_protection_level' => [self::I, 'Zulässig bis', 'höchste Schutzstufe', $levels],
                'approval_status' => [self::I, 'Freigabe', 'nach Datenschutzprüfung', ['in_review' => 'in Prüfung', 'approved' => 'freigegeben', 'rejected' => 'abgelehnt']],
                'approved_on' => [self::I, 'Geprüft am'],
                'approved_by_id' => [self::I, 'Geprüft von'],
                'is_active' => [self::I, 'Aktiv', 'erhält Anfragen'],
                'provider_url' => [self::I, 'Website des Anbieters'],
                'remarks' => [self::I, 'Bemerkung'],
            ]],
            'endpoint_checks' => ['kind' => TableKind::Helper, 'table' => ['Prüfung einer Verbindung', 'Organisation', 'alle 15 Minuten und auf Knopfdruck; Systemzustand'], 'columns' => [
                'inference_endpoint_id' => [self::I, 'Betriebsort'],
                'checked_at' => [self::I, 'Geprüft am'],
                'is_reachable' => [self::I, 'Erreichbar'],
                'latency_ms' => [self::I, 'Antwortzeit (ms)'],
                'gpu_load_percent' => [self::I, 'GPU-Auslastung (%)', 'nur bei eigener Hardware mit Messwert'],
                'message' => [self::I, 'Meldung', 'Fehlerart ohne Inhalte'],
            ]],
            'models' => ['kind' => $org, 'table' => ['Modell', 'Organisation', 'Katalog; neue Modelle sind ausgeschaltet'], 'columns' => [
                'model_identifier' => [self::I, 'Kennung', 'wird an die Schnittstelle übergeben'],
                'name' => [self::I, 'Anzeigename'],
                'origin' => [self::I, 'Herkunft'],
                'license' => [self::I, 'Lizenz'],
                'parameter_size' => [self::I, 'Grösse'],
                'context_tokens' => [self::I, 'Kontext (Tokens)'],
                'model_card_url' => [self::I, 'Modellkarte'],
                'purpose' => [self::I, 'Zweck', 'Einsatz', ['chat' => 'Chat', 'embedding' => 'Suchindex', 'transcription' => 'Sprache zu Text']],
                'description' => [self::I, 'Beschreibung'],
                'is_enabled' => [self::I, 'Freigeschaltet'],
                'access_scope' => [self::I, 'Zugang', 'wer das Modell verwenden darf, zusätzlich zur Schutzstufe', ['organization' => 'ganze Organisation', 'groups' => 'nur ausgewählte Gruppen']],
            ]],
            'model_groups' => ['kind' => TableKind::Link, 'table' => ['Zugang einer Gruppe zu einem Modell', 'Organisation', 'Verwaltung › Modelle; ohne Gruppe bleibt ein beschränktes Modell gesperrt'], 'columns' => [
                'model_id' => [self::I, 'Modell'],
                'user_group_id' => [self::I, 'Gruppe'],
            ]],
            'model_capabilities' => ['kind' => TableKind::Helper, 'table' => ['Fähigkeit eines Modells', 'Organisation', 'steuert Bildanhänge und Werkzeuge'], 'columns' => [
                'model_id' => [self::I, 'Modell'],
                'capability' => [self::I, 'Fähigkeit', 'Anzeige und Steuerung', ['text' => 'Text', 'reasoning' => 'Denkmodus', 'code' => 'Code', 'vision' => 'Bildverständnis', 'multilingual' => 'mehrsprachig', 'fast' => 'schnell', 'tools' => 'Werkzeuge', 'embedding' => 'Suchindex', 'speech' => 'Sprache zu Text']],
            ]],
            'model_deployments' => ['kind' => TableKind::Link, 'table' => ['Bereitstellung', 'Organisation', 'Modell läuft auf einem Betriebsort'], 'columns' => [
                'model_id' => [self::I, 'Modell'],
                'inference_endpoint_id' => [self::I, 'Betriebsort'],
                'remote_model_name' => [self::I, 'Name beim Betriebsort', 'falls abweichend von der Kennung'],
                'priority' => [self::I, 'Reihenfolge', 'kleiner = bevorzugt'],
            ]],
            'default_models' => ['kind' => TableKind::Helper, 'table' => ['Standardmodell je Schutzstufe', 'Organisation', 'Verwaltung › Modelle'], 'columns' => [
                'protection_level' => $level,
                'model_id' => [self::I, 'Modell'],
            ]],
            'tools' => ['kind' => $org, 'table' => ['Werkzeug', 'Organisation', 'Websuche und MCP-Anbindungen; Verwaltung › Werkzeuge'], 'columns' => [
                'name' => [self::I, 'Name'],
                'tool_kind' => [self::I, 'Art', 'Herkunft', ['web_search' => 'Websuche', 'eduksx' => 'EduKSX-Modul (MCP)', 'mcp' => 'andere MCP-Anbindung']],
                'description' => [self::I, 'Beschreibung'],
                'server_url' => [self::I, 'Adresse'],
                'secret_reference' => [self::I, 'Zugangsschlüssel', 'nur der Verweis, nie der Schlüssel'],
                'max_protection_level' => [self::I, 'Zulässig bis', 'höchste Schutzstufe', $levels],
                'is_enabled' => [self::I, 'Eingeschaltet'],
            ]],
            'knowledge_collections' => ['kind' => $org, 'table' => ['Wissenssammlung', 'Organisation', 'Dokumente für Antworten mit Quellen'], 'columns' => [
                'owner_id' => [self::P, 'Verantwortlich'],
                'name' => [self::I, 'Sammlung'],
                'description' => [self::I, 'Beschreibung'],
                'protection_level' => $level,
                'sharing_scope' => $scope,
            ]],
            'knowledge_files' => ['kind' => $org, 'table' => ['Datei einer Wissenssammlung', 'Organisation', 'Inhalt verschlüsselt in der Dateiablage'], 'columns' => [
                'knowledge_collection_id' => [self::I, 'Sammlung'],
                'file_name' => [self::P, 'Datei', 'Name, verschlüsselt'],
                'mime_type' => [self::I, 'Dateityp'],
                'size_bytes' => [self::I, 'Grösse (Bytes)'],
                'storage_key' => [self::I, 'Ablage'],
                'content_hash' => [self::I, 'Prüfwert', 'HMAC, verhindert Doppelte'],
                'index_status' => [self::I, 'Status', 'Suchindex', ['pending' => 'wartet', 'indexing' => 'wird indexiert', 'indexed' => 'indexiert', 'no_text' => 'ohne Text', 'failed' => 'Fehler']],
                'chunk_count' => [self::I, 'Abschnitte'],
                'indexed_at' => [self::I, 'Indexiert am'],
            ]],
            'knowledge_chunks' => ['kind' => TableKind::Helper, 'table' => ['Abschnitt einer Datei', 'Organisation', 'Suchindex; Text und Vektor verschlüsselt'], 'columns' => [
                'knowledge_file_id' => [self::I, 'Datei'],
                'position' => [self::I, 'Reihenfolge'],
                'location_label' => [self::I, 'Stelle', 'z. B. «Seite 3»'],
                'content' => [self::S, 'Text', 'verschlüsselt'],
                'embedding_model_id' => [self::I, 'Einbettungsmodell', 'leer = nur Stichwortsuche'],
                'embedding' => [self::S, 'Vektor', 'verschlüsselt'],
            ]],
            'assistants' => ['kind' => $org, 'table' => ['Assistent', 'Organisation', 'Anweisungen, Modell und Wissen für wiederkehrende Aufgaben'], 'columns' => [
                'owner_id' => [self::P, 'Erstellt von'],
                'name' => [self::I, 'Name'],
                'symbol' => [self::I, 'Symbol', 'ein bis zwei Zeichen'],
                'description' => [self::I, 'Kurzbeschreibung'],
                'instructions' => [self::I, 'Anweisungen', 'an das Modell'],
                'model_id' => [self::I, 'Modell', 'leer = Standardmodell'],
                'protection_level' => $level,
                'web_search' => [self::I, 'Websuche', 'nur bei «öffentlich»'],
                'starters' => [self::I, 'Gesprächsanfänge', 'höchstens sechs'],
                'sharing_scope' => $scope,
            ]],
            'assistant_collections' => ['kind' => TableKind::Link, 'table' => ['Wissen eines Assistenten', 'Organisation', 'Editor des Assistenten'], 'columns' => [
                'assistant_id' => [self::I, 'Assistent'],
                'knowledge_collection_id' => [self::I, 'Sammlung'],
            ]],
            'group_shares' => ['kind' => TableKind::Helper, 'table' => ['Freigabe an eine Gruppe', 'Organisation', 'Feld «Freigabe» bei Assistent und Sammlung'], 'columns' => [
                'user_group_id' => [self::I, 'Gruppe'],
                'assistant_id' => [self::I, 'Assistent'],
                'knowledge_collection_id' => [self::I, 'Sammlung'],
            ]],
            'favorites' => ['kind' => TableKind::Link, 'table' => ['Favorit einer Person', 'persönlich', 'Stern bei Assistenten'], 'columns' => [
                'user_id' => [self::P, 'Person'],
                'assistant_id' => [self::I, 'Assistent'],
            ]],
            'model_preferences' => ['kind' => TableKind::Link, 'table' => ['Eigene Wahl eines Modells', 'persönlich', 'Seite «Meine Modelle»: Favoriten und eigenes Standardmodell'], 'columns' => [
                'user_id' => [self::P, 'Person'],
                'model_id' => [self::I, 'Modell'],
                'favorite_position' => [self::I, 'Platz unter den Favoriten', 'leer = kein Favorit'],
                'is_default' => [self::I, 'Eigenes Standardmodell', 'höchstens eines je Person'],
            ]],
            'transcriptions' => ['kind' => TableKind::Personal, 'table' => ['Transkription', 'persönlich', 'Seite «Transkription»; Aufnahme gelöscht, sobald der Text vorliegt, Text nach 30 Tagen'], 'columns' => [
                'user_id' => [self::P, 'Person', 'wer hochgeladen und die Einwilligung bestätigt hat'],
                'title' => [self::S, 'Titel', 'Name der Datei, verschlüsselt'],
                'recording_kind' => [self::I, 'Art', 'bestimmt, ob es eine Einwilligung braucht', ['dictation' => 'eigenes Diktat', 'meeting' => 'Sitzung']],
                'concerns_individuals' => [self::I, 'Über einzelne Personen', 'nur bei Sitzungen; ja = nur auf dem eigenen Server'],
                'protection_level' => $level,
                'status' => [self::I, 'Status', 'Ablauf', ['pending' => 'wartet', 'running' => 'wird umgewandelt', 'done' => 'Text bereit', 'failed' => 'fehlgeschlagen', 'expired' => 'Text nach Ablauf der Frist gelöscht']],
                'failure_message' => [self::I, 'Grund', 'Fehlerart ohne Inhalte'],
                'mime_type' => [self::I, 'Dateityp'],
                'size_bytes' => [self::I, 'Grösse (Bytes)'],
                'storage_key' => [self::I, 'Ablage', 'verschlüsselte Aufnahme; leer, sobald sie gelöscht ist'],
                'content' => [self::S, 'Text', 'verschlüsselt'],
                'model_id' => [self::I, 'Modell'],
                'model_label' => [self::I, 'Modell (Text)', 'Stand bei der Umwandlung (Ausnahme A2)'],
                'inference_endpoint_id' => [self::I, 'Betriebsort'],
                'endpoint_label' => [self::I, 'Betriebsort (Text)', 'Stand beim Hochladen; auf ihn bezieht sich die Einwilligung (Ausnahme A2)'],
                'consent_confirmed_at' => [self::I, 'Einwilligung bestätigt am', 'nur bei Sitzungen; ohne Namen der Teilnehmenden'],
                'consent_text_version' => [self::I, 'Version des Informationstextes', 'App\\Transcription\\MeetingNotice'],
                'completed_at' => [self::I, 'Umgewandelt am'],
            ]],
            'conversations' => ['kind' => TableKind::Personal, 'table' => ['Unterhaltung', 'persönlich', 'Seite «Chat»; nach der Aufbewahrungsfrist gelöscht, angeheftete ausgenommen'], 'columns' => [
                'user_id' => [self::P, 'Person'],
                'title' => [self::S, 'Titel', 'verschlüsselt'],
                'model_id' => [self::I, 'Modell', 'leer = nach Zweck oder «Auto»'],
                'model_purpose' => [self::I, 'Zweck', 'Wahl nach Zweck statt nach Modell; leer = «Auto»', ModelPurpose::labels()],
                'assistant_id' => [self::I, 'Assistent'],
                'protection_level' => $level,
                'web_search' => [self::I, 'Websuche', 'nur bei «öffentlich»'],
                'is_pinned' => [self::I, 'Angeheftet', 'von der Löschfrist ausgenommen'],
                'transcription_id' => [self::I, 'Transkription', 'Herkunft; wird mit ihr gelöscht und lässt sich nicht anheften'],
                'last_activity_at' => [self::P, 'Letzte Änderung', 'Sortierung und Löschfrist'],
            ]],
            'conversation_collections' => ['kind' => TableKind::Link, 'table' => ['Wissen einer Unterhaltung', 'persönlich', 'Auswahl «Wissen» im Chat'], 'columns' => [
                'conversation_id' => [self::I, 'Unterhaltung'],
                'knowledge_collection_id' => [self::I, 'Sammlung'],
            ]],
            'messages' => ['kind' => TableKind::Helper, 'table' => ['Nachricht', 'persönlich', 'Frage oder Antwort; Inhalt verschlüsselt'], 'columns' => [
                'conversation_id' => [self::I, 'Unterhaltung'],
                'position' => [self::I, 'Reihenfolge'],
                'author_role' => [self::I, 'Von', 'wer schreibt', ['user' => 'Person', 'assistant' => 'Modell']],
                'content' => [self::S, 'Inhalt', 'verschlüsselt'],
                'model_id' => [self::I, 'Modell'],
                'model_label' => [self::I, 'Modell (Text)', 'Stand bei der Antwort (Ausnahme A2)'],
                'inference_endpoint_id' => [self::I, 'Betriebsort'],
                'endpoint_label' => [self::I, 'Betriebsort (Text)', 'Stand bei der Antwort (Ausnahme A2)'],
                'endpoint_kind' => [self::I, 'Art des Betriebsorts', 'Stand bei der Antwort (Ausnahme A2)', ['internal' => 'interner Server', 'ch_api' => 'Schweizer Inferenz-API', 'ch_gpu' => 'Schweizer Cloud mit eigener GPU', 'foreign' => 'ausserhalb der Schweiz']],
                'tools_used' => [self::I, 'Werkzeuge', 'Namen der genutzten Werkzeuge'],
                'input_tokens' => [self::I, 'Tokens Eingabe'],
                'output_tokens' => [self::I, 'Tokens Antwort'],
                'duration_ms' => [self::I, 'Dauer (ms)'],
                'finish_reason' => [self::I, 'Ende', 'wie die Antwort endete', ['complete' => 'vollständig', 'length' => 'Länge erreicht', 'stopped' => 'abgebrochen', 'error' => 'Fehler']],
                'feedback' => [self::I, 'Rückmeldung', 'Daumen', ['helpful' => 'hilfreich', 'not_helpful' => 'nicht hilfreich']],
                'feedback_reason' => [self::I, 'Grund', 'bei «nicht hilfreich»', ['wrong' => 'inhaltlich falsch', 'incomplete' => 'unvollständig', 'not_useful' => 'nicht hilfreich', 'tone' => 'unpassend für die Schule', 'other' => 'anderes']],
                'feedback_comment' => [self::S, 'Bemerkung', 'freiwillig, verschlüsselt'],
            ]],
            'message_attachments' => ['kind' => TableKind::Helper, 'table' => ['Anhang', 'persönlich', 'Datei zu einer Nachricht; gelöscht mit der Unterhaltung'], 'columns' => [
                'user_id' => [self::P, 'Person', 'wer die Datei hochgeladen hat'],
                'message_id' => [self::I, 'Nachricht', 'leer, bis die Nachricht gesendet ist'],
                'file_name' => [self::S, 'Datei', 'Name, verschlüsselt'],
                'mime_type' => [self::I, 'Dateityp'],
                'size_bytes' => [self::I, 'Grösse (Bytes)'],
                'storage_key' => [self::I, 'Ablage'],
                'extracted_text' => [self::S, 'Text der Datei', 'verschlüsselt, geht mit der Frage an das Modell'],
            ]],
            'message_sources' => ['kind' => TableKind::Helper, 'table' => ['Quelle einer Antwort', 'persönlich', 'Liste «Quellen» unter der Antwort'], 'columns' => [
                'message_id' => [self::I, 'Nachricht'],
                'position' => [self::I, 'Nummer', '[1], [2] … im Text'],
                'knowledge_chunk_id' => [self::I, 'Abschnitt', 'leer, wenn gelöscht'],
                'title' => [self::S, 'Quelle', 'Datei oder Seite, Stand bei der Antwort, verschlüsselt'],
                'location_label' => [self::I, 'Stelle'],
                'url' => [self::S, 'Adresse', 'nur bei der Websuche, verschlüsselt'],
            ]],
            'usage_events' => ['kind' => TableKind::Log, 'table' => ['Anfrage an ein Modell', 'Organisation', 'nur Metadaten ohne Person, nie Inhalte; gelöscht nach der Aufbewahrungsfrist'], 'columns' => [
                'occurred_at' => [self::I, 'Zeitpunkt'],
                'model_id' => [self::I, 'Modell'],
                'inference_endpoint_id' => [self::I, 'Betriebsort'],
                'protection_level' => $level,
                'input_tokens' => [self::I, 'Tokens Eingabe'],
                'output_tokens' => [self::I, 'Tokens Antwort'],
                'duration_ms' => [self::I, 'Dauer (ms)'],
                'outcome' => [self::I, 'Ergebnis', 'Ausgang', ['ok' => 'beantwortet', 'stopped' => 'abgebrochen', 'error' => 'Fehler', 'blocked' => 'abgewiesen, Modell oder Betriebsort nicht zulässig']],
                'personal_data_hint' => [self::I, 'Hinweis Personendaten', 'Prüfung hat angeschlagen'],
            ]],
        ];
    }

    /** @return list<string> */
    public static function names(): array
    {
        return array_keys(self::tables());
    }

    /** @return array<string, array<string, DataClass>> */
    public static function dataClasses(): array
    {
        return array_map(
            fn (array $t): array => array_fill_keys(self::STANDARD, self::I) + array_map(fn (array $c): DataClass => $c[0], $t['columns']),
            self::tables(),
        );
    }

    /** @return array<string, array{table: array{0: string, 1: string, 2: string}, columns: array<string, array<int, mixed>>}> */
    public static function descriptions(): array
    {
        return array_map(fn (array $t): array => [
            'table' => $t['table'],
            'columns' => array_map(fn (array $c): array => array_slice($c, 1), $t['columns']),
        ], self::tables());
    }

    /** @return array<string, TableKind> */
    public static function kinds(): array
    {
        return array_map(fn (array $t): TableKind => $t['kind'], self::tables());
    }

    /** @return array<string, array<string, mixed>> Zwecke der Bearbeitung (B9); Verzeichnis: docs/DATENSCHUTZ-VERZEICHNIS.md */
    public static function purposes(): array
    {
        $basis = 'Aufgabenerfüllung der Schule (IDG § 8); Rechtsgrundlage je Schule ZU PRÜFEN';

        return [
            'chat' => [
                'purpose' => 'Chat mit offenen Sprachmodellen für Aufgaben der Schule', 'basis' => $basis, 'scope' => 'personal',
                'subjects' => 'Mitarbeitende; Personen, die in Eingaben und Anhängen vorkommen',
                'recipients' => 'nur die Person selbst; Inhalte zur Berechnung an den freigegebenen Betriebsort',
                'retention' => 'einstellbar 1 bis 365 Tage ohne Änderung (Vorgabe 90), angeheftete bis zum Löschen durch die Person',
                'tables' => ['conversations', 'conversation_collections', 'messages', 'message_attachments', 'message_sources', 'favorites', 'model_preferences'],
                'operations' => ['listConversations', 'createConversation', 'getConversation', 'updateConversation', 'deleteConversation', 'listMessages', 'createMessage', 'regenerateMessage', 'rateMessage', 'createAttachment', 'deleteAttachment', 'downloadAttachment', 'addFavorite', 'removeFavorite', 'listModels'],
            ],
            'transcription' => [
                'purpose' => 'Eigene Diktate und Sitzungen in Text umwandeln', 'basis' => $basis.'; bei Sitzungen zusätzlich Einwilligung aller Teilnehmenden', 'scope' => 'personal',
                'subjects' => 'Mitarbeitende; Teilnehmende von Sitzungen und Personen, über die gesprochen wird',
                'recipients' => 'nur die Person selbst; Aufnahme zur Umwandlung an den freigegebenen Betriebsort, bei Gesprächen über einzelne Personen nur auf dem eigenen Server',
                'retention' => 'Aufnahme bis der Text vorliegt, höchstens 24 Stunden; Text 30 Tage; Eintrag ohne Text, solange es daraus begonnene Unterhaltungen gibt',
                'tables' => ['transcriptions'], 'operations' => [],
            ],
            'knowledge' => [
                'purpose' => 'Assistenten und Wissenssammlungen für wiederkehrende Aufgaben', 'basis' => $basis, 'scope' => 'organization',
                'subjects' => 'Mitarbeitende als Verantwortliche; Personen in Dokumenten',
                'recipients' => 'Personen nach Freigabe (nur ich, Gruppen, Organisation)',
                'retention' => 'bis zum Löschen durch die verantwortliche Person oder die Administration',
                'tables' => ['knowledge_collections', 'knowledge_files', 'knowledge_chunks', 'assistants', 'assistant_collections', 'group_shares'],
                'operations' => ['listAssistants', 'listKnowledgeCollections'],
            ],
            'access' => [
                'purpose' => 'Konten, Rollen und Gruppen', 'basis' => $basis, 'scope' => 'organization', 'subjects' => 'Mitarbeitende',
                'recipients' => 'Administration', 'retention' => 'bis zum Austritt; Löschung durch die Administration',
                'tables' => ['users', 'roles', 'role_permissions', 'user_groups', 'user_group_members', 'auth_passkeys', 'identity_links'], 'operations' => [],
            ],
            'restriction' => [
                'purpose' => 'Einschränkung der Bearbeitung auf Gesuch oder bei bestrittener Richtigkeit', 'basis' => $basis, 'scope' => 'organization', 'subjects' => 'Mitarbeitende',
                'recipients' => 'Personen mit der Rolle «Datenschutz»; die Administration sieht nur, dass ein Konto eingeschränkt ist',
                'retention' => 'bis zur Aufhebung; Nachweis im Sicherheitsprotokoll 5 Jahre',
                'tables' => ['processing_restrictions', 'processing_restriction_watch'], 'operations' => [],
            ],
            'usage_limit' => [
                'purpose' => 'Nutzungslimit: Rechenleistung und Kosten gerecht verteilen', 'basis' => $basis, 'scope' => 'personal', 'subjects' => 'Mitarbeitende',
                'recipients' => 'nur die Person selbst; die Administration sieht keinen Verbrauch',
                'retention' => 'Zeitfenster des Limits (1 bis 24 Stunden), gelöscht spätestens 2 Stunden danach', 'tables' => ['usage_counters'], 'operations' => ['createMessage', 'regenerateMessage'],
            ],
            'operation' => [
                'purpose' => 'Betrieb und Freigabe von Modellen, Betriebsorten und Werkzeugen', 'basis' => $basis, 'scope' => 'organization',
                'subjects' => 'Administration (wer geprüft und geändert hat)', 'recipients' => 'Administration', 'retention' => 'solange im Einsatz; Prüfungen der Verbindung 30 Tage',
                'tables' => ['ai_settings', 'inference_endpoints', 'endpoint_checks', 'models', 'model_groups', 'model_capabilities', 'model_deployments', 'default_models', 'tools', 'settings'],
                'operations' => ['listModels'],
            ],
            'accountability' => [
                'purpose' => 'Nachvollziehbarkeit, Sicherheit und Nutzung ohne Inhalte', 'basis' => $basis, 'scope' => 'organization', 'subjects' => 'Mitarbeitende',
                'recipients' => 'Administration', 'retention' => 'Nutzung wie Unterhaltungen; Sicherheitsprotokoll 365 Tage bzw. 5 Jahre für Rollen und Freigaben',
                'tables' => ['usage_events', 'data_changes', 'security_events'], 'operations' => [],
            ],
        ];
    }
}
