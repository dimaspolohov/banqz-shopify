<?php

namespace App\Services\Quidkey\Dto;

class PredictBankDto
{
    public function __construct(
        public ?string $customer_country = null,
        public ?string $phone_number = null,
        public ?string $email = null,
    ) {
    }

    public function toArray(): array
    {
        return (array) $this;
    }
}
