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
            'customer.email' => 'required|email',
            'customer.country' => 'required|string|size:2',
            'customer.firstName' => 'required|string|max:255',
            'customer.lastName' => 'required|string|max:255',
            'customer.address' => 'required|string|max:255',
            'customer.apartment' => 'nullable|string|max:255',
            'customer.city' => 'required|string|max:255',
            'customer.postalCode' => 'required|string|max:20',
            'customer.phone' => 'nullable|string|max:20',
            
            // Support for old format (backward compatibility)
            'customer.first_name' => 'string|max:255',
            'customer.last_name' => 'string|max:255',
            'customer.address1' => 'string|max:255',
            'customer.address2' => 'string|max:255',
            'customer.zip' => 'string|max:20',
            'customer.phone_number' => 'string|max:20',
            'customer.province' => 'string|max:255',

            'line_items' => 'required|array|min:1',
            'line_items.*.variant_id' => 'required|string',
            'line_items.*.quantity' => 'required|integer|min:1',
            'line_items.*.price' => 'required|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'customer.email.required' => 'Email is required',
            'customer.email.email' => 'Please enter a valid email address',
            'customer.country.required' => 'Country is required',
            'customer.country.size' => 'Please select a valid country',
            'customer.firstName.required' => 'First name is required',
            'customer.lastName.required' => 'Last name is required',
            'customer.address.required' => 'Address is required',
            'customer.city.required' => 'City is required',
            'customer.postalCode.required' => 'Postal code is required',
            'line_items.required' => 'Cart items are required',
            'line_items.min' => 'At least one item must be in the cart',
            'line_items.*.variant_id.required' => 'Product variant is required',
            'line_items.*.quantity.required' => 'Quantity is required',
            'line_items.*.quantity.min' => 'Quantity must be at least 1',
            'line_items.*.price.required' => 'Price is required',
            'line_items.*.price.min' => 'Price must be greater than or equal to 0',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();

        Log::error('Express Create Request validation failed: ' . print_r($this->json(), true) .
                   ' validation errors: ' . print_r($errors->messages(), true));

        // Get the first error message for better UX
        $firstError = $errors->first();
        
        $response = response()->json([
            'error' => $firstError ?: 'Please check your form data and try again.',
            'details' => $errors->messages(),
        ], 422);

        throw new HttpResponseException($response);
    }
}
