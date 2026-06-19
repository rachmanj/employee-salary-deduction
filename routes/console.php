<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('hero:sync')->daily();
