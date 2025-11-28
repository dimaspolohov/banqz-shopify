<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\ApiService;
use App\Services\Quidkey\Dto\BillingAddressDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use App\Services\Quidkey\Dto\CustomerDto;
use App\Services\Quidkey\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_payment_sends_request_and_returns_link(): void
    {
        config(['quidkey.api.url' => 'https://quidkey.test']);

        $user = User::factory()->create(['name' => 'store.example.com']);
        $user->client_id = 'cid';
        $user->client_secret = 'csecret';
        $user->save();

        Http::fake([
            ApiService::getApiUrl() . '/oauth2/token' => Http::response([
                'success' => true,
                'data' => ['access_token' => 'token123'],
            ], 200),
            ApiService::getApiUrl() . '/payment-requests' => Http::response([
                'success' => true,
                'data' => ['redirect_url' => 'https://quidkey.test/redirect/abc'],
            ], 200),
        ]);

        $service = new PaymentService();

        $dto = new CreatePaymentDto(
            amount: 10.5,
            gid: 'gid://shopify/DraftOrder/123',
            customer: new CustomerDto(name: 'Doe John', email: 'john@example.com', phone_number: ''),
            billingAddress: new BillingAddressDto(address_line1: 'Line 1', city: 'City', state_province: 'ST', country: 'GB', postal_code: '000'),
            test_transaction: true,
        );

        $link = $service->create($dto, $user->name, 'https://example.com/cancel');

        $this->assertSame('https://quidkey.test/redirect/abc', $link);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'payment_id' => 'gid://shopify/DraftOrder/123',
            'cancel_url' => 'https://example.com/cancel',
            'status' => Payment::STATUS_PENDING,
        ]);
    }
}


