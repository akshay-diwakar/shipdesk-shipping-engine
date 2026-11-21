<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\Couriers\CourierManager;
use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Pincode\PincodeService;
use App\Services\Wallet\Exceptions\InsufficientWalletBalanceException;
use App\Services\Wallet\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WebShipmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Shipment::query()->with('statusHistories');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('courier')) {
            $query->where('courier', $request->input('courier'));
        }

        if ($request->filled('awb')) {
            $query->where('awb', 'like', '%' . trim($request->input('awb')) . '%');
        }

        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', $request->input('from_date') . ' 00:00:00');
        }

        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', $request->input('to_date') . ' 23:59:59');
        }

        $shipments = $query->orderBy('created_at', 'DESC')->paginate(20)->withQueryString();

        return view('shipments.index', compact('shipments'));
    }

    public function create(Request $request): View
    {
        $courier = $request->query('courier', 'courier-a');
        $pickupPincode = $request->query('pickup', '110001');
        $deliveryPincode = $request->query('delivery', '400001');
        $weightKg = $request->query('weight', '0.5');
        $amount = $request->query('amount', '65.00');

        $wallet = Auth::user()->wallet;
        $walletBalance = $wallet ? $wallet->balance : 0.00;

        return view('shipments.create', compact('courier', 'pickupPincode', 'deliveryPincode', 'weightKg', 'amount', 'walletBalance'));
    }

    public function store(
        Request $request,
        CourierManager $courierManager,
        PincodeService $pincodeService,
        WalletService $walletService
    ): RedirectResponse {
        $validated = $request->validate([
            'courier' => ['required', 'string', 'in:courier-a,courier-b,courier-c'],
            'pickup_pincode' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'delivery_pincode' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'weight_kg' => ['required', 'numeric', 'min:0.01'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_mode' => ['required', 'string', 'in:prepaid,cod'],
            'sender_name' => ['required', 'string', 'max:255'],
            'sender_phone' => ['required', 'string', 'max:20'],
            'sender_address' => ['required', 'string', 'max:500'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:20'],
            'recipient_address' => ['required', 'string', 'max:500'],
        ]);

        if (! $pincodeService->isValid($validated['pickup_pincode'])) {
            return back()->withErrors(['pickup_pincode' => 'The pickup pincode is invalid or undeliverable.'])->withInput();
        }

        if (! $pincodeService->isValid($validated['delivery_pincode'])) {
            return back()->withErrors(['delivery_pincode' => 'The delivery pincode is invalid or undeliverable.'])->withInput();
        }

        $seller = Auth::user();
        $adapter = $courierManager->getCourier($validated['courier']);
        $weightGrams = (int) round(((float) $validated['weight_kg']) * 1000);
        $amount = (float) $validated['amount'];

        $bookingDto = new BookingDTO(
            courier: $validated['courier'],
            pickupPincode: $validated['pickup_pincode'],
            deliveryPincode: $validated['delivery_pincode'],
            weightGrams: $weightGrams,
            paymentMode: $validated['payment_mode'],
            amount: $amount,
        );

        try {
            $bookingResult = $adapter->bookShipment($bookingDto);
            $finalAmount = $bookingResult->amount > 0 ? $bookingResult->amount : $amount;

            $shipment = DB::transaction(function () use ($seller, $bookingResult, $bookingDto, $finalAmount, $adapter, $walletService) {
                // Atomic wallet debit with Redis distributed lock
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

            return redirect()->route('web.shipments.show', $shipment)->with('success', "Shipment booked successfully! AWB: {$shipment->awb}");
        } catch (InsufficientWalletBalanceException $e) {
            return back()->withErrors(['amount' => $e->getMessage() . ' Please recharge your wallet.'])->withInput();
        } catch (\Exception $e) {
            return back()->withErrors(['general' => 'Booking failed: ' . $e->getMessage()])->withInput();
        }
    }

    public function show(Shipment $shipment): View
    {
        $shipment->load('statusHistories');

        return view('shipments.show', compact('shipment'));
    }

    public function label(Shipment $shipment): View
    {
        $shipment->load('statusHistories');

        return view('shipments.label', compact('shipment'));
    }
}
