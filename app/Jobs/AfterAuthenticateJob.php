<?php

namespace App\Jobs;

use App\Services\Quidkey\IntegrationService;
use App\Services\Quidkey\PaymentService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use JetBrains\PhpStorm\NoReturn;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;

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
     * @throws Exception
     */
    public function handle(IntegrationService $shopifyService, PaymentService $quidkeyService): bool
    {
        $date = Carbon::now()->subDays(60)->toDateString();
        try {
            $orders = $shopifyService->orders($this->shop, $date);

            $quidkeyService->import($orders, $this->shop);
        } catch (Exception $exception) {
            Log::error('Orders import error - ' . $exception->getMessage());
        }

        return true;
    }
}
