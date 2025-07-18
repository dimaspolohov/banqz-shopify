<?php

namespace App\Services\Quidkey;

use App\Http\Middleware\AuthPaymentsRequest;
use App\Models\Payment;
use Exception;
use Osiset\BasicShopifyAPI\BasicShopifyAPI;
use Osiset\BasicShopifyAPI\Middleware\AuthRequest;
use Osiset\BasicShopifyAPI\Options;
use Osiset\BasicShopifyAPI\Session;
use Illuminate\Contracts\Auth\Authenticatable;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;

class ShopifyService
{
    protected BasicShopifyAPI $api;

    /**
     * @throws Exception
     */
    public function __construct()
    {
        $options = new Options();
        $options->setVersion('2024-10');
        $this->api = new BasicShopifyAPI($options);
    }

    public function api(): BasicShopifyAPI
    {

        return $this->api;
    }

    public function admin(): ShopifyService
    {
        $this->api->removeMiddleware('request:auth')
                      ->addMiddleware(new AuthRequest($this->api), 'request:auth');
        return $this;
    }

    public function payment(): ShopifyService
    {
        $this->api->removeMiddleware('request:auth')
                      ->addMiddleware(new AuthPaymentsRequest($this->api), 'request:auth');
        return $this;
    }

    public function byStore(IShopModel|Authenticatable $store): ShopifyService
    {
        $this->api = $store->api();

        return $this;
    }

    public function byPayment(Payment $payment): ShopifyService
    {
        $this->api->setSession(new Session($payment->user->name, $payment->user->password));

        return $this;
    }
}
