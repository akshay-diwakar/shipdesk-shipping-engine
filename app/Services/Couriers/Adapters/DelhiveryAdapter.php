<?php

namespace App\Services\Couriers\Adapters;

use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Couriers\DTOs\CourierBookingResultDTO;
use App\Services\Couriers\DTOs\CourierRateDTO;
use App\Services\Couriers\DTOs\RateCalculationDTO;

class DelhiveryAdapter extends BaseCourierAdapter
{
    public function getIdentifier(): string
    {
        return 'delhivery';
    }

    public function getDisplayName(): string
    {
        return 'Delhivery';
    }

    public function getRateEndpoint(): string
    {
        return $this->getBaseUrl() . '/mock/delhivery/rates';
    }

    public function buildRatePayload(RateCalculationDTO $dto): array
    {
        return [
            'pickup_pincode' => $dto->pickupPincode,
            'delivery_pincode' => $dto->deliveryPincode,
            'weight_grams' => $dto->weightGrams,
            'payment_mode' => $dto->paymentMode,
        ];
    }

    public function parseRateResponse(array $response): CourierRateDTO
    {
        if (! isset($response['total_charge']) || ! is_numeric($response['total_charge'])) {
            throw new \InvalidArgumentException('Malformed response: missing or non-numeric total_charge.');
        }

        return new CourierRateDTO(
            courier: $this->getIdentifier(),
            courierName: $this->getDisplayName(),
            rate: (float) $response['total_charge'],
            estimatedDays: (int) ($response['eta_days'] ?? 3),
            serviceType: (string) ($response['service_tier'] ?? 'Standard Express'),
        );
    }

    public function calculateRate(RateCalculationDTO $dto): CourierRateDTO
    {
        $raw = $this->postWithLogging($this->getRateEndpoint(), $this->buildRatePayload($dto));

        return $this->parseRateResponse($raw);
    }

    public function bookShipment(BookingDTO $dto): CourierBookingResultDTO
    {
        $endpoint = $this->getBaseUrl() . '/mock/delhivery/bookings';
        $payload = [
            'pickup_pincode' => $dto->pickupPincode,
            'delivery_pincode' => $dto->deliveryPincode,
            'weight_grams' => $dto->weightGrams,
            'payment_mode' => $dto->paymentMode,
            'amount' => $dto->amount,
        ];

        $raw = $this->postWithLogging($endpoint, $payload);

        return new CourierBookingResultDTO(
            courier: $this->getIdentifier(),
            awb: (string) ($raw['tracking_number'] ?? ''),
            status: 'booked',
            amount: (float) ($raw['charge'] ?? $dto->amount),
            rawResponse: $raw,
        );
    }
}
