<?php

namespace App\Services\Quidkey\Dto;

class CustomerDto
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone_number,
        public ?string $id = null,
    ) {
    }
}
