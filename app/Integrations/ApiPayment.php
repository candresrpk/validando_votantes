<?php

namespace App\Integrations;
use Illuminate\Support\Facades\Http;

class ApiPayment
{
    private const BASE_URL = 'https://api.mercadopago.com/v1/';
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getCallbackUrl()
    {
        return config('properties.shop.config.domain').'respuesta-pago';
    }

    public function getNotificationUrl()
    {
        return route('shop.payment_notify',[
            'store' => config('properties.shop.config.uuid')
        ]);
    }

     public function formatRequestPayment(array $dataPayment)
    {
        $dataPayment['callback_url']     = $this->getCallbackUrl();
        if(getenv('APP_ENV') == 'production') $dataPayment['notification_url'] = $this->getNotificationUrl();
        return $dataPayment;
    }

    private function getRequestOptions()
    {
        $requestOptions = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
        return $requestOptions;
    }

    public function processPayment(array $dataPayment){
        return true;//REMOVER (SOLO ESTA PARA EFECTO DE PRUEBAS)
        try {
            $response = Http::withHeaders($this->getRequestOptions())
            ->post(self::BASE_URL.'payments',$this->formatRequestPayment($dataPayment));
            if($response->successful()) return json_decode($response);
        } catch (\Throwable $th) {
            report($th);
            return $th->getMessage();
        }
    }

    public function getPayment(string|int $payment_id){
        try {
            $response = Http::withHeaders($this->getRequestOptions())
            ->get(self::BASE_URL.'payments/'.$payment_id);
            if($response->successful()) return json_decode($response);
        } catch (\Throwable $th) {
            report($th);
            return null;
        }
    }
}
