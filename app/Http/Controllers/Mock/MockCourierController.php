<?php

namespace App\Http\Controllers\Mock;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MockCourierController extends Controller
{
    /**
     * Simulate network latency and 10% random failure rate.
     * Design decision: 2-5s delay and 10% 500 status code simulate real-world unreliable courier APIs.
     * Headers X-Mock-No-Delay and X-Mock-Force-* allow deterministic automated tests.
     */
    protected function simulateCourierConditions(Request $request): ?JsonResponse
    {
        // 10% random 500s
        $forceFailure = $request->header('X-Mock-Force-Failure');
        $forceSuccess = $request->header('X-Mock-Force-Success');

        if ($forceFailure || (! $forceSuccess && rand(1, 100) <= 10)) {
            return response()->json([
                'error' => 'Upstream courier service encountered an unexpected error.',
            ], 500);
        }

        // Random 2-5s latency
        if (! $request->header('X-Mock-No-Delay') && ! app()->environment('testing')) {
            $latencyMs = rand(2000, 5000);
            usleep($latencyMs * 1000);
        }

        return null;
    }

    /**
     * Delhivery: Rate calculation.
     * Shape: { courier_code, total_charge, eta_days, service_tier }
     */
    public function delhiveryRates(Request $request): JsonResponse
    {
        if ($failure = $this->simulateCourierConditions($request)) {
            return $failure;
        }

        $weight = (int) ($request->input('weight_grams') ?? $request->input('weight', 500));
        $rate = round(80.00 + ($weight / 500) * 20.00, 2);

        return response()->json([
            'courier_code' => 'DELHIVERY',
            'total_charge' => $rate,
            'eta_days' => 3,
            'service_tier' => 'Standard Express',
        ]);
    }

    /**
     * Delhivery: Booking.
     * Shape: { courier_code, tracking_number, booking_status, charge }
     */
    public function delhiveryBooking(Request $request): JsonResponse
    {
        if ($failure = $this->simulateCourierConditions($request)) {
            return $failure;
        }

        $weight = (int) ($request->input('weight_grams') ?? $request->input('weight', 500));
        $charge = (float) ($request->input('amount') ?? round(80.00 + ($weight / 500) * 20.00, 2));

        return response()->json([
            'courier_code' => 'DELHIVERY',
            'tracking_number' => 'MOCK-DEL-' . strtoupper(Str::random(10)),
            'booking_status' => 'SUCCESS',
            'charge' => $charge,
        ]);
    }

    /**
     * Blue Dart: Rate calculation.
     * Shape: { carrier, pricing: { base_fare, fuel_surcharge, total_amount }, transit_time_days }
     */
    public function bluedartRates(Request $request): JsonResponse
    {
        if ($failure = $this->simulateCourierConditions($request)) {
            return $failure;
        }

        $weight = (int) ($request->input('weight_grams') ?? $request->input('weight', 500));
        $base = round(65.00 + ($weight / 500) * 18.00, 2);
        $fuel = round($base * 0.12, 2);
        $total = round($base + $fuel, 2);

        return response()->json([
            'carrier' => 'BlueDart-Surface',
            'pricing' => [
                'base_fare' => $base,
                'fuel_surcharge' => $fuel,
                'total_amount' => $total,
            ],
            'transit_time_days' => 4,
        ]);
    }

    /**
     * Blue Dart: Booking.
     * Shape: { carrier, consignment_id, state, total_billed }
     */
    public function bluedartBooking(Request $request): JsonResponse
    {
        if ($failure = $this->simulateCourierConditions($request)) {
            return $failure;
        }

        $weight = (int) ($request->input('weight_grams') ?? $request->input('weight', 500));
        $amount = (float) ($request->input('amount') ?? round(75.00 + ($weight / 500) * 20.00, 2));

        return response()->json([
            'carrier' => 'BlueDart-Surface',
            'consignment_id' => 'MOCK-BLU-' . strtoupper(Str::random(10)),
            'state' => 'CONFIRMED',
            'total_billed' => $amount,
        ]);
    }

    /**
     * DTDC: Rate calculation.
     * Shape: { provider, quote: { cost, currency }, expected_delivery_days, guaranteed }
     */
    public function dtdcRates(Request $request): JsonResponse
    {
        if ($failure = $this->simulateCourierConditions($request)) {
            return $failure;
        }

        $weight = (int) ($request->input('weight_grams') ?? $request->input('weight', 500));
        $cost = round(95.00 + ($weight / 500) * 15.00, 2);

        return response()->json([
            'provider' => 'DTDC-Prime',
            'quote' => [
                'cost' => $cost,
                'currency' => 'INR',
            ],
            'expected_delivery_days' => 2,
            'guaranteed' => true,
        ]);
    }

    /**
     * DTDC: Booking.
     * Shape: { provider, waybill, order_status, final_fee }
     */
    public function dtdcBooking(Request $request): JsonResponse
    {
        if ($failure = $this->simulateCourierConditions($request)) {
            return $failure;
        }

        $weight = (int) ($request->input('weight_grams') ?? $request->input('weight', 500));
        $finalFee = (float) ($request->input('amount') ?? round(95.00 + ($weight / 500) * 15.00, 2));

        return response()->json([
            'provider' => 'DTDC-Prime',
            'waybill' => 'MOCK-DTD-' . strtoupper(Str::random(10)),
            'order_status' => 'BOOKED',
            'final_fee' => $finalFee,
        ]);
    }

    // Aliases for backwards compatibility
    public function courierARates(Request $request): JsonResponse { return $this->delhiveryRates($request); }
    public function courierABooking(Request $request): JsonResponse { return $this->delhiveryBooking($request); }
    public function courierBRates(Request $request): JsonResponse { return $this->bluedartRates($request); }
    public function courierBBooking(Request $request): JsonResponse { return $this->bluedartBooking($request); }
    public function courierCRates(Request $request): JsonResponse { return $this->dtdcRates($request); }
    public function courierCBooking(Request $request): JsonResponse { return $this->dtdcBooking($request); }
}
