<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Wallet\Exceptions\InsufficientWalletBalanceException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WalletService
{
    /**
     * Debit an amount from the seller's wallet for shipment creation.
     * Design decision: Uses Redis distributed lock with row-level DB lock to guarantee race-condition safety.
     * Throws InsufficientWalletBalanceException rendering 402 on deficit.
     *
     * @throws InsufficientWalletBalanceException
     */
    public function debit(User $seller, float $amount, string $ref): WalletTransaction
    {
        return Cache::lock("wallet_debit:{$seller->id}", 10)->block(5, function () use ($seller, $amount, $ref) {
            return DB::transaction(function () use ($seller, $amount, $ref) {
                $wallet = $seller->wallet()->lockForUpdate()->first()
                    ?? $seller->wallet()->create(['balance' => 0.00]);

                if ((float) $wallet->balance < (float) $amount) {
                    throw new InsufficientWalletBalanceException(
                        "Insufficient wallet balance. Required: " . number_format($amount, 2) . ", Available: " . number_format($wallet->balance, 2)
                    );
                }

                $newBalance = round((float) $wallet->balance - (float) $amount, 2);
                $wallet->update(['balance' => $newBalance]);

                return $wallet->transactions()->create([
                    'type' => 'debit',
                    'amount' => $amount,
                    'reference' => $ref,
                    'balance_after' => $newBalance,
                ]);
            });
        });
    }

    /**
     * Credit an amount to the seller's wallet via append-only wallet ledger.
     */
    public function credit(User $seller, float $amount, string $ref, string $description = ''): WalletTransaction
    {
        return DB::transaction(function () use ($seller, $amount, $ref) {
            $wallet = $seller->wallet()->lockForUpdate()->first()
                ?? $seller->wallet()->create(['balance' => 0.00]);

            $existing = $wallet->transactions()->where('reference', $ref)->first();
            if ($existing) {
                return $existing;
            }

            $newBalance = round((float) $wallet->balance + (float) $amount, 2);
            $wallet->update(['balance' => $newBalance]);

            return $wallet->transactions()->create([
                'type' => 'credit',
                'amount' => $amount,
                'reference' => $ref,
                'balance_after' => $newBalance,
            ]);
        });
    }
}
