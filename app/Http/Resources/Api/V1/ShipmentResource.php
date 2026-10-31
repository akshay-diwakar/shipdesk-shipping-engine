<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    /**
     * Transform shipment into standardized JSON response.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'seller_id' => $this->seller_id,
            'courier' => $this->courier,
            'awb' => $this->awb,
            'pickup_pincode' => $this->pickup_pincode,
            'delivery_pincode' => $this->delivery_pincode,
            'weight_grams' => $this->weight_grams,
            'payment_mode' => $this->payment_mode,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'status_histories' => ShipmentStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
        ];
    }
}
