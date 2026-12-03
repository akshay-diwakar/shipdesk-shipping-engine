<?php

namespace App\Services\Couriers\Contracts;

use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Couriers\DTOs\CourierBookingResultDTO;
use App\Services\Couriers\DTOs\CourierRateDTO;
use App\Services\Couriers\DTOs\RateCalculationDTO;

interface CourierInterface
{
    /**
     * Unique machine identifier (e.g. 'delhivery').
     */
    public function getIdentifier(): string;

    /**
     * Human-readable carrier display name.
     */
    public function getDisplayName(): string;

    /**
     * Endpoint URL for rate calculation.
     */
    public function getRateEndpoint(): string;

    /**
     * Build courier-specific rate request payload.
     */
    public function buildRatePayload(RateCalculationDTO $dto): array;

    /**
     * Normalize courier-specific rate JSON response into canonical CourierRateDTO.
     */
    public function parseRateResponse(array $response): CourierRateDTO;

    /**
     * Calculate shipping rate directly.
     */
    public function calculateRate(RateCalculationDTO $dto): CourierRateDTO;

    /**
     * Book shipment and obtain tracking AWB.
     */
    public function bookShipment(BookingDTO $dto): CourierBookingResultDTO;
}
