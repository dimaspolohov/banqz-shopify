<?php

namespace App\Services\Quidkey\Dto;

use Symfony\Component\HttpFoundation\FileBag;

class BillingAddressDto
{
    public function __construct(
        public string $address_line1,
        public string $city,
        public string $state_province,
        public ?string $country = 'GB',
        public string $postal_code,
        public ?string $company_name = '',
        public ?string $address_line2 = '',
    ) {
    }
}
