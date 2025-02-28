<?php

namespace App\Http\Requests;

use App\Services\Quidkey\ApiService;
use Illuminate\Foundation\Http\FormRequest;

class RefundCompleteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|string',
            'status' => 'required|string',
            'reason' => 'string',
        ];
    }
}
