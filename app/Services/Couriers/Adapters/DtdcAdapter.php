<?php

namespace App\Services\Couriers\Adapters;

use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Couriers\DTOs\CourierBookingResultDTO;
use App\Services\Couriers\DTOs\CourierRateDTO;
use App\Services\Couriers\DTOs\RateCalculationDTO;

class DtdcAdapter extends BaseCourierAdapter
{
    public function getIdentifier(): string
    {
        return 'dtdc';
    }

    public function getDisplayName(): string
    {
        return 'DTDC';
    }

    public function getRateEndpoint(): string
    {
        return $this->getBaseUrl() . '/mock/dtdc/rates';
    }

    public function buildRatePayload(RateCalculationDTO $dto): array
    {
        return [
            'src_pin' => $dto->pickupPincode,
            'dest_pin' => $dto->deliveryPincode,
            'package_weight' => $dto->weightGrams,
            'pay_type' => $dto->paymentMode,
        ];
    }

    public function parseRateResponse(array $response): CourierRateDTO
    {
        if (! isset($response['quote']['cost']) || ! is_numeric($response['quote']['cost'])) {
            throw new \InvalidArgumentException('Malformed response: missing or non-numeric quote.cost.');
        }

        $cost = (float) $response['quote']['cost'];
        $etaDays = (int) ($response['expected_delivery_days'] ?? 2);

        return new CourierRateDTO(
            courier: $this->getIdentifier(),
            courierName: $this->getDisplayName(),
            rate: $cost,
            estimatedDays: $etaDays,
            serviceType: 'DTDC Prime Express',
        );
    }

    public function calculateRate(RateCalculationDTO $dto): CourierRateDTO
    {
        $raw = $this->postWithLogging($this->getRateEndpoint(), $this->buildRatePayload($dto));

        return $this->parseRateResponse($raw);
    }

    public function bookShipment(BookingDTO $dto): CourierBookingResultDTO
    {
        $endpoint = $this->getBaseUrl() . '/mock/dtdc/bookings';
        $payload = [
            'src_pin' => $dto->pickupPincode,
            'dest_pin' => $dto->deliveryPincode,
            'package_weight' => $dto->weightGrams,
            'pay_type' => $dto->paymentMode,
            'amount' => $dto->amount,
        ];

        $raw = $this->postWithLogging($endpoint, $payload);

        return new CourierBookingResultDTO(
            courier: $this->getIdentifier(),
            awb: (string) ($raw['waybill'] ?? ''),
            status: 'booked',
            amount: (float) ($raw['final_fee'] ?? $dto->amount),
            rawResponse: $raw,
        );
    }
}
