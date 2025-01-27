<?php

namespace App\Jobs;

use App\Services\Quidkey\PaymentService;
use App\Services\Quidkey\ShopifyService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;
use Osiset\ShopifyApp\Objects\Values\ShopDomain;
use stdClass;

class AfterAuthenticateJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * The shop domain.
     *
     * @var IShopModel
     */
    protected IShopModel $shop;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(IShopModel $shop)
    {
        $this->shop = $shop;
    }

    /**
     * Execute the job.
     *
     * @return true
     * @throws Exception
     */
    public function handle(): bool
    {
        $shopify = new ShopifyService();
        $api = $shopify->byStore($this->shop)->api();
        $date = Carbon::now()->subDays(60)->toDateString();
        $result = $api->graph(
            '{ orders (first: 100, query: "updated_at:>' . $date . '") 
                    {  nodes { 
                        createdAt 
                        lineItems (first: 100) { nodes { title currentQuantity originalUnitPrice } } 
                        totalPriceSet { shopMoney { amount currencyCode } } 
                        customer { id firstName lastName email } 
                        transactions { 
                            paymentDetails { ... on CardPaymentDetails { bin number company expirationMonth expirationYear } }
                        }
                    } } }'
        );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }

        if (!empty($result['body']['data']['orders']) && !empty($result['body']['data']['orders']['nodes'])) {
            $orders = $result['body']['data']['orders']['nodes'];
            $quidkeyService = new PaymentService($shopify);
            $quidkeyService->import($orders, $this->shop);
        }

        return true;
    }
}
