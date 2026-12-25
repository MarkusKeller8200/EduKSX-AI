<?php

use App\Access\AccountRestrictions;
use App\Access\DataExport;
use App\Chat\UsageLimits;
use App\Transcription\Transcriber;
use Illuminate\Support\Facades\Schedule;

Schedule::command('ai:loeschfristen')->dailyAt('03:15')->withoutOverlapping()->onOneServer();
Schedule::command('ai:betriebsorte-pruefen')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::call(fn () => UsageLimits::prune())->hourly()->name('ai-nutzung-aufraeumen')->onOneServer();
Schedule::call(fn () => DataExport::sweepLeftovers())->hourly()->name('ai-export-aufraeumen');
Schedule::call(fn () => Transcriber::sweepRecordings(AccountRestrictions::ids()))->hourly()->name('ai-aufnahmen-loeschen')->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:25')->onOneServer();
