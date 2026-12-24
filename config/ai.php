<?php

return [
    /* Organisation der Instanz (Betriebsart isoliert: eine Schule je Instanz); später die Plattform-ID aus EduKSX-Ident */
    'organization_id' => env('EDUKSX_ORGANIZATION_ID', '01937a00-0000-7000-8000-000000000001'),

    /*
    | Vorführung mit erfundenen Daten: simuliertes Modell, Demo-Konten ohne Passwort. Nur mit APP_ENV=local oder testing;
    | in jeder anderen Umgebung bricht der Start ab (App\Support\Demo).
    */
    'demo' => (bool) env('AI_DEMO', false),

    /*
    | Interne Adressen, die das Gateway ansprechen darf (Komma-Liste, Host oder Host:Port). Nur Betriebsorte der Art
    | «interner Server» und Werkzeuge der Arten «intern» und «EduKSX-Modul» dürfen private Adressen verwenden.
    */
    'internal_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('AI_INTERNAL_HOSTS', ''))))),

    'timeouts' => [
        'connect' => (int) env('AI_TIMEOUT_CONNECT', 10),
        'request' => (int) env('AI_TIMEOUT_REQUEST', 300),
        'transcription' => (int) env('AI_TIMEOUT_TRANSCRIPTION', 540),   // kürzer als der Auftrag (600)
        'tool' => (int) env('AI_TIMEOUT_TOOL', 15),
    ],

    'limits' => [
        'message_characters' => 20000,
        'attachment_bytes' => 10 * 1024 * 1024,
        'recording_bytes' => 25 * 1024 * 1024,   // Grenze der meisten Schnittstellen; Dockerfile: upload_max_filesize
        'attachments_per_message' => 5,
        'attachment_text_characters' => 60000,
        'knowledge_files_per_collection' => 200,
        'knowledge_results' => 6,
        'output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 4096),
        'messages_per_minute' => (int) env('AI_MESSAGES_PER_MINUTE', 20),
    ],

    'footer' => [
        'repository' => env('AI_REPOSITORY_URL', 'https://github.com/MarkusKeller8200/EduKSX-AI'),
        'build' => env('AI_BUILD', ''),
        'issues' => env('AI_ISSUES_URL', 'https://github.com/MarkusKeller8200/EduKSX-AI/issues'),
        'pages' => env('AI_PAGES_URL', ''),
        'support' => 'https://ko-fi.com/markussxch',
        'data_license' => env('AI_DATA_LICENSE_URL', ''),
    ],

    /* Angaben für Impressum und Datenschutzerklärung; leer = Hinweis, dass die Schule sie ergänzt */
    'legal' => [
        'operator' => env('AI_LEGAL_OPERATOR', ''),
        'contact' => env('AI_LEGAL_CONTACT', ''),
        'privacy_contact' => env('AI_LEGAL_PRIVACY_CONTACT', ''),
    ],
];
