<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\WalletTransactionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;

class WalletController extends Controller
{
    /**
     * Get authenticated seller's wallet balance and paginated transactions ledger.
     * Design decision: Guarantees a wallet instance exists for the authenticated seller.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $wallet = $user->wallet ?? $user->wallet()->create(['balance' => 0.00]);

        $transactions = $wallet->transactions()
            ->latest('id')
            ->paginate(15);

        return response()->json([
            'balance' => (float) $wallet->balance,
            'transactions' => WalletTransactionResource::collection($transactions)->response()->getData(true),
        ]);
    }

    /**
     * Initialize wallet recharge via Razorpay order creation.
     */
    public function recharge(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:10'],
        ]);

        $keyId = config('services.razorpay.key') ?? env('RAZORPAY_KEY_ID');
        $keySecret = config('services.razorpay.secret') ?? env('RAZORPAY_KEY_SECRET');

        $api = new Api($keyId, $keySecret);

        $amountInPaise = (int) round($request->input('amount') * 100);

        $order = $api->order->create([
            'receipt' => 'rcpt_w_' . $request->user()->id . '_' . time(),
            'amount' => $amountInPaise,
            'currency' => 'INR',
            'notes' => [
                'seller_id' => (string) $request->user()->id,
                'email' => $request->user()->email,
            ],
        ]);

        return response()->json([
            'order_id' => $order['id'],
            'amount' => (float) $request->input('amount'),
            'currency' => 'INR',
            'key_id' => $keyId,
        ], 201);
    }

    /**
     * Verify payment signature and credit wallet balance.
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $orderId = (string) $request->input('razorpay_order_id');
        $paymentId = (string) $request->input('razorpay_payment_id');
        $signature = (string) $request->input('razorpay_signature');
        $amount = (float) $request->input('amount');

        $secret = (string) (config('services.razorpay.secret') ?? env('RAZORPAY_KEY_SECRET'));

        // Cryptographic HMAC-SHA256 signature verification
        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'message' => 'Invalid payment signature. Verification failed.',
                'errors' => [
                    'signature' => ['Invalid payment signature. Verification failed.'],
                ],
            ], 400);
        }

        $user = $request->user();

        // Atomically update wallet balance and write ledger credit
        $newBalance = DB::transaction(function () use ($user, $amount, $paymentId) {
            $wallet = $user->wallet()->lockForUpdate()->first()
                ?? $user->wallet()->create(['balance' => 0.00]);

            // Idempotency: prevent double crediting if this payment was already recorded
            if ($wallet->transactions()->where('reference', $paymentId)->exists()) {
                return (float) $wallet->balance;
            }

            $updatedBalance = round((float) $wallet->balance + $amount, 2);
            $wallet->update(['balance' => $updatedBalance]);

            $wallet->transactions()->create([
                'type' => 'credit',
                'amount' => $amount,
                'reference' => $paymentId,
                'balance_after' => $updatedBalance,
            ]);

            return $updatedBalance;
        });

        return response()->json([
            'message' => 'Payment verified and wallet credited successfully.',
            'balance' => $newBalance,
        ]);
    }
}
