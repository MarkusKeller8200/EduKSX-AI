<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('ai:loeschfristen')->dailyAt('03:15')->withoutOverlapping()->onOneServer();
Schedule::command('ai:betriebsorte-pruefen')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:25')->onOneServer();
