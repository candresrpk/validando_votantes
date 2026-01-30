<?php

use App\Console\Commands\ConsultPayments;
use App\Console\Commands\PutCodeCandidate;
use App\Console\Commands\PutCodeCandidate2;
use App\Console\Commands\Voters\TurnFriendIntoLeader;
use Illuminate\Support\Facades\Schedule;

/* Schedule::command(ConsultPayments::class)
->timezone('America/Bogota')
->withoutOverlapping()
->everyFiveMinutes(); */
/*
Schedule::command(PutCodeCandidate::class)
->timezone('America/Bogota')
->withoutOverlapping()
->everyMinute();*/

/*
Schedule::command(PutCodeCandidate2::class)
->timezone('America/Bogota')
->withoutOverlapping()
->everyFifteenMinutes();
*/

Schedule::command(TurnFriendIntoLeader::class)
->timezone('America/Bogota')
->withoutOverlapping()
->everyFiveMinutes();