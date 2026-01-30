<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;
use App\Integrations\ApiPayment;
use App\Models\LogCron;

class ConsultPayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:consult-payments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consultar pagos pendientes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $logCron = LogCron::create([
            'name' => 'Consultar pagos pendientes',
            'description' => 'Consultar pagos pendientes',
            'date_initial' => date('Y-m-d H:i:s')
        ]);

        $getTransactions = Transaction::has('user')
        ->where([
            ['payment_status',0],
            ['status',0],
            ['payment_link','!=','']
        ])->whereNotNull('payment_link')
        ->orderBy('created_at')->take(20)->get();

        $logCron->count_registers = count($getTransactions);
        $logCron->save();

        $ApiPayment = new ApiPayment();
        foreach($getTransactions as $transaction){

            $response = $ApiPayment->getPayment($transaction->payment_id);
            if($response){
                //FALTAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA
            }
        }        

        $logCron->date_final = date('Y-m-d H:i:s');
        $logCron->save();
    }
}
