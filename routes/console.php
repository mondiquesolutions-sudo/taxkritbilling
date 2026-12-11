<?php

use Illuminate\Support\Facades\Schedule;

// Automatically reset the Demo Business data every 30 minutes
Schedule::command('demo:reset')->everyThirtyMinutes();
