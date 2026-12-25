<?php

namespace App\Setup;

use App\Models\AiSetting;
use App\Models\InferenceEndpoint;
use App\Models\LanguageModel;
use App\Models\ModelCapability;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Tool;
use EduKSX\Core\Access\Abilities;
use Illuminate\Support\Facades\DB;

/**
 * Grunddaten einer neuen Instanz: Rollen, Modellkatalog und Schweizer Anbieter aus KONZEPT-AI §6. Alle Modelle sind
 * ausgeschaltet und alle Anbieter «in Prüfung»: Freigeben kann nur die Schule. Bestehendes bleibt unverändert.
 */
final class BaseData
{
    /** Reservierter Name (RFC 2606), der nie auflösbar ist: Vor dem Einschalten trägt die Administration die Adresse ein. */
    private const NO_ADDRESS = 'https://bitte-eintragen.invalid/v1';

    private const ROLES = [
        'admin' => ['Administration', 'Betreibt die Plattform und hat alle Rechte, ausser Konten einzuschränken und das Aufheben zu bestätigen.', 'admin'],
        'editor' => ['Wissensredaktion', 'Pflegt Wissenssammlungen und Assistenten für die Organisation.', 'editor'],
        'staff' => ['Mitarbeitende', 'Alle Mitarbeitenden der Schule.', 'staff'],
        'privacy' => ['Datenschutz', 'Schränkt die Bearbeitung einzelner Konten ein. Das Aufheben braucht zwei Personen mit dieser Rolle.', 'privacy'],
        'president' => ['Schulpräsidium', 'Bestätigt das Aufheben einer Einschränkung, wenn eine zweite Person mit der Rolle «Datenschutz» fehlt.', 'president'],
        'learner' => ['Lernende', 'Vorbereitet, aber noch nicht zuweisbar: nur Chat mit freigegebenen Assistenten.', 'reader'],
    ];

    /** Kennung => Name, Herkunft, Lizenz, Grösse, Kontext, Modellkarte, Zweck, Fähigkeiten, Beschreibung (Stand 23.11.2026) */
    private const MODELS = [
        'swiss-ai/Apertus-v1.5-70B' => ['Apertus 1.5 70B', 'Swiss AI Initiative (ETH Zürich, EPFL, CSCS), Schweiz', null, '70 Mrd.', 262144, 'https://huggingface.co/swiss-ai', 'chat', ['text', 'reasoning', 'multilingual'], 'Vollständig offenes Schweizer Modell für Texte in vielen Sprachen.'],
        'swiss-ai/Apertus-v1.5-8B' => ['Apertus 1.5 8B', 'Swiss AI Initiative (ETH Zürich, EPFL, CSCS), Schweiz', null, '8 Mrd.', 262144, 'https://huggingface.co/swiss-ai', 'chat', ['text', 'multilingual', 'fast'], 'Klein und schnell, für kurze Aufgaben.'],
        'Qwen/Qwen3.5-397B-A17B' => ['Qwen3.5 397B', 'Qwen (Alibaba), China', null, '397 Mrd. (17 Mrd. aktiv)', null, 'https://huggingface.co/Qwen', 'chat', ['text', 'reasoning', 'code', 'vision'], 'Allzweckmodell mit Bildverständnis.'],
        'deepseek-ai/DeepSeek-V4.1-Flash' => ['DeepSeek V4.1 Flash', 'DeepSeek, China', 'MIT', '552 Mrd.', null, 'https://huggingface.co/deepseek-ai', 'chat', ['text', 'reasoning', 'code'], 'Stark beim Schlussfolgern und Programmieren, grosser Bedarf an GPU-Speicher.'],
        'zai-org/GLM-5.2' => ['GLM-5.2', 'Z.ai (Zhipu), China', 'MIT', '744 Mrd. (40 Mrd. aktiv)', 1000000, 'https://huggingface.co/zai-org', 'chat', ['text', 'reasoning', 'code', 'tools'], 'Stark bei Werkzeugen und langen Aufgaben, grosser Bedarf an GPU-Speicher.'],
        'moonshotai/Kimi-K3' => ['Kimi K3', 'Moonshot AI, China', null, '2,8 Bio.', 1000000, 'https://huggingface.co/moonshotai', 'chat', ['text', 'reasoning', 'code', 'tools'], 'Sehr grosses Modell, nur auf grosser Infrastruktur.'],
        'openai/gpt-oss-120b' => ['gpt-oss 120B', 'OpenAI, USA (offene Gewichte)', 'Apache 2.0', '117 Mrd.', 128000, 'https://huggingface.co/openai/gpt-oss-120b', 'chat', ['text', 'reasoning', 'tools'], 'Läuft auf einer einzelnen GPU mit 80 GB Speicher.'],
        'Qwen/Qwen3-Embedding-8B' => ['Qwen3 Embedding 8B', 'Qwen (Alibaba), China', 'Apache 2.0', '8 Mrd.', 32000, 'https://huggingface.co/Qwen', 'embedding', ['embedding'], 'Erzeugt den Suchindex der Wissenssammlungen, nicht für den Chat.'],
        'openai/whisper-large-v3' => ['Whisper large-v3', 'OpenAI, USA (offene Gewichte)', 'MIT', '1,55 Mrd.', null, 'https://huggingface.co/openai/whisper-large-v3', 'transcription', ['speech'], 'Wandelt Aufnahmen in Text um, Seite «Transkription».'],
    ];

    /** Name => Art, Standort laut Anbieter, Website, Bemerkung */
    private const ENDPOINTS = [
        'Interner KI-Server' => ['internal', 'eigener Serverraum', null, 'Adresse eintragen und beim Betrieb in AI_INTERNAL_HOSTS freigeben lassen.'],
        'Infomaniak' => ['ch_api', 'Genf', 'https://www.infomaniak.com', null],
        'PHOENIQS' => ['ch_api', 'Arlesheim BL', 'https://www.phoeniqs.com', null],
        'Swisscom Swiss AI Platform' => ['ch_api', 'Schweiz', 'https://www.swisscom.ch', null],
        'Safe Swiss Cloud' => ['ch_api', 'Zürich', 'https://www.safeswisscloud.ch', null],
        'Exoscale' => ['ch_gpu', 'Genf und Zürich', 'https://www.exoscale.com', 'Dedizierte Inferenz in der Zone Schweiz.'],
        'cloudscale.ch' => ['ch_gpu', 'Rümlang ZH und Lupfig AG', 'https://www.cloudscale.ch', 'Gemieteter GPU-Server, das Modell betreibt die Schule selbst.'],
    ];

    /** Name => Art, höchste Stufe, Beschreibung */
    private const TOOLS = [
        'Websuche' => ['web_search', 'public', 'Suchanfragen verlassen die Schule, darum nur bei «öffentlich». Braucht einen SearXNG-Server.'],
        'EduKSX-Codex' => ['eduksx', 'internal', 'Rechtssammlung: Erlasse von Bund, Kanton und Gemeinde nachschlagen.'],
        'EduKSX-Glossary' => ['eduksx', 'internal', 'Begriffe der Volksschule einheitlich erklären.'],
        'EduKSX-Flow' => ['eduksx', 'internal', 'Termine und Abläufe der Jahresplanung abfragen.'],
    ];

    /** @return bool ob etwas angelegt wurde */
    public static function install(): bool
    {
        return DB::transaction(function (): bool {
            // zwei Container, die gleichzeitig starten, legen nichts doppelt an
            DB::select("select pg_advisory_xact_lock(hashtext('eduksx-ai-base-data'))");
            AiSetting::current();
            if (Role::query()->exists()) {
                return false;
            }
            self::roles();
            self::catalog();

            return true;
        });
    }

    private static function roles(): void
    {
        foreach (self::ROLES as $key => [$name, $description, $coreRole]) {
            $role = Role::query()->create(['role_key' => $key, 'name' => $name, 'description' => $description, 'is_fixed' => $key === 'admin', 'is_assignable' => $key !== 'learner']);
            foreach ($key === 'admin' ? [] : Abilities::forRoles([$coreRole]) as $permission) {
                RolePermission::query()->create(['role_id' => $role->id, 'permission' => $permission]);
            }
        }
    }

    private static function catalog(): void
    {
        foreach (self::MODELS as $identifier => [$name, $origin, $license, $size, $context, $card, $purpose, $capabilities, $description]) {
            $model = LanguageModel::query()->create([
                'model_identifier' => $identifier, 'name' => $name, 'origin' => $origin, 'license' => $license, 'parameter_size' => $size, 'context_tokens' => $context,
                'model_card_url' => $card, 'purpose' => $purpose, 'description' => $description, 'is_enabled' => false,
            ]);
            foreach ($capabilities as $capability) {
                ModelCapability::query()->create(['model_id' => $model->id, 'capability' => $capability]);
            }
        }
        foreach (self::ENDPOINTS as $name => [$kind, $location, $url, $remarks]) {
            InferenceEndpoint::query()->create([
                'name' => $name, 'endpoint_kind' => $kind, 'location' => $location, 'base_url' => self::NO_ADDRESS, 'provider_url' => $url, 'remarks' => $remarks,
                'dpa_status' => $kind === 'internal' ? 'not_needed' : 'open', 'max_protection_level' => 'public', 'approval_status' => 'in_review', 'is_active' => false,
            ]);
        }
        foreach (self::TOOLS as $name => [$kind, $level, $description]) {
            Tool::query()->create(['name' => $name, 'tool_kind' => $kind, 'max_protection_level' => $level, 'description' => $description, 'is_enabled' => false]);
        }
    }
}
