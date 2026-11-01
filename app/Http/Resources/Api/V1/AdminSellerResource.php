<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminSellerResource extends JsonResource
{
    /**
     * Transform seller user into admin view including wallet balance.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'wallet_balance' => (float) ($this->wallet?->balance ?? 0.00),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
