<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Wallet\Exceptions\InsufficientWalletBalanceException;
use Illuminate\Support\Facades\DB;

class WalletService
{
    /**
     * Debit an amount from the seller's wallet for shipment creation.
     * Design decision: Throws InsufficientWalletBalanceException rendering 402 on deficit.
     *
     * @throws InsufficientWalletBalanceException
     */
    public function debit(User $seller, float $amount, string $ref): WalletTransaction
    {
        $wallet = $seller->wallet ?? $seller->wallet()->create(['balance' => 0.00]);

        // TODO: Implement distributed concurrency lock (e.g. Cache::lock("wallet:{$wallet->id}", 10) or DB lockForUpdate)
        // to prevent double-spending / race conditions during high-concurrency debits.

        if ((float) $wallet->balance < (float) $amount) {
            throw new InsufficientWalletBalanceException(
                "Insufficient wallet balance. Required: " . number_format($amount, 2) . ", Available: " . number_format($wallet->balance, 2)
            );
        }

        return DB::transaction(function () use ($wallet, $amount, $ref) {
            $newBalance = round((float) $wallet->balance - (float) $amount, 2);
            $wallet->update(['balance' => $newBalance]);

            return $wallet->transactions()->create([
                'type' => 'debit',
                'amount' => $amount,
                'reference' => $ref,
                'balance_after' => $newBalance,
            ]);
        });
    }
}
