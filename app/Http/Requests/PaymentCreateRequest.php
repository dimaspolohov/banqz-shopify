<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use JsonSchema\Exception\ValidationException;

class PaymentCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|string',
            'gid' => 'required|string',
            'group' => 'required|string',
            'session_id' => 'string',
            'amount' => 'required|string',
            'currency' => 'required|string',
            'test' => 'required|bool',
            'merchant_locale' => 'required|string',
            'payment_method.type' => 'string',
            'payment_method.data.cancel_url' => 'required|string',
            'proposed_at' => 'string',
            'customer.email' => 'required_if:customer.phone_number,null|string',
            'customer.phone_number' => 'required_if:customer.email,null|string',
            'customer.locale' => 'required|string',
            'customer.billing_address.given_name' => 'string',
            'customer.billing_address.family_name' => 'required|string',
            'customer.billing_address.line1' => 'required|string',
            'customer.billing_address.line2' => 'string',
            'customer.billing_address.city' => 'required|string',
            'customer.billing_address.postal_code' => 'required|string',
            'customer.billing_address.province' => 'required|string',
            'customer.billing_address.country_code' => 'required|string',
            'customer.billing_address.phone_number' => 'string',
            'customer.billing_address.company' => 'string',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();

        Log::error('Request: ' . print_r($this->json(), true) .
                   ' validation errors: ' . print_r($errors->messages(), true));

        $response = response()->json([
            'message' => 'Invalid data send',
            'details' => $errors->messages(),
        ], 422);

        throw new HttpResponseException($response);
    }
}
