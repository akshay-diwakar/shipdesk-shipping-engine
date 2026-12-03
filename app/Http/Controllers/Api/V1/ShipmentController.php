<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateShipmentRequest;
use App\Http\Resources\Api\V1\ShipmentResource;
use App\Models\Shipment;
use App\Services\Couriers\CourierManager;
use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Pincode\PincodeService;
use App\Services\Wallet\Exceptions\InsufficientWalletBalanceException;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Api\V1\GetShipmentsRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentController extends Controller
{
    /**
     * Display a listing of shipments with filters and cursor pagination.
     * Design decision: Cursor pagination avoids costly offset queries over large 100k+ dataset.
     * Global scope restricts sellers to their own shipments while admin can view all.
     */
    public function index(GetShipmentsRequest $request): AnonymousResourceCollection
    {
        $query = Shipment::with('statusHistories');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($from = $request->input('from')) {
            $query->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        }

        if ($to = $request->input('to')) {
            $query->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }

        if ($awb = $request->input('awb')) {
            $query->where('awb', 'like', "%{$awb}%");
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = min(max($perPage, 1), 100);

        $shipments = $query->orderByDesc('id')->cursorPaginate($perPage);

        return ShipmentResource::collection($shipments);
    }

    /**
     * Book a new shipment with chosen courier, debit wallet, generate AWB, and store shipment + status history.
     * Design decision: Fast-path balance check rejects unpayable requests with 402 before hitting external carrier APIs,
     * and atomic DB transaction debits wallet ledger with shipment persistence.
     */
    public function store(
        CreateShipmentRequest $request,
        CourierManager $courierManager,
        PincodeService $pincodeService,
        WalletService $walletService
    ): JsonResponse {
        $seller = $request->user();
        $amount = (float) $request->input('amount');

        // Pre-flight wallet balance check
        $wallet = $seller->wallet ?? $seller->wallet()->create(['balance' => 0.00]);
        if ((float) $wallet->balance < $amount) {
            return response()->json([
                'message' => 'Insufficient wallet balance. Please recharge your wallet before booking.',
                'errors' => [
                    'wallet' => ['Insufficient wallet balance. Please recharge your wallet before booking.'],
                ],
            ], 402);
        }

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
            amount: $amount,
        );

        // Book through carrier adapter
        $bookingResult = $adapter->bookShipment($bookingDto);

        $finalAmount = $bookingResult->amount > 0 ? $bookingResult->amount : $bookingDto->amount;

        try {
            // Atomically debit wallet and store shipment + status history
            $shipment = DB::transaction(function () use ($seller, $bookingResult, $bookingDto, $finalAmount, $adapter, $walletService) {
                // Debit wallet via WalletService (stubbed with concurrency lock TODO)
                $walletService->debit($seller, $finalAmount, $bookingResult->awb);

                $shipment = Shipment::create([
                    'seller_id' => $seller->id,
                    'courier' => $bookingResult->courier,
                    'awb' => $bookingResult->awb,
                    'pickup_pincode' => $bookingDto->pickupPincode,
                    'delivery_pincode' => $bookingDto->deliveryPincode,
                    'weight_grams' => $bookingDto->weightGrams,
                    'payment_mode' => $bookingDto->paymentMode,
                    'amount' => $finalAmount,
                    'status' => $bookingResult->status,
                ]);

                $shipment->statusHistories()->create([
                    'status' => $bookingResult->status,
                    'note' => "Booked via {$adapter->getDisplayName()} (AWB: {$bookingResult->awb})",
                ]);

                return $shipment;
            });
        } catch (InsufficientWalletBalanceException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'wallet' => [$e->getMessage()],
                ],
            ], 402);
        }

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
