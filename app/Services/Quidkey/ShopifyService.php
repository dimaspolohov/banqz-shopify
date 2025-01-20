<?php

namespace App\Services\Quidkey;

use App\Http\Middleware\AuthRequest;
use App\Models\Payment;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Osiset\BasicShopifyAPI\BasicShopifyAPI;
use Osiset\BasicShopifyAPI\Options;
use Osiset\BasicShopifyAPI\Session;

class ShopifyService
{
    protected BasicShopifyAPI $api;

    public function __construct(Payment $payment)
    {
        $options = new Options();
        $options->setVersion('2024-10');
        $this->api = new BasicShopifyAPI($options);
        $this->api->setSession(new Session($payment->user->name, $payment->user->password));
        $this->api->removeMiddleware('request:auth')
            ->addMiddleware(new AuthRequest($this->api), 'request:auth');
    }

    public function api(): BasicShopifyAPI
    {
        return $this->api;
    }
}
