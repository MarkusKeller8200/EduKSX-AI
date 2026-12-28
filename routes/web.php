<?php

use App\Http\Controllers\Admin\EndpointController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\ModelController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StatusController;
use App\Http\Controllers\Admin\ToolController;
use App\Http\Controllers\Admin\UsageLimitController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordSetupController;
use App\Http\Controllers\Auth\SecurityController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\LiftController;
use App\Http\Controllers\ModelPreferenceController;
use App\Http\Controllers\MyDataController;
use App\Http\Controllers\MyRightsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RestrictionController;
use App\Http\Controllers\TranscriptionController;
use Illuminate\Support\Facades\Route;

// Für alle, auch ohne Anmeldung (Modulvorlage MV8)
Route::get('/hilfe', [PageController::class, 'help']);
Route::get('/datenschutz', [PageController::class, 'privacy']);
Route::get('/rechtliches', [PageController::class, 'legal']);
Route::get('/impressum', [PageController::class, 'imprint']);
Route::get('/ki-hinweise', [PageController::class, 'ai']);
Route::get('/versionen', [PageController::class, 'versions']);
Route::get('/entwickler', [PageController::class, 'developer']);
Route::get('/sitemap', [PageController::class, 'sitemap']);
Route::get('/api/docs', [PageController::class, 'apiDocs']);
Route::get('/openapi/ai-v1.json', fn () => response()->file(base_path('openapi/ai-v1.json'), ['Content-Type' => 'application/json']));

Route::middleware('guest')->group(function (): void {
    Route::get('/anmelden', [LoginController::class, 'create'])->name('login');
    Route::post('/anmelden', [LoginController::class, 'store']);
    Route::get('/anmelden/code', [LoginController::class, 'code']);
    Route::post('/anmelden/code', [LoginController::class, 'verifyCode']);
    Route::post('/anmelden/passkey/optionen', [LoginController::class, 'passkeyOptions'])->middleware('throttle:30,1')->block();
    Route::post('/anmelden/passkey', [LoginController::class, 'passkey'])->middleware('throttle:30,1')->block();
    Route::post('/anmelden/demo/{user}', [LoginController::class, 'demo']);
});
Route::get('/passwort/{user}', [PasswordSetupController::class, 'create'])->name('password.setup')->middleware('throttle:30,1');
Route::post('/passwort/{user}', [PasswordSetupController::class, 'store'])->middleware('throttle:30,1');

Route::middleware('auth')->group(function (): void {
    Route::post('/abmelden', [LoginController::class, 'destroy']);

    Route::get('/', ChatController::class)->name('home');
    Route::get('/chat/{conversation}', ChatController::class);

    Route::get('/assistenten', [AssistantController::class, 'index']);
    Route::get('/assistenten/neu', [AssistantController::class, 'create']);
    Route::post('/assistenten', [AssistantController::class, 'store']);
    Route::post('/assistenten/import', [AssistantController::class, 'import']);
    Route::get('/assistenten/{assistant}/bearbeiten', [AssistantController::class, 'edit']);
    Route::get('/assistenten/{assistant}/export', [AssistantController::class, 'export']);
    Route::put('/assistenten/{assistant}', [AssistantController::class, 'update']);
    Route::delete('/assistenten/{assistant}', [AssistantController::class, 'destroy']);

    Route::get('/wissen', [KnowledgeController::class, 'index']);
    Route::get('/wissen/neu', [KnowledgeController::class, 'create']);
    Route::post('/wissen', [KnowledgeController::class, 'store']);
    Route::get('/wissen/{collection}', [KnowledgeController::class, 'show']);
    Route::get('/wissen/{collection}/bearbeiten', [KnowledgeController::class, 'edit']);
    Route::put('/wissen/{collection}', [KnowledgeController::class, 'update']);
    Route::delete('/wissen/{collection}', [KnowledgeController::class, 'destroy']);
    Route::post('/wissen/{collection}/dateien', [KnowledgeController::class, 'upload'])->middleware('throttle:uploads');
    Route::post('/wissen/{collection}/indexieren', [KnowledgeController::class, 'reindex']);
    Route::get('/wissen/{collection}/dateien/{file}', [KnowledgeController::class, 'download']);
    Route::delete('/wissen/{collection}/dateien/{file}', [KnowledgeController::class, 'destroyFile']);

    Route::get('/transkription', [TranscriptionController::class, 'index']);
    Route::post('/transkription', [TranscriptionController::class, 'store'])->middleware('throttle:uploads');
    Route::get('/transkription/{transcription}', [TranscriptionController::class, 'show']);
    Route::get('/transkription/{transcription}/text', [TranscriptionController::class, 'download']);
    Route::post('/transkription/{transcription}/unterhaltung', [TranscriptionController::class, 'converse']);
    Route::delete('/transkription/{transcription}', [TranscriptionController::class, 'destroy']);

    Route::get('/konto/modelle', [ModelPreferenceController::class, 'edit']);
    Route::put('/konto/modelle', [ModelPreferenceController::class, 'update']);
    Route::get('/konto/rechte', MyRightsController::class);
    Route::get('/konto/daten', [MyDataController::class, 'show']);
    Route::get('/konto/daten/export', [MyDataController::class, 'download'])->middleware('throttle:5,10');
    Route::get('/konto/sicherheit', [SecurityController::class, 'show']);
    Route::post('/konto/passkeys/optionen', [SecurityController::class, 'passkeyOptions'])->block();
    Route::post('/konto/passkeys', [SecurityController::class, 'storePasskey'])->block();
    Route::delete('/konto/passkeys/{passkey}', [SecurityController::class, 'destroyPasskey']);
    Route::post('/konto/zweiter-faktor', [SecurityController::class, 'startTwoFactor']);
    Route::put('/konto/zweiter-faktor', [SecurityController::class, 'confirmTwoFactor']);
    Route::delete('/konto/zweiter-faktor', [SecurityController::class, 'destroyTwoFactor']);
    Route::put('/konto/passwort', [SecurityController::class, 'updatePassword']);
});

Route::middleware(['auth', 'can:accounts.restrict_processing', 'second-factor'])->prefix('einschraenkungen')->group(function (): void {
    Route::get('/', [RestrictionController::class, 'index']);
    Route::post('/', [RestrictionController::class, 'store']);
    Route::put('/{restriction}', [RestrictionController::class, 'review']);
    Route::put('/{restriction}/aufhebung', [RestrictionController::class, 'lift']);
    Route::get('/{restriction}/widerruf', [RestrictionController::class, 'meetings'])->middleware('throttle:30,1');
    Route::delete('/{restriction}/widerruf/{transcription}', [RestrictionController::class, 'withdraw']);
});

Route::middleware(['auth', 'can:accounts.confirm_lift', 'second-factor'])->prefix('aufhebungen')->group(function (): void {
    Route::get('/', [LiftController::class, 'index']);
    Route::put('/{restriction}', [LiftController::class, 'confirm']);
});

Route::middleware(['auth', 'can:administration.access', 'second-factor'])->prefix('admin')->group(function (): void {
    Route::redirect('/', '/admin/systemzustand');
    Route::get('/systemzustand', [StatusController::class, 'index']);
    Route::post('/systemzustand/pruefen', [StatusController::class, 'check'])->middleware('throttle:10,1');
    Route::get('/organisation', [SettingsController::class, 'organization']);
    Route::put('/organisation', [SettingsController::class, 'updateOrganization']);
    Route::get('/datenschutz', [SettingsController::class, 'privacy']);
    Route::put('/datenschutz', [SettingsController::class, 'updatePrivacy']);

    Route::get('/benutzer', [UserController::class, 'index']);
    Route::get('/benutzer/neu', [UserController::class, 'create']);
    Route::post('/benutzer', [UserController::class, 'store']);
    Route::get('/benutzer/{user}', [UserController::class, 'edit']);
    Route::put('/benutzer/{user}', [UserController::class, 'update']);
    Route::put('/benutzer/{user}/sperre', [UserController::class, 'block']);
    Route::post('/benutzer/{user}/zuruecksetzen', [UserController::class, 'reset']);
    Route::delete('/benutzer/{user}', [UserController::class, 'destroy']);

    Route::get('/gruppen', [GroupController::class, 'index']);
    Route::post('/gruppen', [GroupController::class, 'store']);
    Route::put('/gruppen/{group}', [GroupController::class, 'update']);
    Route::delete('/gruppen/{group}', [GroupController::class, 'destroy']);

    Route::get('/nutzungslimit', [UsageLimitController::class, 'edit']);
    Route::put('/nutzungslimit', [UsageLimitController::class, 'update']);

    Route::get('/rollen', [RoleController::class, 'index']);
    Route::put('/rollen/{role}', [RoleController::class, 'update']);

    Route::get('/modelle', [ModelController::class, 'index']);
    Route::get('/modelle/neu', [ModelController::class, 'create']);
    Route::post('/modelle', [ModelController::class, 'store']);
    Route::put('/modelle/standard', [ModelController::class, 'defaults']);
    Route::get('/modelle/{model}', [ModelController::class, 'edit']);
    Route::put('/modelle/{model}', [ModelController::class, 'update']);
    Route::put('/modelle/{model}/schalter', [ModelController::class, 'toggle']);
    Route::delete('/modelle/{model}', [ModelController::class, 'destroy']);

    Route::get('/betriebsorte', [EndpointController::class, 'index']);
    Route::get('/betriebsorte/neu', [EndpointController::class, 'create']);
    Route::post('/betriebsorte', [EndpointController::class, 'store']);
    Route::get('/betriebsorte/{endpoint}', [EndpointController::class, 'edit']);
    Route::put('/betriebsorte/{endpoint}', [EndpointController::class, 'update']);
    Route::post('/betriebsorte/{endpoint}/pruefen', [EndpointController::class, 'check'])->middleware('throttle:20,1');
    Route::delete('/betriebsorte/{endpoint}', [EndpointController::class, 'destroy']);

    Route::get('/werkzeuge', [ToolController::class, 'index']);
    Route::get('/werkzeuge/neu', [ToolController::class, 'create']);
    Route::post('/werkzeuge', [ToolController::class, 'store']);
    Route::get('/werkzeuge/{tool}', [ToolController::class, 'edit']);
    Route::put('/werkzeuge/{tool}', [ToolController::class, 'update']);
    Route::post('/werkzeuge/{tool}/pruefen', [ToolController::class, 'check'])->middleware('throttle:20,1');
    Route::delete('/werkzeuge/{tool}', [ToolController::class, 'destroy']);
});
