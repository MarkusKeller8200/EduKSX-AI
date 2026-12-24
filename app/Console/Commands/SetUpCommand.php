<?php

namespace App\Console\Commands;

use App\Setup\BaseData;
use App\Setup\DemoData;
use App\Support\Demo;
use Illuminate\Console\Command;

/** Grunddaten anlegen, in der Vorführung auch Demo-Daten. Beliebig oft ausführbar; läuft bei jedem Start des Containers. */
class SetUpCommand extends Command
{
    protected $signature = 'ai:einrichten';

    protected $description = 'Rollen, Modellkatalog und Anbieter anlegen, falls sie fehlen (mit AI_DEMO=true auch Demo-Daten)';

    public function handle(): int
    {
        $this->info(BaseData::install() ? 'Grunddaten angelegt.' : 'Grunddaten sind schon vorhanden.');
        if (Demo::enabled()) {
            DemoData::install();
            $this->info('Demo-Daten sind bereit.');
        }

        return self::SUCCESS;
    }
}
