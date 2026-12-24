<?php

namespace App\Console\Commands;

use App\Access\AccountRestrictions;
use App\Access\AccountService;
use App\Models\Role;
use App\Models\User;
use App\Setup\BaseData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** Erstes Konto der Administration oder Rückweg, wenn sich niemand mehr anmelden kann. Gibt einen Link statt eines Passworts aus. */
class FirstAdminCommand extends Command
{
    protected $signature = 'ai:erster-admin {email : Dienstliche E-Mail-Adresse} {--name= : Anzeigename} {--zuruecksetzen : Bestehendes Konto der Administration zurücksetzen}';

    protected $description = 'Konto der Administration anlegen und den Link zum Setzen des Passworts ausgeben';

    public function handle(): int
    {
        BaseData::install();
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:254'])->fails()) {
            $this->error('Das ist keine gültige E-Mail-Adresse.');

            return self::FAILURE;
        }
        $user = User::query()->with('role')->where('email', $email)->first();
        if ($user !== null && (! $this->option('zuruecksetzen') || ! $user->isAdmin() || $user->is_demo)) {
            $this->error($user->isAdmin() && ! $user->is_demo ? 'Das Konto besteht schon. Mit --zuruecksetzen erhält es einen neuen Link.' : 'Dieses Konto gehört nicht zur Administration. Ändern Sie die Rolle in der Verwaltung.');

            return self::FAILURE;
        }
        if ($user !== null && AccountRestrictions::applies($user)) {
            $this->error('Die Bearbeitung dieses Kontos ist eingeschränkt.');

            return self::FAILURE;
        }
        if ($user !== null) {
            AccountService::reset($user);
        } else {
            $name = $this->option('name');
            $user = User::query()->create(['name' => is_string($name) && trim($name) !== '' ? mb_substr(trim($name), 0, 200) : strstr($email, '@', true), 'email' => $email, 'role_id' => Role::query()->where('role_key', Role::ADMIN)->firstOrFail()->id]);
            AccountService::log('account.created', $user);
        }
        $this->info('Das Konto ist bereit. Dieser Link gilt 72 Stunden und einmal:');
        $this->line(AccountService::setupLink($user->refresh()));

        return self::SUCCESS;
    }
}
