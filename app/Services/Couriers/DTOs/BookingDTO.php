<?php

namespace App\Services\Couriers\DTOs;

readonly class BookingDTO
{
    public function __construct(
        public string $courier,
        public string $pickupPincode,
        public string $deliveryPincode,
        public int $weightGrams,
        public string $paymentMode,
        public float $amount,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            courier: (string) ($data['courier'] ?? ''),
            pickupPincode: (string) ($data['pickup_pincode'] ?? ''),
            deliveryPincode: (string) ($data['delivery_pincode'] ?? ''),
            weightGrams: (int) ($data['weight_grams'] ?? $data['weight'] ?? 500),
            paymentMode: (string) ($data['payment_mode'] ?? 'prepaid'),
            amount: (float) ($data['amount'] ?? 0.00),
        );
    }

    public function toArray(): array
    {
        return [
            'courier' => $this->courier,
            'pickup_pincode' => $this->pickupPincode,
            'delivery_pincode' => $this->deliveryPincode,
            'weight_grams' => $this->weightGrams,
            'payment_mode' => $this->paymentMode,
            'amount' => $this->amount,
        ];
    }
}
