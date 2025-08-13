<?php

namespace App\Services\Quidkey\Dto;

class CreatePaymentDto
{
    public function __construct(
        public float $amount,
        public ?string $selected_bank_id = null,
        public ?string $order_id = null,
        public ?string $gid = null,
        public ?CustomerDto $customer = null,
        public ?BillingAddressDto $billingAddress = null,
        public ?string $group = null,
        public ?string $session_id = null,
        public ?string $currency = 'GBP',
        public ?string $locale = 'en_GB',
        public ?string $platform = 'shopify',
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
