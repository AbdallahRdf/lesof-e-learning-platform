<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sync:video-progress')->everyFiveMinutes()->withoutOverlapping();