<?php

namespace App\Providers;

use App\Auth\IdentAccounts;
use App\Data\AiSchema;
use App\Gateway\ChatClient;
use App\Gateway\Gateway;
use App\Models\User;
use App\Support\Demo;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Data\Purposes;
use EduKSX\Core\Database\TableKinds;
use EduKSX\Core\Federation\Federation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Gateway::class);
        $this->app->bind(ChatClient::class);
    }

    public function boot(): void
    {
        TrustProxies::at((array) config('app.trusted_proxies'));
        Demo::assertAllowed();

        DataClasses::define(AiSchema::dataClasses());
        Descriptions::define(AiSchema::descriptions());
        TableKinds::define(AiSchema::kinds());
        Purposes::define(AiSchema::purposes());

        // Rechte kommen aus `role_permissions` (Verwaltung › Rollen & Rechte); geprüft wird immer das Recht, nie die Rolle
        foreach (array_keys(Abilities::all()) as $ability) {
            Gate::define($ability, fn (User $user): bool => ! $user->is_blocked && in_array($ability, $user->role->abilities(), true));
        }

        if (config('eduksx.federation.routes')) {
            Federation::accountsUsing(new IdentAccounts);
        }

        // Nachrichten kosten Rechenzeit: eigene Grenze je Person, zusätzlich zur Grenze der API
        foreach (['conversation', 'message', 'attachment', 'assistant', 'collection', 'file', 'user', 'group', 'role', 'model', 'endpoint', 'tool', 'passkey', 'restriction', 'transcription'] as $parameter) {
            Route::pattern($parameter, '[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}');   // sonst scheitert PostgreSQL an ungültigen UUIDs
        }

        RateLimiter::for('messages', fn (Request $request): Limit => Limit::perMinute((int) config('ai.limits.messages_per_minute'))->by('messages:'.$request->user()?->getAuthIdentifier()));
        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinute(30)->by('uploads:'.$request->user()?->getAuthIdentifier()));

        // Schema `ai` vor der ersten Migration anlegen: Laravel legt seine Tabelle `migrations` schon dort ab
        Event::listen(function (CommandStarting $event): void {
            if (str_starts_with((string) $event->command, 'migrate') || $event->command === 'db:seed') {
                self::ensureSchema();
            }
        });
    }

    public static function ensureSchema(): void
    {
        $schema = (string) config('database.connections.pgsql.search_path');
        if (preg_match('/^[a-z][a-z0-9_]*$/', $schema) === 1 && $schema !== 'public') {
            DB::statement("create schema if not exists \"{$schema}\"");
        }
    }
}
