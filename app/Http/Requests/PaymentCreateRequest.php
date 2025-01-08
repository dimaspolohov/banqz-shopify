<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|string',
            'gid' => 'required|string',
            'group' => 'required|string',
            'session_id' => 'required|string',
            'amount' => 'required|string',
            'currency' => 'required|string',
            'test' => 'required|bool',
            'merchant_locale' => 'required|string',
            'payment_method.type' => 'required|string',
            'payment_method.data.cancel_url' => 'required|string',
            'proposed_at' => 'required|string',
            'customer.email' => 'required|string',
            'customer.phone_number' => 'required|string',
            'customer.locale' => 'required|string',
            'customer.billing_address.given_name' => 'required|string',
            'customer.billing_address.family_name' => 'required|string',
            'customer.billing_address.line1' => 'required|string',
            'customer.billing_address.line2' => 'string',
            'customer.billing_address.city' => 'required|string',
            'customer.billing_address.postal_code' => 'required|string',
            'customer.billing_address.province' => 'required|string',
            'customer.billing_address.country_code' => 'required|string',
            'customer.billing_address.phone_number' => 'required|string',
            'customer.billing_address.company' => 'string',
        ];
    }
}
