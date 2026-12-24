<?php

namespace App\Setup;

use App\Jobs\IndexKnowledgeFile;
use App\Models\AiSetting;
use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\DefaultModel;
use App\Models\InferenceEndpoint;
use App\Models\KnowledgeCollection;
use App\Models\KnowledgeFile;
use App\Models\LanguageModel;
use App\Models\Message;
use App\Models\ModelCapability;
use App\Models\ModelDeployment;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Demo;
use App\Support\EncryptedFiles;
use App\Support\Links;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Vorführung: alle Personen, Dokumente und Unterhaltungen sind erfunden (Vorlage: Prototyp «interne-ki»). */
final class DemoData
{
    private const FILES = [
        'Schulordnung_2026.md' => "# Schulordnung der Schule Muster (erfunden)\n\n## Unterrichtszeiten\n\nDer Unterricht beginnt am Morgen um 8.15 Uhr und am Nachmittag um 13.45 Uhr. Die Lernenden sind fünf Minuten vor Beginn im Schulhaus.\n\n## Absenzen\n\nEltern melden eine Absenz bis 7.45 Uhr telefonisch oder über die Schul-App. Ab dem dritten Tag verlangt die Klassenlehrperson eine schriftliche Begründung.\n\n## Jokertage\n\nPro Schuljahr stehen zwei Jokertage zur Verfügung. Die Eltern melden sie mindestens drei Schultage im Voraus. An Besuchstagen und in der ersten Schulwoche sind keine Jokertage möglich.\n",
        'ICT-Nutzungsweisung.md' => "# ICT-Nutzungsweisung (erfunden)\n\n## Geräte\n\nSchulgeräte dürfen zu Hause für schulische Zwecke verwendet werden. Verlust und Schäden melden Mitarbeitende am gleichen Tag der Fachstelle ICT.\n\n## Künstliche Intelligenz\n\nFür Texte mit Personendaten ist nur EduKSX-AI mit der Schutzstufe «vertraulich» erlaubt. Ergebnisse prüft immer ein Mensch, bevor sie verwendet werden.\n",
    ];

    private const ICT = [
        'Passwort_zuruecksetzen.md' => "# Passwort zurücksetzen (erfunden)\n\n1. Im Verwaltungsportal unter «Konten» die Person suchen.\n2. «Passwort zurücksetzen» wählen. Es entsteht ein Einmal-Passwort.\n3. Das Einmal-Passwort persönlich übergeben. Beim ersten Anmelden muss ein neues Passwort gesetzt werden.\n",
        'Geraeteausgabe.md' => "# Geräteausgabe (erfunden)\n\nNeue Geräte gibt die Fachstelle ICT jeweils am Mittwoch zwischen 13 und 15 Uhr aus. Mitbringen: unterschriebene Nutzungsvereinbarung und Personalausweis. Ersatzgeräte stehen im Sekretariat bereit.\n",
    ];

    public static function install(): void
    {
        if (! Demo::enabled()) {
            throw new RuntimeException('Demo-Daten gibt es nur mit AI_DEMO=true und APP_ENV=local.');
        }
        if (User::query()->where('is_demo', true)->exists()) {
            return;
        }
        $files = DB::transaction(function (): array {
            self::settings();
            $models = self::models();
            $users = self::users();

            return self::content($users, $models);
        });
        foreach ($files as $file) {
            IndexKnowledgeFile::dispatchSync($file->organization_id, $file->id);
        }
    }

    private static function settings(): void
    {
        AiSetting::current()->fill([
            'display_name' => 'Schule Muster', 'postal_address' => 'Schulweg 1, 9999 Musterwil', 'email' => 'sekretariat@schule-muster.example', 'website' => 'https://schule-muster.example',
            'model_instructions' => 'Wir schreiben Schweizer Hochdeutsch (ss statt ß), sprechen Eltern mit «Sie» an und nennen keine Namen von Lernenden in Beispielen.',
        ])->save();
    }

    /** @return array<string, LanguageModel> */
    private static function models(): array
    {
        $endpoint = fn (string $name, string $kind, string $location, string $level): InferenceEndpoint => InferenceEndpoint::query()->create([
            'name' => $name, 'endpoint_kind' => $kind, 'location' => $location, 'base_url' => 'https://demo.invalid/v1', 'api_style' => 'demo', 'max_protection_level' => $level,
            'dpa_status' => $kind === 'internal' ? 'not_needed' : 'signed', 'approval_status' => 'approved', 'approved_on' => now()->toDateString(), 'is_active' => true,
            'remarks' => 'Simulation für die Vorführung, es verlässt keine Anfrage diesen Computer.',
        ]);
        $internal = $endpoint('Demo-Server (simuliert)', 'internal', 'dieser Computer', 'sensitive');
        $cloud = $endpoint('Demo-Anbieter (simuliert)', 'ch_api', 'Schweiz', 'internal');

        $models = [];
        foreach ([
            'text' => ['demo/text', 'Demo-Modell', 'chat', ['text', 'multilingual', 'tools'], $internal, 'Antwortet mit festen Beispieltexten.'],
            'vision' => ['demo/vision', 'Demo-Modell mit Bildern', 'chat', ['text', 'vision'], $internal, 'Nimmt auch Bilder an, antwortet mit festen Beispieltexten.'],
            'cloud' => ['demo/cloud', 'Demo-Modell beim Anbieter', 'chat', ['text', 'fast'], $cloud, 'Zeigt, dass ein Anbieter nur bis zu seiner Schutzstufe wählbar ist.'],
            'speech' => ['demo/speech', 'Demo-Transkription', 'transcription', ['speech'], $internal, 'Liefert immer denselben Beispieltext.'],
            'embedding' => ['demo/embedding', 'Demo-Suchindex', 'embedding', ['embedding'], $internal, 'Einfacher Suchindex für die Demo-Dokumente.'],
        ] as $key => [$identifier, $name, $purpose, $capabilities, $place, $description]) {
            $model = LanguageModel::query()->create(['model_identifier' => $identifier, 'name' => $name, 'origin' => 'Simulation', 'context_tokens' => 32000, 'purpose' => $purpose, 'description' => $description, 'is_enabled' => true]);
            foreach ($capabilities as $capability) {
                ModelCapability::query()->create(['model_id' => $model->id, 'capability' => $capability]);
            }
            ModelDeployment::query()->create(['model_id' => $model->id, 'inference_endpoint_id' => $place->id, 'priority' => 100]);
            $models[$key] = $model;
            if ($key === 'text') {
                foreach (['public', 'internal', 'confidential', 'sensitive'] as $level) {
                    DefaultModel::query()->create(['protection_level' => $level, 'model_id' => $model->id]);
                }
            }
        }

        return $models;
    }

    /** @return array<string, User> */
    private static function users(): array
    {
        $groups = [];
        foreach (['Schulleitung' => 'Schulleitungen aller Schulhäuser', 'Schulverwaltung' => 'Sekretariat, Finanzen, Personal', 'Lehrpersonen' => 'Alle Lehrpersonen', 'Fachstelle ICT' => 'Betrieb und Support'] as $name => $description) {
            $groups[$name] = UserGroup::query()->create(['name' => $name, 'description' => $description]);
        }
        $users = [];
        foreach ([
            'lea' => ['Lea Beispiel', 'admin', ['Fachstelle ICT', 'Schulverwaltung']],
            'beat' => ['Beat Beispiel', 'editor', ['Schulleitung']],
            'carla' => ['Carla Test', 'staff', ['Schulverwaltung']],
            'daniel' => ['Daniel Demo', 'staff', ['Lehrpersonen']],
            'eva' => ['Eva Erfunden', 'privacy', ['Schulverwaltung']],
            'fabio' => ['Fabio Fiktiv', 'privacy', ['Schulverwaltung']],
            'gina' => ['Gina Muster', 'president', []],
        ] as $key => [$name, $role, $members]) {
            $user = User::query()->forceCreate([
                'name' => $name, 'email' => str_replace(' ', '.', mb_strtolower($name)).'@schule-muster.example', 'is_demo' => true,
                'role_id' => Role::query()->where('role_key', $role)->firstOrFail()->id,
            ]);
            Links::sync($user->groups(), array_map(fn (string $g): string => $groups[$g]->id, $members));
            $users[$key] = $user;
        }

        return $users;
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, LanguageModel>  $models
     * @return list<KnowledgeFile>
     */
    private static function content(array $users, array $models): array
    {
        $rules = KnowledgeCollection::query()->create(['owner_id' => $users['beat']->id, 'name' => 'Reglemente und Weisungen', 'description' => 'Schulordnung und ICT-Nutzungsweisung', 'protection_level' => 'internal', 'sharing_scope' => 'organization']);
        $ict = KnowledgeCollection::query()->create(['owner_id' => $users['lea']->id, 'name' => 'ICT-Handbuch', 'description' => 'Anleitungen zu Geräten und Konten', 'protection_level' => 'internal', 'sharing_scope' => 'organization']);
        $files = [];
        foreach ([[$rules, self::FILES], [$ict, self::ICT]] as [$collection, $documents]) {
            foreach ($documents as $name => $text) {
                $files[] = KnowledgeFile::query()->create([
                    'knowledge_collection_id' => $collection->id, 'file_name' => $name, 'mime_type' => 'text/markdown', 'size_bytes' => strlen($text),
                    'storage_key' => EncryptedFiles::store('knowledge', $text), 'content_hash' => EncryptedFiles::hash($text), 'index_status' => 'pending',
                ]);
            }
        }

        $assistants = [];
        foreach ([
            ['Elternbrief-Helfer', '✉', 'Entwirft Briefe und E-Mails an Eltern im Ton der Schule.', 'Du schreibst Briefe an Eltern im Namen der Schule: sachlich, freundlich und kurz. Erfinde keine Namen von Lernenden. Biete am Schluss Rückfragen an das Sekretariat an.', ['Schreibe eine Einladung zum Elternabend.', 'Entwirf einen Elternbrief zum Schulausflug.'], $users['beat'], null],
            ['Einfache Sprache', 'Aa', 'Formuliert Texte in einfacher Sprache um.', 'Formuliere den Text in einfacher Sprache um: kurze Sätze, bekannte Wörter, eine Aussage pro Satz. Ändere die Bedeutung nicht.', ['Formuliere in einfacher Sprache: «Die Schulpflege hat die Anpassung der Blockzeiten beschlossen.»'], $users['beat'], null],
            ['ICT-Support', '⚙', 'Beantwortet Fragen zu Geräten und Konten aus dem ICT-Handbuch.', 'Beantworte Fragen nur mit dem ICT-Handbuch. Wenn die Antwort fehlt, verweise auf die Fachstelle ICT.', ['Wie setze ich ein Passwort zurück?', 'Wann gibt es neue Geräte?'], $users['lea'], $ict],
        ] as [$name, $symbol, $description, $instructions, $starters, $owner, $collection]) {
            $assistant = Assistant::query()->create(['owner_id' => $owner->id, 'name' => $name, 'symbol' => $symbol, 'description' => $description, 'instructions' => $instructions, 'starters' => $starters, 'protection_level' => 'internal', 'sharing_scope' => 'organization']);
            if ($collection !== null) {
                Links::sync($assistant->collections(), [$collection->id]);
            }
            $assistants[] = $assistant;
        }

        foreach ([$users['lea'], $users['carla']] as $user) {
            $conversation = Conversation::query()->create(['user_id' => $user->id, 'title' => 'Merkblatt Medienkompetenz kürzen', 'model_id' => $models['text']->id, 'protection_level' => 'internal', 'is_pinned' => true, 'last_activity_at' => now()->subDay()]);
            Message::query()->create(['conversation_id' => $conversation->id, 'position' => 1, 'author_role' => 'user', 'content' => 'Kannst du das Merkblatt zur Medienkompetenz auf eine Seite kürzen? Zielgruppe sind Eltern der 1. Sek.', 'created_at' => now()->subDay()]);
            Message::query()->create([
                'conversation_id' => $conversation->id, 'position' => 2, 'author_role' => 'assistant', 'created_at' => now()->subDay(), 'model_id' => $models['text']->id, 'model_label' => 'Demo-Modell',
                'endpoint_label' => 'Demo-Server (simuliert), dieser Computer', 'endpoint_kind' => 'internal', 'finish_reason' => 'complete', 'input_tokens' => 42, 'output_tokens' => 118, 'duration_ms' => 1900,
                'content' => "Gerne, hier ist ein Vorschlag mit vier Abschnitten:\n\n1. **Worum es geht:** Ihr Kind nutzt digitale Medien im Unterricht und zu Hause.\n2. **Was die Schule macht:** Unterricht nach Lehrplan 21 und klare Regeln zur Gerätenutzung.\n3. **Was Sie tun können:** Bildschirmzeiten gemeinsam festlegen und nachfragen.\n4. **Hilfe:** Die Klassenlehrperson ist die erste Ansprechperson.\n\n*Simulierte Antwort der Vorführung.*",
            ]);
        }

        return $files;
    }
}
