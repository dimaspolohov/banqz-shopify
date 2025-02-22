<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use JsonSchema\Exception\ValidationException;

class RefundCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|string',
            'gid' => 'required|string',
            'payment_id' => 'required|string',
            'amount' => 'required|string',
            'currency' => 'required|string',
            'test' => 'required|bool',
            'merchant_locale' => 'required|string',
            'proposed_at' => 'required|string',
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
