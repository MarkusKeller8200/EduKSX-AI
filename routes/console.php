<?php

use App\Access\DataExport;
use App\Chat\UsageLimits;
use Illuminate\Support\Facades\Schedule;

Schedule::command('ai:loeschfristen')->dailyAt('03:15')->withoutOverlapping()->onOneServer();
Schedule::command('ai:betriebsorte-pruefen')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::call(fn () => UsageLimits::prune())->hourly()->name('ai-nutzung-aufraeumen')->onOneServer();
Schedule::call(fn () => DataExport::sweepLeftovers())->hourly()->name('ai-export-aufraeumen');
Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:25')->onOneServer();
