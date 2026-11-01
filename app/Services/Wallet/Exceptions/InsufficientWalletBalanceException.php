<?php

namespace App\Services\Wallet\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class InsufficientWalletBalanceException extends Exception
{
    /**
     * Render the exception as an HTTP response with 402 Payment Required.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage() ?: 'Insufficient wallet balance to perform this operation.',
        ], 402);
    }
}
