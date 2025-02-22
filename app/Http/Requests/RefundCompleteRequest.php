<?php

namespace App\Http\Requests;

use App\Services\Quidkey\ApiService;
use Illuminate\Foundation\Http\FormRequest;

class RefundCompleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
/*    public function authorize(): bool
    {
        if (empty($this->bearerToken())) {
            return false;
        }

        return ApiService::validateToken($this->bearerToken());
    }*/

    public function rules(): array
    {
        return [
            'id' => 'required|string',
            'status' => 'required|string',
            'reason' => 'string',
        ];
    }
}
