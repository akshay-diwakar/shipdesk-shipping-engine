<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Couriers\DTOs\RateCalculationDTO;
use App\Services\Pincode\PincodeService;
use App\Services\Rates\RateAggregatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebRateController extends Controller
{
    public function index(Request $request): View
    {
        return view('rates.index');
    }

    public function calculate(
        Request $request,
        RateAggregatorService $aggregator,
        PincodeService $pincodeService
    ): JsonResponse {
        $validated = $request->validate([
            'pickup_pincode' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'delivery_pincode' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'length_cm' => ['nullable', 'numeric', 'min:1'],
            'width_cm' => ['nullable', 'numeric', 'min:1'],
            'height_cm' => ['nullable', 'numeric', 'min:1'],
            'payment_mode' => ['nullable', 'string', 'in:prepaid,cod'],
        ]);

        if (! $pincodeService->isValid($validated['pickup_pincode'])) {
            return response()->json([
                'success' => false,
                'message' => 'The pickup pincode is invalid or undeliverable.',
            ], 422);
        }

        if (! $pincodeService->isValid($validated['delivery_pincode'])) {
            return response()->json([
                'success' => false,
                'message' => 'The delivery pincode is invalid or undeliverable.',
            ], 422);
        }

        $weightGrams = (int) round(((float) $validated['weight_kg']) * 1000);
        $dto = new RateCalculationDTO(
            pickupPincode: $validated['pickup_pincode'],
            deliveryPincode: $validated['delivery_pincode'],
            weightGrams: $weightGrams,
            paymentMode: $validated['payment_mode'] ?? 'prepaid',
        );

        $result = $aggregator->getRates($dto);

        return response()->json([
            'success' => true,
            'rates' => $result['rates'],
            'warnings' => $result['warnings'],
            'pickup_pincode' => $validated['pickup_pincode'],
            'delivery_pincode' => $validated['delivery_pincode'],
            'weight_kg' => $validated['weight_kg'],
        ]);
    }
}
