<?php

namespace App\Services\Quidkey\Dto;

class CreatePaymentDto
{
    public function __construct(
        public CustomerDto $customer,
        public BillingAddressDto $billingAddress,
        public int $amount,
        public string $order_id,
        public ?string $group,
        public ?string $session_id,
        public ?string $gid,
        public ?string $currency = 'GBP',
        public ?string $locale = 'en_GB',
        public ?string $platform = 'Shopify',
        public ?string $device_type = 'mobile',
        public ?bool $test_transaction = false,
        public ?string $success_url_redirect = null,
        public ?string $fail_url_redirect = null,
    ) {
    }

    public function toArray(): array
    {
        return (array) $this;
    }
}
