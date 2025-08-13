<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use JsonSchema\Exception\ValidationException;

class ExpressCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'predictedBank' => 'string',
            'customer' => 'required|array',
            'customer.id' => 'required|string',
            'customer.email' => 'required_without:customer.phone|email',
            'customer.phone' => 'required_without:customer.email',
            'customer.first_name' => 'string',
            'customer.last_name' => 'string',
            'customer.address1' => 'string',
            'customer.address2' => 'string',
            'customer.city' => 'string',
            'customer.country' => 'string',
            'customer.zip' => 'string',
            'customer.province' => 'string',

            'line_items' => 'array|min:1',
            'line_items.*.variant_id' => 'string',
            'line_items.*.quantity' => 'integer|min:1',
            'line_items.*.price' => 'numeric|min:1',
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
