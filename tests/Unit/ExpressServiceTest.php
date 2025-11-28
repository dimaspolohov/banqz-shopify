<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\Dto\BillingAddressDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use App\Services\Quidkey\Dto\CustomerDto;
use App\Services\Quidkey\ExpressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Osiset\BasicShopifyAPI\BasicShopifyAPI;
use Tests\TestCase;

class ExpressServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_builds_status_url_from_graph_response(): void
    {
        $user = User::factory()->create([
            'name' => 'store.example.com',
            'password' => 'token',
        ]);

        $payment = Payment::factory()->create([
            'user_id' => $user->id,
            'payment_id' => 'gid://shopify/DraftOrder/999',
            'status' => Payment::STATUS_COMPLETED,
        ]);

        $service = new class extends ExpressService {
            public function byPayment(\App\Models\Payment $payment): self { return $this; }
            public function api(): BasicShopifyAPI { return new class extends BasicShopifyAPI { public function graph($query, $variables = null) { return [ 'errors' => null, 'body' => [ 'container' => [ 'data' => [ 'draftOrderComplete' => [ 'draftOrder' => [ 'order' => [ 'statusPageUrl' => 'https://shopify.test/orders/123/status' ] ] ] ] ] ] ]; } }; }
        };

        $url = $service->success($payment);
        $this->assertSame('https://shopify.test/orders/123/status', $url);
    }
}


