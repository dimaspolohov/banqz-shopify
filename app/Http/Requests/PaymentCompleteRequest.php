<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentCompleteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'gid' => 'required|string',
            'status' => 'required|string',
        ];
    }
}
