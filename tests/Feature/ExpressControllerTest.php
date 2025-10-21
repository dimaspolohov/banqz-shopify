<?php

namespace Tests\Feature;

use App\Models\Payment;
use Database\Factories\PaymentFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpressControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_redirects_to_cancel_on_not_completed(): void
    {
        $payment = \App\Models\Payment::factory()->create([
            'status' => Payment::STATUS_PENDING,
            'is_express' => true,
            'cancel_url' => 'https://shop.example.com/checkouts/c/123',
        ]);

        $response = $this->get(route('payment.express.success', ['payment' => $payment->id]));

        $response->assertRedirect('https://shop.example.com/checkouts/c/123');
    }
}


