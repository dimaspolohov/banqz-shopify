<?php

namespace App\Services\Quidkey\Dto;

class CompletePaymentDto
{
    public function __construct(
        public string $id,
        public string $status,
    ) {
    }
}
