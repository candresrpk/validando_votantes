<?php

namespace App\Console\Commands\Voters;

use App\Models\LogCron;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Console\Command;
use App\Models\LogVoter;

class TurnFriendIntoLeader extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:turn-friend-into-leader';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Convertir amigos a líderes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $voters = Voter::isFriend()
        ->completedNumberOfFriends()
        ->whereNull('user_id')
        ->select('id','document','first_name','last_name','email')
        ->get();

        if(count($voters) <= 0) return;

        $logCron = LogCron::create([
            'name' => 'Convertir amigos a líderes',
            'description' => 'Convertir amigos a líderes',
            'date_initial' => date('Y-m-d H:i:s')
        ]);

        foreach($voters as $voter){

            $voter->profile = 'leader';
            $voter->save();

            $user = Voter::createAuthUser($voter);

            LogVoter::create([
                'voter_id' => $voter->id,
                'action' => 'convertir_amigo_en_lider',
                'description' => 'El votante ha sido convertido de amigo a líder.'
            ]);
        }

        $logCron->date_final = date('Y-m-d H:i:s');
        $logCron->save();
    }
}
