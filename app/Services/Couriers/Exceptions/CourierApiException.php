<?php

namespace App\Services\Couriers\Exceptions;

use Exception;

class CourierApiException extends Exception
{
    public function __construct(
        string $message,
        public int $statusCode = 500,
        public ?string $courier = null,
        public ?array $rawResponse = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
