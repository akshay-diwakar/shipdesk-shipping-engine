<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class WebWalletController extends Controller
{
    public function index(): View
    {
        $seller = Auth::user();
        $wallet = $seller->wallet()->firstOrCreate([], ['balance' => 0.00]);
        $transactions = $wallet->transactions()->orderBy('created_at', 'DESC')->paginate(15);
        $razorpayKey = config('services.razorpay.key');

        return view('wallet.index', compact('wallet', 'transactions', 'razorpayKey', 'seller'));
    }

    public function createOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:50000'],
        ]);

        $seller = Auth::user();
        $amountInRupees = (float) $validated['amount'];
        $amountInPaise = (int) round($amountInRupees * 100);

        $keyId = config('services.razorpay.key');
        $keySecret = config('services.razorpay.secret');

        if (empty($keyId) || empty($keySecret)) {
            // Mock order if credentials missing
            $orderId = 'order_mock_' . uniqid();
            return response()->json([
                'success' => true,
                'order_id' => $orderId,
                'amount' => $amountInPaise,
                'amount_rupees' => $amountInRupees,
                'currency' => 'INR',
                'key' => $keyId ?: 'rzp_test_mock',
                'mock' => true,
            ]);
        }

        $receipt = 'rcpt_w_' . $seller->id . '_' . time();
        $http = Http::withBasicAuth($keyId, $keySecret);

        if (empty(ini_get('curl.cainfo')) && file_exists('C:\xampp\php\extras\ssl\cacert.pem')) {
            $http = $http->withOptions(['verify' => 'C:\xampp\php\extras\ssl\cacert.pem']);
        }

        $response = $http->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => $receipt,
                'notes' => [
                    'seller_id' => (string) $seller->id,
                    'type' => 'wallet_recharge',
                ],
            ]);

        if (! $response->successful()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate Razorpay order: ' . ($response->json('error.description') ?? $response->body()),
            ], 422);
        }

        $data = $response->json();

        return response()->json([
            'success' => true,
            'order_id' => $data['id'],
            'amount' => $data['amount'],
            'amount_rupees' => $amountInRupees,
            'currency' => 'INR',
            'key' => $keyId,
            'mock' => false,
        ]);
    }

    public function verifyPayment(Request $request, WalletService $walletService): JsonResponse
    {
        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $seller = Auth::user();
        $orderId = $validated['razorpay_order_id'];
        $paymentId = $validated['razorpay_payment_id'];
        $signature = $validated['razorpay_signature'];
        $keySecret = config('services.razorpay.secret');

        // Check if mock signature
        $isMock = str_starts_with($orderId, 'order_mock_');

        if (! $isMock) {
            $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
            if (! hash_equals($expectedSignature, $signature)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid Razorpay payment signature.',
                ], 422);
            }
        }

        // Credit the seller's wallet atomically
        $walletService->credit(
            seller: $seller,
            amount: (float) $validated['amount'],
            ref: $paymentId,
            description: "Razorpay recharge (Order: {$orderId})"
        );

        $wallet = $seller->wallet()->first();

        return response()->json([
            'success' => true,
            'message' => 'Wallet recharged successfully!',
            'new_balance' => number_format($wallet->balance, 2),
        ]);
    }
}
