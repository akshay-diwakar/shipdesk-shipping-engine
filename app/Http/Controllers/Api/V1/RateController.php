<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\GetRatesRequest;
use App\Http\Resources\Api\V1\RateResource;
use App\Services\Couriers\DTOs\RateCalculationDTO;
use App\Services\Rates\RateAggregatorService;
use Illuminate\Http\JsonResponse;

class RateController extends Controller
{
    /**
     * Calculate and compare shipping rates across all supported couriers.
     * Design decision: Parallel courier queries via Http::pool with Redis caching and partial results.
     */
    public function __invoke(GetRatesRequest $request, RateAggregatorService $service): JsonResponse
    {
        $dto = new RateCalculationDTO(
            pickupPincode: (string) $request->input('pickup_pincode'),
            deliveryPincode: (string) $request->input('delivery_pincode'),
            weightGrams: $request->getWeightGrams(),
            paymentMode: (string) $request->input('payment_mode'),
        );

        $result = $service->getRates($dto);

        return response()->json([
            'data' => RateResource::collection($result['rates']),
            'warnings' => $result['warnings'],
        ]);
    }
}
