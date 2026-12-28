<?php

use App\Http\Middleware\EnsureSecondFactor;

// Abweichungen von vendor/eduksx/core/config/eduksx.php; zusammengeführt wird nur auf oberster Ebene, darum ganze Abschnitte.

// Anmeldung mit EduKSX-Ident: ein, sobald Aussteller und Client-ID gesetzt sind; ergänzt das lokale Login
$ident = (string) env('EDUKSX_IDENT_ISSUER') !== '' && (string) env('EDUKSX_IDENT_CLIENT_ID') !== '';

return [
    'module' => 'ai',   // Eintrag im Modulregister offen (KONZEPT-AI §4)
    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-AI',
        'operation_mode' => 'isolated',   // eine Schule je Instanz (Entscheid 28.12.2026)
        'api_versions' => ['v1'],
        'scopes_offered' => [],
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => [],
        'classification' => 'confidential',
        'data_license' => null,
        'standards' => ['db' => '1.6', 'api' => '1.4'],
        'urls' => [
            'openapi' => '/openapi/ai-v1.json',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-AI/security',
        ],
        'ui' => null,
    ],

    /*
    | Rechte des Moduls und Vorgabe je Rolle (KONZEPT-AI §6 «Rechte»). Welche Rechte eine Rolle wirklich hat, steht in
    | `role_permissions` und ist unter Verwaltung › Rollen & Rechte änderbar; nur die Administration ist fest. `reader`
    | entspricht der Rolle «Lernende», die vorbereitet, aber nicht zuweisbar ist (AI8 offen).
    */
    'access' => [
        'abilities' => [
            'conversations.write' => ['scope_action' => 'write', 'label' => 'Chat verwenden'],
            'attachments.write' => ['scope_action' => 'write', 'label' => 'Dateien anhängen'],
            'transcriptions.write' => ['scope_action' => 'write', 'label' => 'Transkription verwenden'],
            'web_search.use' => ['scope_action' => 'write', 'label' => 'Websuche verwenden'],
            'models.choose' => ['scope_action' => 'write', 'label' => 'Modell wählen'],
            'assistants.write' => ['scope_action' => 'write', 'label' => 'Eigene Assistenten erstellen'],
            'assistants.share' => ['scope_action' => 'write', 'label' => 'Assistenten freigeben'],
            'knowledge.write' => ['scope_action' => 'write', 'label' => 'Eigene Wissenssammlungen erstellen'],
            'knowledge.share' => ['scope_action' => 'write', 'label' => 'Wissenssammlungen freigeben'],
            'confidential_data.process' => ['scope_action' => 'write', 'label' => 'Vertrauliche Daten verarbeiten'],
            'administration.access' => ['scope_action' => 'admin', 'label' => 'Verwaltung öffnen'],
            'accounts.restrict_processing' => ['scope_action' => 'admin', 'label' => 'Bearbeitung von Konten einschränken'],
            'accounts.confirm_lift' => ['scope_action' => 'admin', 'label' => 'Aufheben bestätigen, wenn die zweite Person fehlt'],
        ],
        'roles' => [
            'reader' => ['conversations.write'],
            'staff' => ['reader', 'attachments.write', 'transcriptions.write', 'web_search.use', 'models.choose', 'assistants.write', 'knowledge.write', 'confidential_data.process'],
            // Einschränken setzt nie die Administration (Rollenkonzept E84 f), darum erbt «admin» dieses Recht nicht
            'privacy' => ['staff', 'accounts.restrict_processing'],
            // Weg des Schulpräsidiums (E84 h), aus demselben Grund getrennt
            'president' => ['staff', 'accounts.confirm_lift'],
            'editor' => ['staff', 'assistants.share', 'knowledge.share'],
            'admin' => ['editor', 'administration.access'],
        ],
    ],

    'health' => [
        'checks' => ['database', 'migrations', 'queue', 'storage'],
        'critical' => ['database', 'migrations'],
    ],

    'routes' => ['manifest' => true, 'health' => true],

    'logging' => [
        'mask_keys' => [
            'content', 'title', 'instructions', 'model_instructions', 'starters', 'extracted_text', 'file_name', 'feedback_comment',
            'description', 'query', 'email', 'name', 'display_name', 'postal_address', 'phone', 'token', 'code', 'secret_reference',
        ],
        'package' => [
            'public_key' => env('EDUKSX_SUPPORT_PUBLIC_KEY'),
            'sources' => null,
            'directory' => null,
            'max_days' => 31,
            'max_bytes' => 20 * 1024 * 1024,
            'retention_days' => 30,
        ],
    ],

    'security_log' => [
        'table' => 'security_events',
        'retention_days' => 365,
        'retention' => ['roles' => 1825, 'approvals' => 1825, 'sensitive' => 1825, 'emergency' => 1825, 'holds' => 365],
        'categories' => ['account.' => 'roles', 'endpoint.' => 'approvals', 'knowledge.sent_to_provider' => 'sensitive'],
        'end_actions' => [],
        'max_days' => 3650,
        'denied_window_minutes' => 60,
    ],

    'mail_log' => [
        'enabled' => false, 'table' => 'mail_log', 'retention_days' => 90, 'namespaces' => [], 'kinds' => [],
    ],

    // Sicherungen macht der Betrieb (pg_dump und Ablage), nicht die Anwendung
    'backups' => [
        'features' => ['list' => false, 'create' => false, 'download' => false, 'restore_command' => false],
        'sensitive' => true, 'download_sensitive' => false, 'self_hosted' => false, 'public_key' => null,
        'path' => null, 'work_path' => null, 'operation_path' => null, 'environments' => [],
        'skip_tables' => ['sessions', 'cache', 'cache_locks'], 'retention_days' => 30, 'manifest_retention_days' => 365,
        'max_age_hours' => 26, 'list_limit' => 30, 'routes' => false, 'route_path' => 'admin/sicherungen', 'middleware' => null,
    ],

    'schedule' => true,

    'auth' => [
        'local' => (bool) env('EDUKSX_AUTH_LOCAL', true),
        'admin_paths' => ['admin', 'admin/*', 'einschraenkungen', 'einschraenkungen/*', 'aufhebungen', 'aufhebungen/*'],   // 30 Minuten Leerlauf (AN5)
        'login_path' => '/anmelden',
        'password_blocklist' => env('EDUKSX_PASSWORD_BLOCKLIST'),
        'step_up_minutes' => 10,
        'passkeys' => [
            'rp_id' => env('EDUKSX_PASSKEYS_RP_ID'),
            'rp_name' => 'EduKSX-AI',
            'origins' => array_values(array_filter(explode(',', (string) env('EDUKSX_PASSKEYS_ORIGINS', '')))),
        ],
    ],

    // Modulwechsel in der Kopfzeile (#15): Liste aus Ident bei der Anmeldung, sonst EDUKSX_MODULES als JSON. Nur https-Adressen
    'modules_from_ident' => ['url' => $ident ? (env('EDUKSX_IDENT_URL') ?: env('EDUKSX_IDENT_ISSUER')) : null, 'timeout' => 2],
    'modules' => (array) json_decode((string) env('EDUKSX_MODULES', '[]'), true),

    'federation' => [
        'routes' => $ident,
        'prefix' => 'anmelden/extern',
        'middleware' => ['web'],
        'discovery_ttl' => 3600,
        'jwks_ttl' => 3600,
        'jwks_refresh_seconds' => 60,
        'leeway' => 60,
        'after_logout' => '/anmelden',
        'guard' => null,
        'mixed_allowed' => false,
        'profile_claims' => [],
        'link_requests' => false,
        'backchannel_logout' => false,
        'ident_provider' => $ident ? 'ident' : null,
        'providers' => $ident ? [
            'ident' => [
                'kind' => 'generic',
                'issuer' => env('EDUKSX_IDENT_ISSUER'),
                'client_id' => env('EDUKSX_IDENT_CLIENT_ID'),
                'scopes' => ['openid'],
                'second_factor' => false,
                'label' => 'EduKSX-Ident',
            ],
        ] : [],
    ],

    'step_up' => [
        'routes' => false, 'path' => 'bestaetigen', 'middleware' => ['web', 'auth', EnsureSecondFactor::class],
        'view' => 'eduksx::step-up', 'home' => '/', 'own_factor' => false,
    ],

    'rate_limit' => ['api' => (int) env('EDUKSX_RATE_LIMIT_API', 240)],

    // Interne Anwendung: Suchmaschinen bleiben überall ausgeschlossen
    /* Suchmaschinen (Modulvorlage S5, S6): nur in Produktion und nur die Seiten, die ohne Anmeldung lesbar sind */
    'search_index' => [
        'enabled' => true,
        'public_paths' => ['/hilfe', '/ki-hinweise', '/datenschutz', '/rechtliches', '/impressum'],
        'asset_paths' => ['/build/'],
        'setting' => null,
    ],

    'security_headers' => ['frame_src' => ["'self'"], 'hsts' => 'max-age=31536000; includeSubDomains'],
];
