<?php

namespace App\Services\Couriers\DTOs;

readonly class RateCalculationDTO
{
    public function __construct(
        public string $pickupPincode,
        public string $deliveryPincode,
        public int $weightGrams,
        public string $paymentMode = 'prepaid',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            pickupPincode: (string) ($data['pickup_pincode'] ?? ''),
            deliveryPincode: (string) ($data['delivery_pincode'] ?? ''),
            weightGrams: (int) ($data['weight_grams'] ?? $data['weight'] ?? 500),
            paymentMode: (string) ($data['payment_mode'] ?? 'prepaid'),
        );
    }

    public function toArray(): array
    {
        return [
            'pickup_pincode' => $this->pickupPincode,
            'delivery_pincode' => $this->deliveryPincode,
            'weight_grams' => $this->weightGrams,
            'payment_mode' => $this->paymentMode,
        ];
    }
}
