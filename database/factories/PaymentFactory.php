<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'payment_id' => (string) $this->faker->randomNumber(6, true),
            'status' => Payment::STATUS_PENDING,
            'is_express' => false,
            'cancel_url' => 'https://example.com/checkout?step=payment',
        ];
    }
}


