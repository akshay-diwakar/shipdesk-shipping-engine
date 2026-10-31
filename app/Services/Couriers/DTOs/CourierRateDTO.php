<?php

namespace App\Services\Couriers\DTOs;

readonly class CourierRateDTO
{
    public function __construct(
        public string $courier,
        public string $courierName,
        public float $rate,
        public int $estimatedDays,
        public string $serviceType = 'Standard',
    ) {}

    public function toArray(): array
    {
        return [
            'courier' => $this->courier,
            'courier_name' => $this->courierName,
            'rate' => $this->rate,
            'estimated_days' => $this->estimatedDays,
            'service_type' => $this->serviceType,
        ];
    }
}
