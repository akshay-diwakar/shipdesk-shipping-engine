<?php

namespace App\Services\Couriers\Adapters;

use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Couriers\DTOs\CourierBookingResultDTO;
use App\Services\Couriers\DTOs\CourierRateDTO;
use App\Services\Couriers\DTOs\RateCalculationDTO;

class BluedartAdapter extends BaseCourierAdapter
{
    public function getIdentifier(): string
    {
        return 'bluedart';
    }

    public function getDisplayName(): string
    {
        return 'Blue Dart';
    }

    public function getRateEndpoint(): string
    {
        return $this->getBaseUrl() . '/mock/bluedart/rates';
    }

    public function buildRatePayload(RateCalculationDTO $dto): array
    {
        return [
            'origin' => $dto->pickupPincode,
            'destination' => $dto->deliveryPincode,
            'weight_grams' => $dto->weightGrams,
            'mode' => $dto->paymentMode,
        ];
    }

    public function parseRateResponse(array $response): CourierRateDTO
    {
        if (! isset($response['pricing']['total_amount']) || ! is_numeric($response['pricing']['total_amount'])) {
            throw new \InvalidArgumentException('Malformed response: missing or non-numeric pricing.total_amount.');
        }

        $totalAmount = (float) $response['pricing']['total_amount'];
        $etaDays = (int) ($response['transit_time_days'] ?? 4);

        return new CourierRateDTO(
            courier: $this->getIdentifier(),
            courierName: $this->getDisplayName(),
            rate: $totalAmount,
            estimatedDays: $etaDays,
            serviceType: 'Blue Dart Surface',
        );
    }

    public function calculateRate(RateCalculationDTO $dto): CourierRateDTO
    {
        $raw = $this->postWithLogging($this->getRateEndpoint(), $this->buildRatePayload($dto));

        return $this->parseRateResponse($raw);
    }

    public function bookShipment(BookingDTO $dto): CourierBookingResultDTO
    {
        $endpoint = $this->getBaseUrl() . '/mock/bluedart/bookings';
        $payload = [
            'origin' => $dto->pickupPincode,
            'destination' => $dto->deliveryPincode,
            'weight_grams' => $dto->weightGrams,
            'mode' => $dto->paymentMode,
            'amount' => $dto->amount,
        ];

        $raw = $this->postWithLogging($endpoint, $payload);

        return new CourierBookingResultDTO(
            courier: $this->getIdentifier(),
            awb: (string) ($raw['consignment_id'] ?? ''),
            status: 'booked',
            amount: (float) ($raw['total_billed'] ?? $dto->amount),
            rawResponse: $raw,
        );
    }
}
