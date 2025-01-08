<?php

namespace App\Services\Quidkey;

use App\Services\Quidkey\Dto\CreatePaymentDto;
use Exception;
use Illuminate\Support\Facades\Http;

class PaymentService extends ApiService
{
    /**
     * @throws Exception
     */
    public function create(CreatePaymentDto $dto): string
    {
        $response = Http::withHeaders($this->getHeaders())
            ->post($this->getApiUrl() . '/payment-requests', $dto->toArray());

        if (!$response['success']) {
            throw new Exception("Failed to create payment.");
        }

        return $response['data']['redirect_url'];
    }
}
