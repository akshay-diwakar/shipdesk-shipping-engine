<?php

namespace App\Services\Couriers\DTOs;

readonly class CourierBookingResultDTO
{
    public function __construct(
        public string $courier,
        public string $awb,
        public string $status,
        public float $amount,
        public array $rawResponse = [],
    ) {}

    public function toArray(): array
    {
        return [
            'courier' => $this->courier,
            'awb' => $this->awb,
            'status' => $this->status,
            'amount' => $this->amount,
            'raw_response' => $this->rawResponse,
        ];
    }
}
