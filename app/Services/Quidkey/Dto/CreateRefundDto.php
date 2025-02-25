<?php

namespace App\Services\Quidkey\Dto;

class CreateRefundDto
{
    public function __construct(
        public string $id,
        public string $gid,
        public string $payment_id,
        public string $amount,
        public bool $test,
        public string $currency = 'GBP',
        public ?string $merchant_locale = 'en',
        public string $proposed_at,
        public ?string $platform = 'Shopify',
    ) {
    }

    public function toArray(): array
    {
        return (array) $this;
    }
}
