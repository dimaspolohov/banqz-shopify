<?php

namespace App\Jobs;

use App\Services\Quidkey\ShopifyService;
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
     */
    public function handle(): bool
    {
        $shopify = new ShopifyService();
        $api = $shopify->byStore($this->shop)->api();
        $date = Carbon::now()->subDays(60)->toDateString();
        $result = $api->graph('{ orders (first: 100, query: "updated_at:>' . $date . '") { edges { node { customer { paymentMethods { nodes { instrument { CustomerCreditCard { brand } } } } } } } } }');
        return true;
    }
}
