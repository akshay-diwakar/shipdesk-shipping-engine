<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\WalletTransactionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        // TODO: Implement Razorpay order creation for wallet recharge
        // 1. Validate request payload: amount (min recharge amount, e.g., INR 100)
        // 2. Call Razorpay API to generate an order (amount in paise, currency INR, receipt id)
        // 3. Return order_id, currency, and amount for frontend Razorpay checkout popup

        return response()->json([
            'status' => 'pending_implementation',
            'message' => 'TODO: Implement Razorpay order creation for wallet recharge',
        ], 501);
    }

    /**
     * Verify payment signature and credit wallet balance.
     */
    public function verify(Request $request): JsonResponse
    {
        // TODO: Implement Razorpay payment signature verification and wallet credit
        // 1. Validate razorpay_payment_id, razorpay_order_id, razorpay_signature
        // 2. Compute HMAC SHA256 signature using razorpay_key_secret and verify against razorpay_signature
        // 3. Check for idempotency to avoid double crediting
        // 4. In a DB transaction with lock, increment wallet balance and insert a 'credit' row in wallet_transactions
        // 5. Return updated balance and transaction reference

        return response()->json([
            'status' => 'pending_implementation',
            'message' => 'TODO: Implement Razorpay payment verification and wallet credit',
        ], 501);
    }
}
