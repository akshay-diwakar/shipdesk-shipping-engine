<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateShipmentRequest;
use App\Http\Resources\Api\V1\ShipmentResource;
use App\Models\Shipment;
use App\Services\Couriers\CourierManager;
use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Pincode\PincodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentController extends Controller
{
    /**
     * Display a listing of shipments.
     * Note: Scoped automatically by SellerShipmentScope when authenticated as seller.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $shipments = Shipment::with('statusHistories')
            ->latest('id')
            ->paginate(15);

        return ShipmentResource::collection($shipments);
    }

    /**
     * Book a new shipment with chosen courier, generate AWB, and store shipment + status history.
     * Design decision: Atomic DB transaction ensures shipment and its audit history are never out of sync.
     */
    public function store(
        CreateShipmentRequest $request,
        CourierManager $courierManager,
        PincodeService $pincodeService
    ): JsonResponse {
        $pickup = (string) $request->input('pickup_pincode');
        $delivery = (string) $request->input('delivery_pincode');

        if (! $pincodeService->isValid($pickup)) {
            throw ValidationException::withMessages([
                'pickup_pincode' => ['The pickup pincode is invalid or undeliverable.'],
            ]);
        }

        if (! $pincodeService->isValid($delivery)) {
            throw ValidationException::withMessages([
                'delivery_pincode' => ['The delivery pincode is invalid or undeliverable.'],
            ]);
        }

        $courierId = (string) $request->input('courier');
        $adapter = $courierManager->getCourier($courierId);

        $bookingDto = new BookingDTO(
            courier: $courierId,
            pickupPincode: $pickup,
            deliveryPincode: $delivery,
            weightGrams: $request->getWeightGrams(),
            paymentMode: (string) $request->input('payment_mode'),
            amount: (float) $request->input('amount'),
        );

        // Book through carrier adapter
        $bookingResult = $adapter->bookShipment($bookingDto);

        // Atomically store shipment and status history
        $shipment = DB::transaction(function () use ($request, $bookingResult, $bookingDto, $adapter) {
            $shipment = Shipment::create([
                'seller_id' => $request->user()->id,
                'courier' => $bookingResult->courier,
                'awb' => $bookingResult->awb,
                'pickup_pincode' => $bookingDto->pickupPincode,
                'delivery_pincode' => $bookingDto->deliveryPincode,
                'weight_grams' => $bookingDto->weightGrams,
                'payment_mode' => $bookingDto->paymentMode,
                'amount' => $bookingResult->amount > 0 ? $bookingResult->amount : $bookingDto->amount,
                'status' => $bookingResult->status,
            ]);

            $shipment->statusHistories()->create([
                'status' => $bookingResult->status,
                'note' => "Booked via {$adapter->getDisplayName()} (AWB: {$bookingResult->awb})",
            ]);

            return $shipment;
        });

        $shipment->load('statusHistories');

        return (new ShipmentResource($shipment))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified shipment.
     */
    public function show(Shipment $shipment): ShipmentResource
    {
        $shipment->load('statusHistories');

        return new ShipmentResource($shipment);
    }
}
