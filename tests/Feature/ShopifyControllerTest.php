<?php

namespace Tests\Feature;

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopifyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_redirects_to_fail_url_when_not_completed(): void
    {
        $payment = \App\Models\Payment::factory()->create([
            'status' => Payment::STATUS_PENDING,
            'cancel_url' => 'https://shop.example.com/checkouts/c/456',
        ]);

        $response = $this->get(route('payment.success', ['payment' => $payment->id]));

        // We cannot predict the URL because it is produced by Shopify GraphQL
        // But the controller will catch exceptions and fallback to cancel_url
        $response->assertRedirect('https://shop.example.com/checkouts/c/456');
    }
}


