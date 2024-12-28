<?php

namespace App\Services\Quidkey;

use Exception;

class ApiService
{
    protected string $apiUrl;
    public function __construct()
    {
        $this->apiUrl = config('quidkey.api.url');
    }
}
